<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }

require __DIR__.'/../app/bootstrap.php';
require_once __DIR__.'/../app/validation.php';
require_once __DIR__.'/../app/admin-password.php';

$email = (string)($argv[1] ?? '');
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    fwrite(STDERR, "Usage: php database/recover-admin-password.php administrator@example.com\n");
    exit(1);
}
try {
    $admin = one("SELECT id FROM users WHERE email=? AND role='admin' AND active=1", [$email]);
    if (!$admin) throw new RuntimeException('Active administrator not found.');
    fwrite(STDOUT, "Confirm the administrator has verified their identity. Type RESET to replace the password: ");
    if (trim((string)fgets(STDIN)) !== 'RESET') exit(1);
    $password = 'Aa!' . strtr(bin2hex(random_bytes(20)), '0123456789', 'GHIJKLMNOP');
    admin_update_password((int)$admin['id'], $password, $password, null);
    fwrite(STDOUT, "Temporary password: $password\nShare it privately and have the administrator change it immediately. Existing sessions have been revoked.\n");
} catch (Throwable $error) {
    fwrite(STDERR, "Recovery failed. Check the active administrator account, database connection and auth_security migration.\n");
    exit(1);
}
