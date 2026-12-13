<?php
declare(strict_types=1);
require_once __DIR__ . '/google-auth.php';

function email_enabled(): bool
{
    return defined('ROOT') && !empty(google_config()['email_enabled']);
}
function email_schema_ready(): bool
{
    static $ready;
    if ($ready !== null)
        return $ready;
    try {
        foreach (['auth_email_challenges', 'auth_email_limits', 'auth_email_queue', 'auth_security'] as $table)
            query('SELECT * FROM ' . $table . ' LIMIT 0');
        return $ready = true;
    } catch (PDOException $e) {
        return $ready = false;
    }
}
function email_settings(): array
{
    $c = google_config();
    if (empty($c['email_enabled']) || strlen((string) ($c['email_secret'] ?? '')) < 32 || !filter_var($c['smtp_username'] ?? '', FILTER_VALIDATE_EMAIL) || empty($c['smtp_password']) || !filter_var($c['smtp_from'] ?? '', FILTER_VALIDATE_EMAIL) || strcasecmp($c['smtp_from'], $c['smtp_username']) !== 0 || !email_schema_ready())
        throw new RuntimeException('Email verification is currently unavailable. Please try again later.');
    return $c;
}
function email_seal(array $payload, string $secret): string
{
    if (strlen($secret) < 32)
        throw new RuntimeException('Email security key is not configured.');
    $iv = random_bytes(12);
    $cipher = openssl_encrypt(json_encode($payload, JSON_THROW_ON_ERROR), 'aes-256-gcm', hash('sha256', $secret, true), OPENSSL_RAW_DATA, $iv, $tag, 'hifive-email-v1');
    if ($cipher === false)
        throw new RuntimeException('Could not protect email data.');
    return base64_encode($iv . $tag . $cipher);
}
function email_open(string $encoded, string $secret): array
{
    if (strlen($secret) < 32)
        throw new RuntimeException('Email security key is not configured.');
    $data = base64_decode($encoded, true);
    if ($data === false || strlen($data) < 29)
        throw new RuntimeException('Invalid protected email data.');
    $plain = openssl_decrypt(substr($data, 28), 'aes-256-gcm', hash('sha256', $secret, true), OPENSSL_RAW_DATA, substr($data, 0, 12), substr($data, 12, 16), 'hifive-email-v1');
    if ($plain === false)
        throw new RuntimeException('Invalid protected email data.');
    $payload = json_decode($plain, true, 32, JSON_THROW_ON_ERROR);
    if (!is_array($payload))
        throw new RuntimeException('Invalid protected email data.');
    return $payload;
}
function email_code_hash(string $id, string $purpose, string $code, string $secret): string
{
    return hash_hmac('sha256', $purpose . ':' . $id . ':' . $code, $secret);
}
function email_challenge_valid(array $row, int $now): bool
{
    return (int) $row['expires_at'] > $now && (int) $row['attempts'] < 5 && $row['used_at'] === null && $row['revoked_at'] === null;
}
function email_mask(string $email): string
{
    [$local, $domain] = explode('@', $email, 2);
    return mb_substr($local, 0, 1) . '***@' . $domain;
}
function email_rate(string $name, int $window, int $maximum, string $secret, int $now): void
{
    $key = hash_hmac('sha256', $name, $secret);
    query('INSERT IGNORE INTO auth_email_limits(rate_key,window_start,requests) VALUES(?,?,0)', [$key, $now]);
    $row = one('SELECT * FROM auth_email_limits WHERE rate_key=? FOR UPDATE', [$key]);
    if ($now - (int) $row['window_start'] >= $window) {
        query('UPDATE auth_email_limits SET window_start=?,requests=1 WHERE rate_key=?', [$now, $key]);
        return;
    }
    if ((int) $row['requests'] >= $maximum)
        throw new RuntimeException('Too many requests. Please wait before trying again.');
    query('UPDATE auth_email_limits SET requests=requests+1 WHERE rate_key=?', [$key]);
}
function email_password(string $password, string $confirm, string $email = ''): string
{
    return new_password_hash($password, $confirm, $email);
}
function email_address(mixed $raw): string
{
    $email = is_string($raw) ? strtolower(trim($raw)) : '';
    if (strlen($email) > 190 || !filter_var($email, FILTER_VALIDATE_EMAIL))
        throw new FormValidationException('Enter a valid email address.', ['email' => 'Enter a valid email address.']);
    return $email;
}
function email_queue(array $message, string $secret, ?string $challenge, int $expiry): void
{
    query("INSERT INTO auth_email_queue(challenge_id,payload,status,attempts,available_at,expires_at) VALUES(?,?,'pending',0,?,?)", [$challenge, email_seal($message, $secret), time(), $expiry]);
}
function email_issue(string $purpose, string $email, array $payload, bool $deliver): string
{
    if (!in_array($purpose, ['register', 'reset'], true))
        throw new RuntimeException('Invalid verification request.');
    $c = email_settings();
    $secret = $c['email_secret'];
    $now = time();
    $id = bin2hex(random_bytes(16));
    $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    db()->beginTransaction();
    try {
        email_rate('send-ip:' . ($_SERVER['REMOTE_ADDR'] ?? 'unknown'), 3600, 30, $secret, $now);
        email_rate('send-email-hour:' . $email, 3600, 5, $secret, $now);
        email_rate('send-email-minute:' . $email, 60, 1, $secret, $now);
        query('UPDATE auth_email_challenges SET revoked_at=? WHERE email=? AND purpose=? AND used_at IS NULL AND revoked_at IS NULL', [$now, $email, $purpose]);
        query('INSERT INTO auth_email_challenges(id,purpose,email,code_hash,payload,attempts,created_at,expires_at) VALUES(?,?,?,?,?,0,?,?)', [$id, $purpose, $email, email_code_hash($id, $purpose, $code, $secret), email_seal($payload, $secret), $now, $now + 600]);
        $subject = $purpose === 'register' ? 'Verify your HIFIVE email' : 'Reset your HIFIVE password';
        email_queue(['deliver' => $deliver, 'to' => $email, 'subject' => $subject, 'body' => "Your HIFIVE verification code is: $code\n\nThis code expires 10 minutes after it was requested and can be used only once. Never share it.\n\nIf you did not make this request, ignore this email."], $secret, $id, $now + 600);
        db()->commit();
    } catch (Throwable $e) {
        if (db()->inTransaction())
            db()->rollBack();
        throw $e;
    }
    unset($_SESSION['reset_grant']);
    $_SESSION['email_challenge'] = $id;
    $_SESSION['email_profile_id'] = $payload['profile_id'] ?? null;
    return url('verify_email');
}
function email_request_registration(array $data): string
{
    email_settings();
    $email = email_address($data['email'] ?? null);
    $name = is_string($data['name'] ?? null) ? trim($data['name']) : '';
    if ($name === '' || mb_strlen($name) > 100)
        throw new FormValidationException('Enter your full name.', ['name' => 'Use 1–100 characters.']);
    $hash = email_password((string) ($data['password'] ?? ''), (string) ($data['confirm_password'] ?? ''), $email);
    if (one('SELECT id FROM users WHERE email=?', [$email]))
        throw new FormValidationException('This email is already registered. Please sign in.', ['email' => 'This email is already registered.']);
    return email_issue('register', $email, ['name' => $name, 'password_hash' => $hash, 'return_to' => navigation_target($data['return_to'] ?? null)], true);
}
function email_fingerprint(array $user, string $secret): string
{
    return hash_hmac('sha256', $user['id'] . ':' . $user['email'] . ':' . $user['password_hash'], $secret);
}
function email_flow_allowed(?int $profileId): bool
{
    $account = user();
    return $profileId === null ? $account === null : ($account && $account['role'] === 'customer' && (int) $account['id'] === $profileId);
}
function email_request_reset(array $data, ?int $profileId = null): string
{
    $c = email_settings();
    $email = email_address($data['email'] ?? null);
    $account = one("SELECT * FROM users WHERE email=? AND active=1 AND role='customer'", [$email]);
    if ($profileId !== null && (!email_flow_allowed($profileId) || !$account || (int) $account['id'] !== $profileId))
        throw new RuntimeException('Your account email is no longer available.');
    return email_issue('reset', $email, ['profile_id' => $profileId, 'user_id' => $account ? (int) $account['id'] : null, 'fingerprint' => $account ? email_fingerprint($account, $c['email_secret']) : null, 'return_to' => navigation_target($data['return_to'] ?? null)], $account !== null);
}
function email_pending(): ?array
{
    $id = $_SESSION['email_challenge'] ?? null;
    return is_string($id) && preg_match('/^[a-f0-9]{32}$/D', $id) ? one('SELECT * FROM auth_email_challenges WHERE id=?', [$id]) : null;
}
function email_resend(): string
{
    $c = email_settings();
    $row = email_pending();
    if (!$row || $row['used_at'] !== null || $row['revoked_at'] !== null || time() - (int) $row['created_at'] > 1800)
        throw new RuntimeException('Start a new verification request.');
    $payload = email_open($row['payload'], $c['email_secret']);
    $deliver = true;
    if (isset($payload['profile_id']) && !email_flow_allowed($payload['profile_id']))
        throw new RuntimeException('Start a new verification request.');
    if ($row['purpose'] === 'reset') {
        $account = one("SELECT * FROM users WHERE email=? AND active=1 AND role='customer'", [$row['email']]);
        $payload['user_id'] = $account ? (int) $account['id'] : null;
        $payload['fingerprint'] = $account ? email_fingerprint($account, $c['email_secret']) : null;
        $deliver = $account !== null;
    }
    return email_issue($row['purpose'], $row['email'], $payload, $deliver);
}
function email_verify(string $code): string
{
    $c = email_settings();
    $row = email_pending();
    if (!$row)
        throw new RuntimeException('Start a new verification request.');
    $secret = $c['email_secret'];
    $now = time();
    db()->beginTransaction();
    try {
        email_rate('verify-ip:' . ($_SERVER['REMOTE_ADDR'] ?? 'unknown'), 60, 30, $secret, $now);
        $row = one('SELECT * FROM auth_email_challenges WHERE id=? FOR UPDATE', [$row['id']]);
        if (!email_challenge_valid($row, $now))
            throw new RuntimeException('This code has expired or is no longer available. Request a new code.');
        query('UPDATE auth_email_challenges SET attempts=attempts+1 WHERE id=?', [$row['id']]);
        if (!preg_match('/^[0-9]{6}$/D', $code) || !hash_equals($row['code_hash'], email_code_hash($row['id'], $row['purpose'], $code, $secret))) {
            db()->commit();
            throw new FormValidationException('The verification code is incorrect.', ['code' => 'Enter the latest six-digit code.']);
        }
        $payload = email_open($row['payload'], $secret);
        if (isset($payload['profile_id']) && !email_flow_allowed($payload['profile_id']))
            throw new RuntimeException('Start a new verification request.');
        if ($row['purpose'] === 'register') {
            if (one('SELECT id FROM users WHERE email=? FOR UPDATE', [$row['email']]))
                throw new FormValidationException('This email is already registered. Please sign in.', ['email' => 'This email is already registered.']);
            query("INSERT INTO users(name,email,password_hash,role) VALUES(?,?,?,'customer')", [$payload['name'], $row['email'], $payload['password_hash']]);
            $uid = (int) db()->lastInsertId();
            query('INSERT INTO auth_security(user_id,session_version,email_verified_at) VALUES(?,0,?)', [$uid, $now]);
        } else {
            $account = one("SELECT * FROM users WHERE email=? AND active=1 AND role='customer' FOR UPDATE", [$row['email']]);
            if (!$account || (int) $account['id'] !== ($payload['user_id'] ?? null) || !hash_equals(email_fingerprint($account, $secret), (string) ($payload['fingerprint'] ?? '')))
                throw new RuntimeException('This code is no longer available. Start a new password request.');
        }
        query('UPDATE auth_email_challenges SET used_at=? WHERE id=?', [$now, $row['id']]);
        db()->commit();
        unset($_SESSION['email_challenge']);
        if ($row['purpose'] === 'register') {
            google_complete_session(['id' => $uid]);
            $_SESSION['auth_version'] = 0;
            flash('Email verified. Welcome to HIFIVE.');
            return navigation_target($payload['return_to'] ?? null) ?? url('account');
        }
        $_SESSION['reset_grant'] = ['user_id' => (int) $account['id'], 'email' => $row['email'], 'fingerprint' => $payload['fingerprint'], 'profile_id' => $payload['profile_id'] ?? null, 'expires_at' => $now + 600, 'return_to' => $payload['return_to'] ?? null];
        session_regenerate_id(true);
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
        return url('reset_password');
    } catch (Throwable $e) {
        if (db()->inTransaction())
            db()->rollBack();
        throw $e;
    }
}
function email_session_version(int $uid): int
{
    return (int) (one('SELECT session_version FROM auth_security WHERE user_id=?', [$uid])['session_version'] ?? 0);
}
function email_current_version(int $uid): int
{
    if (!defined('ROOT'))
        return 0;
    try {
        return email_session_version($uid);
    } catch (PDOException $e) {
        if (in_array((string) $e->getCode(), ['42S02', 'HY000'], true) && str_contains(strtolower($e->getMessage()), 'auth_security'))
            return 0;
        throw $e;
    }
}
function email_reset_password(array $data): string
{
    $c = email_settings();
    $grant = $_SESSION['reset_grant'] ?? null;
    if (!is_array($grant) || (int) $grant['expires_at'] <= time())
        throw new RuntimeException('Your reset session expired. Request another code.');
    if (isset($grant['profile_id']) && !email_flow_allowed($grant['profile_id']))
        throw new RuntimeException('Start a new verification request.');
    $hash = email_password((string) ($data['password'] ?? ''), (string) ($data['confirm_password'] ?? ''), $grant['email']);
    $now = time();
    db()->beginTransaction();
    try {
        $account = one("SELECT * FROM users WHERE id=? AND active=1 AND role='customer' FOR UPDATE", [$grant['user_id']]);
        if (!$account || !hash_equals(email_fingerprint($account, $c['email_secret']), $grant['fingerprint']))
            throw new RuntimeException('Your reset session is no longer valid.');
        if (password_verify((string) $data['password'], $account['password_hash']))
            throw new FormValidationException('Choose a password different from your current password.', ['password' => 'Use a different new password.']);
        query('UPDATE users SET password_hash=? WHERE id=?', [$hash, $account['id']]);
        query('INSERT IGNORE INTO auth_security(user_id,session_version,email_verified_at) VALUES(?,0,NULL)', [$account['id']]);
        query('UPDATE auth_security SET session_version=session_version+1 WHERE user_id=?', [$account['id']]);
        query("UPDATE auth_email_challenges SET revoked_at=? WHERE email=? AND purpose='reset' AND revoked_at IS NULL", [$now, $account['email']]);
        email_queue(['deliver' => true, 'to' => $account['email'], 'subject' => 'Your HIFIVE password was changed', 'body' => "Your HIFIVE password has been changed. All existing HIFIVE sessions have been signed out.\n\nIf you did not request this, use Forgot password immediately and contact the store. No password is included in this email."], $c['email_secret'], null, $now + 3600);
        db()->commit();
    } catch (Throwable $e) {
        if (db()->inTransaction())
            db()->rollBack();
        throw $e;
    }
    $_SESSION = [];
    session_regenerate_id(true);
    flash('Password updated. Please sign in with your new password.');
    $return = navigation_target($grant['return_to'] ?? null);
    return url('login', $return ? ['return_to' => $return] : []);
}
