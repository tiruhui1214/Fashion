<?php
declare(strict_types=1);

function google_config(): array
{
    if (getenv('HIFIVE_LOCAL_ID_PREVIEW') === '1')
        return ['google_enabled' => false, 'email_enabled' => false];
    $file = ROOT . '/auth.local.php';
    return is_file($file) ? require $file : require ROOT . '/auth.example.php';
}
function google_callback_uri(array $config): string
{
    $base = rtrim((string) ($config['base_url'] ?? ''), '/');
    $parts = parse_url($base);
    if (!$parts || isset($parts['query'], $parts['fragment']) || isset($parts['user']) || isset($parts['pass']) || !isset($parts['host']))
        throw new RuntimeException('Google sign-in is currently unavailable.');
    if (($parts['scheme'] ?? '') !== 'https' && !(($parts['scheme'] ?? '') === 'http' && in_array($parts['host'], ['localhost', '127.0.0.1'], true)))
        throw new RuntimeException('Google sign-in is currently unavailable.');
    if (isset($parts['query']) || isset($parts['fragment']))
        throw new RuntimeException('Google sign-in is currently unavailable.');
    return $base . '/index.php?page=google_callback';
}
function google_schema_ready(): bool
{
    static $ready;
    if ($ready !== null)
        return $ready;
    try {
        query('SELECT user_id,subject FROM auth_google_identities LIMIT 0');
        return $ready = true;
    } catch (PDOException $e) {
        return $ready = false;
    }
}
function google_ready(): bool
{
    $c = google_config();
    if (empty($c['google_enabled']) || empty($c['google_client_id']) || empty($c['google_client_secret']))
        return false;
    try {
        google_callback_uri($c);
        return google_schema_ready();
    } catch (RuntimeException $e) {
        return false;
    }
}
function google_http(string $endpoint, ?array $fields = null): array
{
    if (!function_exists('curl_init'))
        throw new RuntimeException('Google sign-in is currently unavailable.');
    $handle = curl_init($endpoint);
    $options = [CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => false, CURLOPT_CONNECTTIMEOUT => 8, CURLOPT_TIMEOUT => 20, CURLOPT_SSL_VERIFYPEER => true, CURLOPT_SSL_VERIFYHOST => 2, CURLOPT_HTTPHEADER => ['Accept: application/json']];
    if ($fields !== null) {
        $options[CURLOPT_POST] = true;
        $options[CURLOPT_POSTFIELDS] = http_build_query($fields);
    }
    curl_setopt_array($handle, $options);
    $body = curl_exec($handle);
    $status = curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
    curl_close($handle);
    if (!is_string($body) || strlen($body) > 1048576 || $status !== 200)
        throw new RuntimeException('Google could not complete sign-in. Please try again.');
    $data = json_decode($body, true);
    if (!is_array($data))
        throw new RuntimeException('Google could not complete sign-in. Please try again.');
    return $data;
}
function google_b64decode(string $value): string
{
    if (!preg_match('/^[A-Za-z0-9_-]+$/D', $value))
        throw new RuntimeException('Invalid Google sign-in response.');
    $decoded = base64_decode(strtr($value, '-_', '+/'), true);
    if ($decoded === false)
        throw new RuntimeException('Invalid Google sign-in response.');
    return $decoded;
}
function google_verified_claims(string $jwt, array $certificates, string $clientId, string $nonce, int $now): array
{
    if (strlen($jwt) > 16384)
        throw new RuntimeException('Invalid Google sign-in response.');
    $parts = explode('.', $jwt);
    if (count($parts) !== 3)
        throw new RuntimeException('Invalid Google sign-in response.');
    $header = json_decode(google_b64decode($parts[0]), true);
    $claims = json_decode(google_b64decode($parts[1]), true);
    if (!is_array($header) || !is_array($claims) || ($header['alg'] ?? '') !== 'RS256' || !is_string($header['kid'] ?? null) || !is_string($certificates[$header['kid']] ?? null))
        throw new RuntimeException('Invalid Google sign-in response.');
    if (openssl_verify($parts[0] . '.' . $parts[1], google_b64decode($parts[2]), $certificates[$header['kid']], OPENSSL_ALGO_SHA256) !== 1)
        throw new RuntimeException('Invalid Google sign-in response.');
    if (!in_array($claims['iss'] ?? null, ['https://accounts.google.com', 'accounts.google.com'], true) || ($claims['aud'] ?? null) !== $clientId || (isset($claims['azp']) && $claims['azp'] !== $clientId) || !is_int($claims['exp'] ?? null) || $claims['exp'] <= $now || !is_int($claims['iat'] ?? null) || $claims['iat'] > $now + 60 || !is_string($claims['nonce'] ?? null) || !hash_equals($nonce, $claims['nonce']))
        throw new RuntimeException('Invalid Google sign-in response.');
    if (!is_string($claims['sub'] ?? null) || !preg_match('/^[A-Za-z0-9_-]{1,255}$/D', $claims['sub']) || ($claims['email_verified'] ?? false) !== true || !is_string($claims['email'] ?? null) || strlen($claims['email']) > 190 || !filter_var($claims['email'], FILTER_VALIDATE_EMAIL))
        throw new RuntimeException('A verified Google email is required.');
    return $claims;
}
function google_complete_session(array $account): void
{
    session_regenerate_id(true);
    $_SESSION['uid'] = (int) $account['id'];
    if (function_exists('email_current_version'))
        $_SESSION['auth_version'] = email_current_version((int) $account['id']);
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
    $_SESSION['chat_ui_epoch'] = bin2hex(random_bytes(12));
    $_SESSION['navigation_epoch'] = bin2hex(random_bytes(12));
    unset($_SESSION['checkout_key'], $_SESSION['quote_secret'], $_SESSION['promo_code'], $_SESSION['assistant'], $_SESSION['cart_recommendations']);
}
function google_start(): never
{
    if (!google_ready())
        throw new RuntimeException('Google sign-in is currently unavailable. Please use email and password.');
    $config = google_config();
    $mode = ($_POST['google_mode'] ?? 'login') === 'link' ? 'link' : 'login';
    $actor = user();
    if ($mode === 'link') {
        $attempts = $_SESSION['google_link_attempts'] ?? ['since' => time(), 'count' => 0];
        if (time() - $attempts['since'] >= 600)
            $attempts = ['since' => time(), 'count' => 0];
        $attempts['count']++;
        $_SESSION['google_link_attempts'] = $attempts;
        if ($attempts['count'] > 10)
            throw new RuntimeException('Too many linking attempts. Try again in 10 minutes.');
        if (!$actor || $actor['role'] !== 'customer')
            throw new RuntimeException('Sign in to your customer account before linking Google.');
        $row = one('SELECT * FROM users WHERE id=?', [(int) $actor['id']]);
        $password = $_POST['current_password'] ?? '';
        if (!is_string($password) || !password_verify($password, $row['password_hash']))
            throw new RuntimeException('Your current password is incorrect.');
    } elseif ($actor) {
        throw new RuntimeException('Sign out before continuing with a different account.');
    }
    $state = bin2hex(random_bytes(32));
    $nonce = bin2hex(random_bytes(32));
    $verifier = bin2hex(random_bytes(32));
    $_SESSION['google_oauth'] = ['state' => $state, 'nonce' => $nonce, 'verifier' => $verifier, 'created' => time(), 'mode' => $mode, 'user_id' => $mode === 'link' ? (int) $actor['id'] : null, 'return_to' => navigation_target($_POST['return_to'] ?? null)];
    $params = ['client_id' => $config['google_client_id'], 'redirect_uri' => google_callback_uri($config), 'response_type' => 'code', 'scope' => 'openid email profile', 'state' => $state, 'nonce' => $nonce, 'code_challenge' => rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '='), 'code_challenge_method' => 'S256', 'prompt' => 'select_account'];
    header('Cache-Control: no-store');
    header('Location: https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query($params));
    exit;
}
function google_valid_pending(mixed $pending, mixed $state, int $now): bool
{
    return is_array($pending) && is_string($pending['state'] ?? null) && is_string($state) && hash_equals($pending['state'], $state) && is_int($pending['created'] ?? null) && $pending['created'] <= $now && $now - $pending['created'] <= 600;
}
function google_callback(): never
{
    header('Cache-Control: no-store');
    header('Referrer-Policy: no-referrer');
    $pending = $_SESSION['google_oauth'] ?? null;
    unset($_SESSION['google_oauth']);
    $fallback = is_array($pending) && ($pending['mode'] ?? '') === 'link' ? 'account' : 'login';
    try {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET' || !google_valid_pending($pending, $_GET['state'] ?? null, time()))
            throw new RuntimeException('Google sign-in expired. Please start again.');
        if (isset($_GET['error']))
            throw new RuntimeException('Google sign-in was cancelled. You can still sign in with email.');
        if (!is_string($_GET['code'] ?? null) || strlen($_GET['code']) > 4096 || !google_ready())
            throw new RuntimeException('Google sign-in could not be completed.');
        $config = google_config();
        $token = google_http('https://oauth2.googleapis.com/token', ['grant_type' => 'authorization_code', 'code' => $_GET['code'], 'redirect_uri' => google_callback_uri($config), 'client_id' => $config['google_client_id'], 'client_secret' => $config['google_client_secret'], 'code_verifier' => $pending['verifier']]);
        $claims = google_verified_claims((string) ($token['id_token'] ?? ''), google_http('https://www.googleapis.com/oauth2/v1/certs'), $config['google_client_id'], $pending['nonce'], time());
        unset($token);
        db()->beginTransaction();
        $identity = one('SELECT user_id FROM auth_google_identities WHERE subject=? FOR UPDATE', [$claims['sub']]);
        if ($pending['mode'] === 'link') {
            $actor = user();
            if (!$actor || $actor['role'] !== 'customer' || (int) $actor['id'] !== $pending['user_id'])
                throw new RuntimeException('Your account session changed. Start linking again.');
            if ($identity && (int) $identity['user_id'] !== (int) $actor['id'])
                throw new RuntimeException('This Google account is already linked to another account.');
            if (one('SELECT user_id FROM auth_google_identities WHERE user_id=?', [(int) $actor['id']]))
                throw new RuntimeException('A Google account is already linked.');
            query('INSERT INTO auth_google_identities(user_id,subject) VALUES(?,?)', [(int) $actor['id'], $claims['sub']]);
            db()->commit();
            session_regenerate_id(true);
            $_SESSION['csrf'] = bin2hex(random_bytes(32));
            flash('Google account linked.');
            go('account', ['tab' => 'details']);
        }
        if (user())
            throw new RuntimeException('Your account session changed. Start sign-in again.');
        if ($identity) {
            $account = one('SELECT * FROM users WHERE id=? FOR UPDATE', [(int) $identity['user_id']]);
        } else {
            $email = strtolower($claims['email']);
            if (one('SELECT id FROM users WHERE email=? FOR UPDATE', [$email]))
                throw new RuntimeException('An account already uses this email. Sign in with your password, then link Google in My account.');
            $name = is_string($claims['name'] ?? null) ? trim($claims['name']) : '';
            $name = mb_substr($name ?: 'HIFIVE customer', 0, 100);
            query("INSERT INTO users(name,email,password_hash,role) VALUES(?,?,?,'customer')", [$name, $email, password_hash(bin2hex(random_bytes(32)), PASSWORD_DEFAULT)]);
            $account = ['id' => (int) db()->lastInsertId(), 'role' => 'customer', 'active' => 1];
            query('INSERT INTO auth_google_identities(user_id,subject) VALUES(?,?)', [$account['id'], $claims['sub']]);
        }
        if (!$account || !$account['active'] || $account['role'] !== 'customer')
            throw new RuntimeException('This account cannot sign in.');
        db()->commit();
        google_complete_session($account);
        flash('Welcome to HIFIVE.');
        header('Location: ' . (navigation_target($pending['return_to']) ?? url('home')));
        exit;
    } catch (Throwable $e) {
        if (db()->inTransaction())
            db()->rollBack();
        $message = $e instanceof PDOException ? 'Google sign-in could not be completed. Please sign in with your password or try again.' : $e->getMessage();
        $return = is_array($pending) ? navigation_target($pending['return_to'] ?? null) : null;
        flash($message, 'error');
        go($fallback, $fallback === 'account' ? ['tab' => 'details'] : ($return ? ['return_to' => $return] : []));
    }
}
