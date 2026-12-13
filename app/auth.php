<?php $isAdminLogin = $page === 'adminlogin';
$isRegister = $page === 'register';
$authReturn = navigation_target($_GET['return_to'] ?? null, $isAdminLogin ? 'admin' : 'customer');
$authParams = $authReturn ? ['return_to' => $authReturn] : [];
$authBrowse = $authReturn;
if ($authBrowse) {
    parse_str(parse_url($authBrowse, PHP_URL_QUERY) ?? '', $authBrowseQuery);
    if (!in_array($authBrowseQuery['page'] ?? '', ['home', 'catalog', 'product', 'newin', 'search', 'about', 'help'], true))
        $authBrowse = null;
} ?>
<section class="auth-layout auth-editorial">
    <div class="auth-art"><img src="<?= e(safe_image(signin_image())) ?>" alt="" decoding="async">
        <div>
            <h2>Make room<br>for what matters.</h2>
        </div>
    </div>
    <div class="auth-panel">
        <div class="auth-form-wrap">
            <h1><?= $isAdminLogin ? 'Admin sign in.' : ($isRegister ? 'Make yourself at home.' : 'Welcome back.') ?></h1>
            <?php if (!$isAdminLogin):
                require_once __DIR__ . '/google-auth.php';
                $googleAvailable = google_ready(); ?>
                <form method="post" class="google-signin-form"><?= token() ?><input type="hidden" name="action"
                        value="google_start"><?php if ($authReturn): ?><input type="hidden" name="return_to"
                            value="<?= e($authReturn) ?>"><?php endif; ?><button class="google-signin-button" type="submit"
                        <?= $googleAvailable ? '' : 'disabled' ?>><img src="assets/google-g.png" width="20" height="20" alt=""
                            aria-hidden="true"><span>Continue with Google</span></button></form>
                <?php if (!$googleAvailable): ?>
                    <p class="google-unavailable">Google sign-in is currently unavailable. You can use email below.</p>
                <?php endif; ?>
                <div class="auth-divider"><span>or use email</span></div>
            <?php endif; ?>
            <?php if ($isAdminLogin && isset($_GET['recovery'])): ?>
                <p>Contact the HIFIVE server administrator to recover your staff account. After they verify your identity,
                    they can issue a temporary password. Sign in with it, then change it in Account settings.</p>
                <p class="auth-switch"><a href="<?= e(url('adminlogin', $authParams)) ?>">Back to admin sign in</a></p>
            <?php else: ?>
                <form method="post" class="form-grid auth-form"><?= token() ?><input type="hidden" name="action"
                        value="<?= $isRegister ? 'register' : 'login' ?>"><?php if ($authReturn): ?><input type="hidden"
                            name="return_to" value="<?= e($authReturn) ?>"><?php endif; ?>
                    <?php if (!$isRegister): ?><input type="hidden" name="login_role"
                            value="<?= $isAdminLogin ? 'admin' : 'customer' ?>"><?php endif; ?>
                    <?php if ($isRegister): ?><label>Full name<input name="name" value="<?= old('name') ?>" maxlength="100"
                                required autocomplete="name"></label><?php endif; ?>
                    <label>Email address<input name="email" type="email" value="<?= old('email') ?>" maxlength="190" required
                            autocomplete="email" inputmode="email"></label>
                    <label>Password<input name="password" type="password" required <?= $isRegister ? 'minlength="8" maxlength="72"' : '' ?> autocomplete="<?= $isRegister ? 'new-password' : 'current-password' ?>"></label>
                    <?php if ($isRegister): ?><label>Confirm password<input name="confirm_password" type="password" required
                                minlength="8" maxlength="72" autocomplete="new-password"></label><small
                            class="password-static-rule">Minimum 8 characters</small><?php endif; ?>
                    <button class="btn full"><?= $isRegister ? 'Create account' : ($isAdminLogin ? 'Admin sign in' : 'Sign in') ?>
                        <span aria-hidden="true">↗</span></button>
                </form>
                <?php if ($isAdminLogin): ?>
                    <p class="auth-forgot"><a class="text-link"
                            href="<?= e(url('adminlogin', $authParams + ['recovery' => '1'])) ?>">Forgot admin password?</a></p>
                <?php endif; ?>
            <?php endif; ?>
            <?php if (!$isAdminLogin && !$isRegister): ?>
                <p class="auth-forgot"><a class="text-link" href="<?= e(url('forgot_password', $authParams)) ?>">Forgot
                        password?</a></p><?php endif; ?>
            <?php if ($isAdminLogin): ?>
                <p class="auth-switch"><a href="<?= e(url('login')) ?>">Back to customer sign in</a></p>
            <?php elseif ($isRegister): ?>
                <p class="auth-switch">Already have an account? <a href="<?= e(url('login', $authParams)) ?>">Sign in</a></p>
            <?php else: ?>
                <p class="auth-switch">New to HIFIVE? <a href="<?= e(url('register', $authParams)) ?>">Create an account</a>
                </p>
                <div class="auth-secondary"><a
                        href="<?= e($authBrowse ?? url('catalog')) ?>"><?= $authBrowse ? 'Back to your selection' : 'Continue browsing' ?></a><a
                        href="<?= e(url('adminlogin')) ?>">Admin sign in</a></div><?php endif; ?>
        </div>
    </div>
</section>