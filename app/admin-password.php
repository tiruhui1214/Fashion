<?php
declare(strict_types=1);

function admin_update_password(int $id, string $password, string $confirmation, ?string $current): int
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $admin = one("SELECT password_hash,email FROM users WHERE id=? AND role='admin' AND active=1 FOR UPDATE", [$id]);
        if (!$admin || ($current !== null && !password_verify($current, $admin['password_hash']))) {
            throw new FormValidationException('Current password is incorrect.', ['current_password' => 'Check your current password.']);
        }
        if (password_verify($password, $admin['password_hash'])) {
            throw new FormValidationException('Choose a different new password.', ['password' => 'Choose a different new password.']);
        }
        $hash = new_password_hash($password, $confirmation, $admin['email']);
        query('INSERT IGNORE INTO auth_security(user_id,session_version,email_verified_at) VALUES(?,0,NULL)', [$id]);
        query('UPDATE users SET password_hash=? WHERE id=?', [$hash, $id]);
        query('UPDATE auth_security SET session_version=session_version+1 WHERE user_id=?', [$id]);
        $version = email_session_version($id);
        $pdo->commit();
        return $version;
    } catch (Throwable $error) {
        if ($pdo->inTransaction())
            $pdo->rollBack();
        throw $error;
    }
}
