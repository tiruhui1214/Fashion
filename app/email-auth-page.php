<?php
require_once __DIR__ . '/email-auth.php';
$return = navigation_target($_GET['return_to'] ?? null);
$params = $return ? ['return_to' => $return] : [];
$isForgot = $page === 'forgot_password';
$isReset = $page === 'reset_password';
$available = email_enabled() && email_schema_ready();
$pending = $available ? email_pending() : null;
$grant = $_SESSION['reset_grant'] ?? null;
$profileUrl = url('account', ['tab' => 'details']) . '#account-security';
$profileFlow = user() !== null;
if (!email_flow_allowed($_SESSION['email_profile_id'] ?? null))
    $pending = null;
if (!$return && $pending) {
    try {
        $payload = email_open($pending['payload'], google_config()['email_secret']);
        $return = navigation_target($payload['return_to'] ?? null);
    } catch (Throwable $e) {
        $pending = null;
    }
}
if (!$return && is_array($grant))
    $return = navigation_target($grant['return_to'] ?? null);
$params = $return ? ['return_to' => $return] : [];
$title = $isForgot ? 'Forgot your password?' : ($isReset ? 'Choose a new password.' : 'Check your email.');
$canReset = $available && is_array($grant) && email_flow_allowed($grant['profile_id'] ?? null) && (int) $grant['expires_at'] > time();
$cooldown = $pending ? max(0, 60 - (time() - (int) $pending['created_at'])) : 0;
?>
<section class="auth-layout auth-editorial">
    <div class="auth-art"><img src="<?= e(safe_image(signin_image())) ?>" alt="">
        <div>
            <h2>Make room<br>for what matters.</h2>
        </div>
    </div>
    <div class="auth-panel">
        <div class="auth-form-wrap">
            <h1><?= e($title) ?></h1>
            <?php if (!$available): ?>
                <p>Email verification is currently unavailable. Please try again later.</p>
            <?php elseif ($isForgot && !$profileFlow): ?>
                <p class="auth-help">Enter your account email. If it belongs to an active customer account, we will email a
                    verification code.</p>
                <form method="post" class="form-grid auth-form"><?= token() ?><input type="hidden" name="action"
                        value="email_forgot"><?php if ($return): ?><input type="hidden" name="return_to"
                            value="<?= e($return) ?>"><?php endif; ?><label>Email address<input type="email" name="email"
                            maxlength="190" autocomplete="email" value="<?= old('email') ?>" required></label><button
                        class="btn full" type="submit">Request reset code</button></form>
            <?php elseif ($isForgot): ?>
                <p><a class="text-link" href="<?= e($profileUrl) ?>">Request a code in account security</a></p>
            <?php elseif ($isReset && $canReset): ?>
                <form method="post" class="form-grid auth-form"><?= token() ?><input type="hidden" name="action"
                        value="email_reset"><label>New password<input type="password"
                            data-account-email="<?= e($grant['email']) ?>" name="password" minlength="8" maxlength="72"
                            autocomplete="new-password" required></label><label>Confirm new password<input type="password"
                            name="confirm_password" minlength="8" maxlength="72" autocomplete="new-password"
                            required></label><small>After updating your password, sign in again on each
                        device.</small><button type="submit" class="btn full">Update password</button></form>
            <?php elseif (!$isReset && $pending): ?>
                <p class="auth-help">Request submitted for <strong><?= e(email_mask($pending['email'])) ?></strong>.
                    <?= $pending['purpose'] === 'reset' ? 'If this email belongs to an active customer account, a code will arrive.' : 'Your verification email is queued.' ?>
                    Delivery usually starts within a minute. Check your spam folder too.</p>
                <p class="auth-help">Use the latest six-digit code within 10 minutes of requesting it. No email yet? You can
                    request a replacement below.</p>
                <?php if ($pending['purpose'] === 'register' && one("SELECT id FROM auth_email_queue WHERE challenge_id=? AND status='failed'", [$pending['id']])): ?>
                    <p class="notice error" role="alert">We could not deliver this email. Request a new code, or try again
                        later.</p><?php endif; ?>
                <form method="post" class="form-grid auth-form"><?= token() ?><input type="hidden" name="action"
                        value="email_verify"><label>Verification code<input class="verification-code" type="text"
                            name="code" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" minlength="6"
                            maxlength="6" placeholder="000000" required></label><button type="submit"
                        class="btn full">Verify email</button></form>
                <form method="post" class="email-resend auth-form"><?= token() ?><input type="hidden" name="action"
                        value="email_resend"><button class="text-button" type="submit" data-resend-seconds="<?= $cooldown ?>"
                        <?= $cooldown ? 'disabled' : '' ?>><?= $cooldown ? 'Resend in ' . $cooldown . 's' : 'Resend code' ?></button></form>
                <?php if (!$profileFlow): ?>
                    <p class="auth-switch"><a
                            href="<?= e(url($pending['purpose'] === 'register' ? 'register' : 'forgot_password', $params)) ?>">Use a
                            different email</a></p><?php endif; ?>
            <?php else: ?>
                <p>Your verification session has expired. Please start a new request.</p>
                <p><a class="text-link" href="<?= e($profileFlow ? $profileUrl : url('forgot_password', $params)) ?>">Request
                        another reset code</a></p><?php endif; ?>
            <p class="auth-switch"><a
                    href="<?= e($profileFlow ? $profileUrl : url('login', $params)) ?>"><?= $profileFlow ? 'Back to account security' : 'Back to sign in' ?></a>
            </p>
        </div>
    </div>
</section>