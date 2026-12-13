<?php
declare(strict_types=1);
$fixture = sys_get_temp_dir() . '/hifive-email-test-' . bin2hex(random_bytes(8));
mkdir($fixture);
define('ROOT', $fixture);
$secret = str_repeat('fixture-secret-', 4);
file_put_contents($fixture . '/auth.local.php', '<?php return ' . var_export(['email_enabled' => true, 'email_secret' => $secret, 'smtp_username' => 'sender@example.test', 'smtp_password' => 'fixture-only', 'smtp_from' => 'sender@example.test'], true) . ';');
session_save_path(sys_get_temp_dir());
session_start();
require __DIR__ . '/../app/validation.php';
require __DIR__ . '/../app/navigation.php';
require __DIR__ . '/../app/email-worker.php';
$pdo = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
$pdo->exec("CREATE TABLE users(id INTEGER PRIMARY KEY AUTOINCREMENT,name TEXT,email TEXT UNIQUE,password_hash TEXT,role TEXT DEFAULT 'customer',active INTEGER DEFAULT 1);CREATE TABLE auth_security(user_id INTEGER PRIMARY KEY,session_version INTEGER DEFAULT 0,email_verified_at INTEGER);CREATE TABLE auth_email_challenges(id TEXT PRIMARY KEY,purpose TEXT,email TEXT,code_hash TEXT,payload TEXT,attempts INTEGER,created_at INTEGER,expires_at INTEGER,used_at INTEGER,revoked_at INTEGER);CREATE TABLE auth_email_limits(rate_key TEXT PRIMARY KEY,window_start INTEGER,requests INTEGER);CREATE TABLE auth_email_queue(id INTEGER PRIMARY KEY AUTOINCREMENT,challenge_id TEXT,payload TEXT,status TEXT,attempts INTEGER,available_at INTEGER,expires_at INTEGER,claimed_at INTEGER);");
function user(): ?array
{
    return isset($_SESSION['uid']) ? one('SELECT * FROM users WHERE id=? AND active=1', [$_SESSION['uid']]) : null;
}
function db(): PDO
{
    return $GLOBALS['pdo'];
}
function query(string $sql, array $params = []): PDOStatement
{
    $sql = str_replace([' FOR UPDATE', 'INSERT IGNORE'], ['', 'INSERT OR IGNORE'], $sql);
    $s = db()->prepare($sql);
    $s->execute($params);
    return $s;
}
function one(string $sql, array $params = []): ?array
{
    return query($sql, $params)->fetch() ?: null;
}
function url(string $page = 'home', array $params = []): string
{
    return 'index.php?' . http_build_query(['page' => $page] + $params);
}
function flash(string $message, string $type = 'success'): void
{
    $_SESSION['flash'] = [$message, $type];
}
$checks = 0;
function check(bool $ok, string $message): void
{
    global $checks;
    if (!$ok)
        throw new RuntimeException($message);
    $checks++;
}
function rejects(callable $action, string $message): void
{
    try {
        $action();
    } catch (Exception $e) {
        check(true, $message);
        return;
    }
    throw new RuntimeException($message);
}
function latest_code(): string
{
    global $secret;
    $job = one('SELECT * FROM auth_email_queue ORDER BY id DESC LIMIT 1');
    $mail = email_open($job['payload'], $secret);
    preg_match('/code is: ([0-9]{6})/', $mail['body'], $match);
    return $match[1];
}
function cooldown(): void
{
    query('UPDATE auth_email_limits SET window_start=?,requests=0', [time() - 4000]);
}
try {
    $_SERVER['REMOTE_ADDR'] = '192.0.2.1';
    $destination = email_request_registration(['email' => 'New@Example.test', 'name' => 'New customer', 'password' => 'FixtureBark!', 'confirm_password' => 'FixtureBark!', 'return_to' => 'index.php?page=product&id=1']);
    check($destination === url('verify_email'), 'Signup destination');
    check(!one('SELECT id FROM users'), 'User created before verification');
    $id = $_SESSION['email_challenge'];
    $code = latest_code();
    $row = email_pending();
    check($row['email'] === 'new@example.test' && !str_contains($row['payload'], $code), 'Email normalization/encrypted pending data');
    rejects(fn() => email_verify('wrong'), 'Invalid format accepted');
    check((int) email_pending()['attempts'] === 1, 'Failed attempts not persisted');
    $back = email_verify($code);
    check($back === 'index.php?page=product&id=1', 'Signup return target');
    $account = one('SELECT * FROM users');
    $uid = (int) $account['id'];
    check(password_verify('FixtureBark!', $account['password_hash']), 'Password hash incorrect');
    check((int) $_SESSION['uid'] === $uid, 'Verified signup not signed in');
    rejects(fn() => email_verify($code), 'Signup code replay accepted');
    unset($_SESSION['uid']);
    cooldown();
    email_request_reset(['email' => 'new@example.test']);
    $code = latest_code();
    $oldId = $_SESSION['email_challenge'];
    rejects(fn() => email_resend(), 'Resend cooldown bypassed');
    cooldown();
    email_resend();
    $newCode = latest_code();
    check(one('SELECT revoked_at FROM auth_email_challenges WHERE id=?', [$oldId])['revoked_at'] !== null, 'Old code not revoked');
    check($_SESSION['email_challenge'] !== $oldId, 'Resend kept challenge ID');
    check(email_verify($newCode) === url('reset_password'), 'Reset grant missing');
    rejects(fn() => email_reset_password(['password' => 'FixtureLime!', 'confirm_password' => 'different']), 'Mismatched password accepted');
    check(isset($_SESSION['reset_grant']), 'Validation cleared reset grant');
    check(email_reset_password(['password' => 'FixtureLime!', 'confirm_password' => 'FixtureLime!']) === url('login'), 'Reset should require login');
    $updated = one('SELECT * FROM users WHERE id=?', [$uid]);
    check(password_verify('FixtureLime!', $updated['password_hash']), 'Password not updated');
    check(email_current_version($uid) === 1, 'Old sessions not revoked');
    check(empty($_SESSION['uid']) && empty($_SESSION['reset_grant']), 'Reset auto-login or reusable grant');
    rejects(fn() => email_reset_password(['password' => 'FixtureMoss!', 'confirm_password' => 'FixtureMoss!']), 'Reset replay accepted');
    cooldown();
    $unknown = email_request_reset(['email' => 'unknown@example.test']);
    check($unknown === url('verify_email'), 'Unknown email enumeration through redirect');
    $unknownCode = latest_code();
    rejects(fn() => email_verify($unknownCode), 'Unknown account received reset grant');
    cooldown();
    email_request_reset(['email' => 'new@example.test']);
    $correct = latest_code();
    for ($i = 0; $i < 5; $i++)
        rejects(fn() => email_verify('xxxxxx'), 'Invalid guess accepted');
    rejects(fn() => email_verify($correct), 'Five-attempt lock bypassed');
    cooldown();
    email_request_reset(['email' => 'new@example.test']);
    $correct = latest_code();
    query('UPDATE users SET active=0 WHERE id=?', [$uid]);
    rejects(fn() => email_verify($correct), 'Inactive customer recovered');
    query('UPDATE users SET active=1 WHERE id=?', [$uid]);
    cooldown();
    email_request_reset(['email' => 'new@example.test']);
    $correct = latest_code();
    query('UPDATE auth_email_challenges SET expires_at=? WHERE id=?', [time() - 1, $_SESSION['email_challenge']]);
    rejects(fn() => email_verify($correct), 'Expired code accepted');
    cooldown();
    email_request_reset(['email' => 'new@example.test']);
    $correct = latest_code();
    email_verify($correct);
    query('UPDATE users SET email=? WHERE id=?', ['changed@example.test', $uid]);
    rejects(fn() => email_reset_password(['password' => 'FixtureMoss!', 'confirm_password' => 'FixtureMoss!']), 'Changed account accepted stale grant');
    $sent = [];
    $stats = email_queue_drain(function (array $mail) use (&$sent) {
        $sent[] = $mail; }, 30);
    check($stats['skipped'] > 0, 'Revoked/dummy emails not skipped');
    check(count(array_filter($sent, fn($mail) => $mail['to'] === 'unknown@example.test')) === 0, 'Unknown address sent mail');
    check((int) (one("SELECT COUNT(*) n FROM auth_email_queue WHERE status='sent' AND payload<>''")['n']) === 0, 'Sent secrets retained');
    check(count(array_filter($sent, fn($mail) => $mail['subject'] === 'Your HIFIVE password was changed')) === 1, 'Missing password-change notice');
    ini_set('error_log', $fixture . '/worker.log');
    email_queue(['deliver' => true, 'to' => 'fixture@example.test', 'subject' => 'Retry fixture', 'body' => 'No real mail.'], $secret, null, time() + 3600);
    $retryId = (int) db()->lastInsertId();
    for ($i = 0; $i < 3; $i++) {
        query('UPDATE auth_email_queue SET available_at=0 WHERE id=?', [$retryId]);
        email_queue_drain(function () {
            throw new RuntimeException('Fixture transport failure'); }, 1);
    }
    check(one('SELECT status FROM auth_email_queue WHERE id=?', [$retryId])['status'] === 'failed', 'Failed email retried forever');
    rejects(fn() => email_password('1234567', '1234567'), 'Short password accepted');
    rejects(fn() => email_password(str_repeat('a', 73), str_repeat('a', 73)), 'Long password accepted');
    cooldown();
    $_SESSION['uid'] = $uid;
    check(email_request_reset(['email' => 'changed@example.test'], $uid) === url('verify_email'), 'Profile recovery did not start');
    $profileCode = latest_code();
    unset($_SESSION['uid']);
    rejects(fn() => email_verify($profileCode), 'Signed-out session used a profile code');
    $_SESSION['uid'] = $uid;
    check(email_verify($profileCode) === url('reset_password'), 'Profile code could not be verified');
    unset($_SESSION['uid']);
    $newPassword = ['password' => 'ProfileTwill!', 'confirm_password' => 'ProfileTwill!'];
    rejects(fn() => email_reset_password($newPassword), 'Signed-out session used a profile grant');
    $_SESSION['uid'] = $uid;
    check(email_reset_password($newPassword) === url('login') && !isset($_SESSION['uid']), 'Profile reset did not require a new sign-in');
    foreach (['AbcdefG99', 'Password123!', 'Abc defG!', 'abcdefg!', 'ABCDEFG!', 'AbcdefGh', 'Password!!', 'AbCdAbCd!'] as $invalid)
        rejects(fn() => email_password($invalid, $invalid), 'Invalid password accepted');
    foreach (['TwillAb!', 'TwillAb9!', 'TwillAb!' . str_repeat('z9', 32)] as $valid)
        check(password_verify($valid, email_password($valid, $valid)), 'Valid password rejected');
    echo "$checks email signup, recovery, resend and queue checks passed.\n";
} finally {
    session_destroy();
    unlink($fixture . '/auth.local.php');
    if (is_file($fixture . '/worker.log'))
        unlink($fixture . '/worker.log');
    rmdir($fixture);
}

