<?php if (in_array($page, ['about', 'help'], true)) {
    require __DIR__ . '/information.php';
    return;
}
if (in_array($page, ['login', 'adminlogin', 'register'], true)): require __DIR__ . '/auth.php'; ?>
<?php elseif ($page === 'account'):
    require __DIR__ . '/account-profile.php'; ?>
<?php else:
    http_response_code(404); ?>
    <section class="container empty-state">
        <p class="eyebrow">404 / A LITTLE DETOUR</p>
        <h1>Let's find your way back.</h1><a class="btn" href="index.php">Back to HIFIVE →</a>
    </section><?php endif; ?>