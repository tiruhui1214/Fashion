<?php
require __DIR__ . '/app/bootstrap.php';
if (!is_file(__DIR__ . '/.installed')) {
    header('Location: setup.php');
    exit;
}
try {
    db();
    if (!feature_schema_ready()) {
        http_response_code(503);
        exit('Database upgrade required. Run database/migrations/20261120_features.php with PHP CLI. See docs/FEATURES-UPGRADE.md.');
    }
    $currentUser = user();
} catch (Throwable $ex) {
    error_log($ex->getMessage());
    http_response_code(503);
    exit('The store could not load its database records. Check the PHP error log and database configuration.');
}
$page = (string) ($_GET['page'] ?? 'home');
if ($page === 'google_callback') {
    require_once __DIR__ . '/app/google-auth.php';
    google_callback();
}
if ($page === 'review_photo') {
    session_write_close();
    require_once __DIR__ . '/app/review-photos.php';
    review_photo_response($currentUser);
    exit;
}
if ($page === 'catalog' && ($_GET['sort'] ?? '') === 'new' && count($_GET) === 2)
    go('newin');
if ($page === 'payment_status') {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: private, no-store');
    header('Vary: Cookie');
    if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
        http_response_code(405);
        header('Allow: GET');
        echo json_encode(['ok' => false]);
        exit;
    }
    if (!$currentUser) {
        http_response_code(401);
        echo json_encode(['ok' => false, 'login_url' => url('login')]);
        exit;
    }
    try {
        $o = stripe_owned_order((int) ($_GET['order'] ?? 0), (int) $currentUser['id']);
        echo json_encode(['ok' => true, 'status' => $o['status'], 'payment_status' => $o['payment_status'], 'next_url' => $o['payment_status'] === 'Paid' ? url('order', ['id' => $o['id']]) : url('payment', ['order' => $o['id']])]);
    } catch (Throwable $e) {
        http_response_code(404);
        echo json_encode(['ok' => false]);
    }
    exit;
}
if ($page === 'stock_alerts') {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: private, no-store');
    header('Vary: Cookie');
    if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
        http_response_code(405);
        header('Allow: GET');
        echo json_encode(['ok' => false]);
        exit;
    }
    if (!$currentUser || $currentUser['role'] !== 'admin') {
        http_response_code(403);
        echo json_encode(['ok' => false]);
        exit;
    }
    try {
        require_once __DIR__ . '/app/stock-alerts.php';
        $alerts = admin_stock_alerts();
        ob_start();
        render_stock_alert_items($alerts);
        $html = ob_get_clean();
        echo json_encode(['ok' => true, 'count' => $alerts['count'], 'html' => $html], JSON_INVALID_UTF8_SUBSTITUTE);
    } catch (Throwable $ex) {
        error_log($ex->getMessage());
        http_response_code(500);
        echo json_encode(['ok' => false]);
    }
    exit;
}
if ($page === 'catalog_count' && $_SERVER['REQUEST_METHOD'] === 'GET') {
    session_write_close();
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    $page = 'catalog';
    $catalogCountOnly = true;
    try {
        require __DIR__ . '/app/catalog.php';
    } catch (Throwable $error) {
        http_response_code(500);
        echo '{"error":"Count unavailable"}';
    }
    exit;
}
if ($page === 'search_api') {
    require __DIR__ . '/app/search-api.php';
    exit;
}
if ($page === 'cart_drawer') {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: private, no-store');
    header('Vary: Cookie');
    if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
        http_response_code(405);
        header('Allow: GET');
        echo json_encode(['ok' => false, 'message' => 'Method not allowed.']);
        exit;
    }
    if (!$currentUser) {
        http_response_code(401);
        echo json_encode(['ok' => false, 'message' => 'Please sign in to use your bag.', 'login_url' => url('login')]);
        exit;
    }
    try {
        require_once __DIR__ . '/app/cart-drawer.php';
        echo json_encode(cart_drawer_payload((int) $currentUser['id'], ($_GET['recommend'] ?? '') === '1'), JSON_INVALID_UTF8_SUBSTITUTE);
    } catch (Throwable $ex) {
        error_log($ex->getMessage());
        http_response_code(500);
        echo json_encode(['ok' => false, 'message' => 'Could not load your bag. Please try again.']);
    }
    exit;
}
if ($page === 'assistant_api') {
    require __DIR__ . '/app/assistant-api.php';
    exit;
}
if ($page === 'assistant') {
    go('home', ['chat' => 'open']);
}
$allowed = ['home', 'newin', 'search', 'catalog', 'product', 'login', 'adminlogin', 'register', 'forgot_password', 'verify_email', 'reset_password', 'account', 'wishlist', 'cart', 'checkout', 'orders', 'order', 'payment', 'about', 'help', 'admin', 'assistant'];
if (!in_array($page, $allowed, true)) {
    $page = '404';
    http_response_code(404);
}
if (in_array($page, ['account', 'wishlist', 'cart', 'checkout', 'orders', 'order', 'payment', 'assistant'], true))
    $currentUser = login_required();
if ($page === 'admin')
    $currentUser = admin_required();
require __DIR__ . '/app/actions.php';
if ($page === 'admin' && ($_GET['section'] ?? '') === 'dashboard' && in_array($_GET['export'] ?? '', ['summary', 'csv', 'pdf'], true)) {
    $dashboardExport = $_GET['export'];
    require __DIR__ . '/app/admin-dashboard.php';
    exit;
}
if ($page === 'order' && ($_GET['document'] ?? '') === 'receipt') {
    require __DIR__ . '/app/test-receipt.php';
    exit;
}
if ($page === 'admin' && ($_GET['export'] ?? '') === 'csv' && in_array($_GET['section'] ?? '', ['orders', 'inventory', 'products'], true)) {
    $adminCsv = true;
    require __DIR__ . '/app/admin-csv.php';
    require __DIR__ . '/app/admin-' . $_GET['section'] . '.php';
    exit;
}
if ($page === 'product') {
    $p = one('SELECT p.*,c.name category,c.department FROM products p JOIN categories c ON c.id=p.category_id WHERE p.id=? AND p.active=1 AND EXISTS (SELECT 1 FROM variants available_variant WHERE available_variant.product_id=p.id AND available_variant.active=1)', [(int) ($_GET['id'] ?? 0)]);
    if (!$p)
        http_response_code(404);
}
$old = $_SESSION['old'] ?? [];
unset($_SESSION['old']);
$fieldErrors = $_SESSION['field_errors'] ?? null;
unset($_SESSION['field_errors']);
function old(string $name, $default = ''): string
{
    global $old;
    return e($old[$name] ?? $default);
}
$cartCount = $currentUser ? (int) (one('SELECT COALESCE(SUM(quantity),0) n FROM cart_items WHERE user_id=?', [$currentUser['id']])['n'] ?? 0) : 0;
?><!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <!-- Opt in before external stylesheets load during same-origin navigation. -->
    <style>
        @media (prefers-reduced-motion: no-preference) {
            @view-transition {
                navigation: auto;
            }
        }
    </style>
    <?php require __DIR__ . '/app/ui-boot.php'; ?>
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="description" content="HIFIVE — considered everyday wear for women, men and little ones.">
    <title>HIFIVE · <?= e($page === 'newin' ? 'New In' : ucfirst($page)) ?></title>
    <meta name="theme-color" content="#fcfcfa">
    <link rel="icon" type="image/svg+xml" sizes="any" href="<?= e(brand_asset('favicon')) ?>">
    <link rel="preload" href="assets/fonts/Manrope.ttf" as="font" type="font/ttf" crossorigin>
    <link rel="preload" href="assets/fonts/CormorantGaramond.ttf" as="font" type="font/ttf" crossorigin>
    <link rel="stylesheet" href="assets/style.css?v=<?= filemtime(__DIR__ . '/assets/style.css') ?>">
    <link rel="stylesheet" href="assets/password-fields.css?v=<?= filemtime(__DIR__ . '/assets/password-fields.css') ?>">
    <script data-rules="<?= e(json_encode(PASSWORD_RULES)) ?>"
        src="assets/password-fields.js?v=<?= filemtime(__DIR__ . '/assets/password-fields.js') ?>" defer></script>
    <?php if ($page !== 'admin'): ?>
        <link rel="stylesheet" href="assets/editorial.css?v=<?= filemtime(__DIR__ . '/assets/editorial.css') ?>">
        <script src="assets/editorial.js?v=<?= filemtime(__DIR__ . '/assets/editorial.js') ?>" defer></script>
    <?php endif; ?>
    <script src="assets/app.js?v=<?= filemtime(__DIR__ . '/assets/app.js') ?>" defer></script>
    <?php if ($page === 'newin'): ?>
        <link rel="stylesheet" href="assets/new-in.css?v=<?= filemtime(__DIR__ . '/assets/new-in.css') ?>">
        <script src="assets/new-in.js?v=<?= filemtime(__DIR__ . '/assets/new-in.js') ?>" defer></script>
    <?php endif; ?><?php if ($currentUser && !in_array($page, ['admin', 'login', 'adminlogin', 'register', 'forgot_password', 'verify_email', 'reset_password'], true)): ?>
        <link rel="stylesheet" href="assets/chatbot.css?v=<?= filemtime(__DIR__ . '/assets/chatbot.css') ?>">
        <script src="assets/chatbot.js?v=<?= filemtime(__DIR__ . '/assets/chatbot.js') ?>" defer></script><?php endif; ?>
    <link rel="stylesheet" href="assets/motion.css?v=<?= filemtime(__DIR__ . '/assets/motion.css') ?>">
    <script src="assets/motion.js?v=<?= filemtime(__DIR__ . '/assets/motion.js') ?>" defer></script>
    <?php if ($page === 'home'): ?>
        <script src="assets/home-hero.js?v=<?= filemtime(__DIR__ . '/assets/home-hero.js') ?>" defer></script>
    <?php endif; ?><?php if ($page !== 'admin'): ?>
        <link rel="stylesheet" href="assets/drawers.css?v=<?= filemtime(__DIR__ . '/assets/drawers.css') ?>">
        <script src="assets/drawers.js?v=<?= filemtime(__DIR__ . '/assets/drawers.js') ?>" defer></script>
    <?php endif; ?><?php if ($page !== 'admin'): ?>
        <link rel="stylesheet" href="assets/store-polish.css?v=<?= filemtime(__DIR__ . '/assets/store-polish.css') ?>">
        <script src="assets/store-polish.js?v=<?= filemtime(__DIR__ . '/assets/store-polish.js') ?>" defer></script>
    <?php endif; ?><?php if ($page === 'product'): ?>
        <link rel="stylesheet" href="assets/product-detail.css?v=<?= filemtime(__DIR__ . '/assets/product-detail.css') ?>">
        <script src="assets/product-detail.js?v=<?= filemtime(__DIR__ . '/assets/product-detail.js') ?>" defer></script>
    <?php endif; ?><?php if (in_array($page, ['about', 'help'], true)): ?>
        <link rel="stylesheet" href="assets/information.css?v=<?= filemtime(__DIR__ . '/assets/information.css') ?>">
    <?php endif; ?><?php if ($page === 'payment'): ?>
        <script src="assets/payment.js?v=<?= filemtime(__DIR__ . '/assets/payment.js') ?>" defer></script>
    <?php endif; ?><?php if ($page !== 'admin'): ?>
        <link rel="stylesheet" href="assets/commerce.css?v=<?= filemtime(__DIR__ . '/assets/commerce.css') ?>">
    <?php endif; ?><?php if (in_array($page, ['checkout', 'payment'], true)): ?>
        <script src="assets/checkout.js?v=<?= filemtime(__DIR__ . '/assets/checkout.js') ?>" defer></script>
    <?php endif; ?><?php if ($page !== 'admin'): ?>
        <link rel="stylesheet" href="assets/search.css?v=<?= filemtime(__DIR__ . '/assets/search.css') ?>">
        <script src="assets/search.js?v=<?= filemtime(__DIR__ . '/assets/search.js') ?>" defer></script>
    <?php endif; ?><?php if (in_array($page, ['product', 'admin'], true)): ?>
        <link rel="stylesheet" href="assets/reviews.css?v=<?= filemtime(__DIR__ . '/assets/reviews.css') ?>">
        <script src="assets/review-photos.js?v=<?= filemtime(__DIR__ . '/assets/review-photos.js') ?>" defer></script>
    <?php endif; ?>
    <link rel="stylesheet" href="assets/validation.css?v=<?= filemtime(__DIR__ . '/assets/validation.css') ?>">
    <script src="assets/validation.js?v=<?= filemtime(__DIR__ . '/assets/validation.js') ?>" defer></script>
    <link rel="stylesheet" href="assets/responsive.css?v=<?= filemtime(__DIR__ . '/assets/responsive.css') ?>">
    <link rel="stylesheet" href="assets/store-feedback.css?v=<?= filemtime(__DIR__ . '/assets/store-feedback.css') ?>">
    <script src="assets/store-feedback.js?v=<?= filemtime(__DIR__ . '/assets/store-feedback.js') ?>" defer></script>
    <script src="assets/responsive.js?v=<?= filemtime(__DIR__ . '/assets/responsive.js') ?>" defer></script>
    <?php if ($page === 'admin'): ?>
        <link rel="stylesheet" href="assets/dashboard.css?v=<?= filemtime(__DIR__ . '/assets/dashboard.css') ?>">
        <script src="assets/dashboard.js?v=<?= filemtime(__DIR__ . '/assets/dashboard.js') ?>" defer></script>
        <script src="assets/admin-editors.js?v=<?= filemtime(__DIR__ . '/assets/admin-editors.js') ?>" defer></script>
        <script src="assets/admin-navigation.js?v=<?= filemtime(__DIR__ . '/assets/admin-navigation.js') ?>" defer></script>
    <?php endif; ?>
    <link rel="stylesheet" href="assets/interactions.css?v=<?= filemtime(__DIR__ . '/assets/interactions.css') ?>">
    <?php if ($page !== 'admin'): ?>
        <link rel="stylesheet" href="assets/contact-layout.css?v=<?= filemtime(__DIR__ . '/assets/contact-layout.css') ?>">
        <script src="assets/contact-layout.js?v=<?= filemtime(__DIR__ . '/assets/contact-layout.js') ?>" defer></script>
    <?php endif; ?>
    <link rel="stylesheet" href="assets/safety.css?v=<?= filemtime(__DIR__ . '/assets/safety.css') ?>">
    <?php if ($page === 'admin'): ?>
        <link rel="stylesheet" href="assets/admin-workspace.css?v=<?= filemtime(__DIR__ . '/assets/admin-workspace.css') ?>">
        <script src="assets/admin-workspace.js?v=<?= filemtime(__DIR__ . '/assets/admin-workspace.js') ?>" defer></script>
    <?php endif; ?>
    <script src="assets/ui-safety.js?v=<?= filemtime(__DIR__ . '/assets/ui-safety.js') ?>" defer></script>
    <link rel="stylesheet" href="assets/skeleton.css?v=<?= filemtime(__DIR__ . '/assets/skeleton.css') ?>">
    <?php if ($page === 'catalog'): ?>
        <script src="assets/catalog-sort.js?v=<?= filemtime(__DIR__ . '/assets/catalog-sort.js') ?>" defer></script>
    <?php endif; ?>
    <script src="assets/skeleton.js?v=<?= filemtime(__DIR__ . '/assets/skeleton.js') ?>" defer></script>
    <?php if (!in_array($page, ['admin', 'adminlogin'], true)): ?>
        <link rel="stylesheet"
            href="assets/customer-interactions.css?v=<?= filemtime(__DIR__ . '/assets/customer-interactions.css') ?>">
    <?php endif; ?>
    <link rel="stylesheet" href="assets/button-shape.css?v=<?= filemtime(__DIR__ . '/assets/button-shape.css') ?>">
    <script src="assets/navigation-state.js?v=<?= filemtime(__DIR__ . '/assets/navigation-state.js') ?>" defer></script>
</head>

<body id="top" class="page-<?= e($page) ?>"
    data-navigation-session="<?= e($currentUser ? ($_SESSION['navigation_epoch'] ??= bin2hex(random_bytes(12))) : 'guest') ?>">
    <a class="skip-link" href="#main">Skip to content</a>
    <?php if ($page !== 'admin'): ?>
        <?php if ($page === 'home'): ?>
            <div class="editorial-announcement"><span class="motion-sr-only">Free Malaysia delivery on orders over RM 200</span>
                <div class="shipping-viewport" data-shipping-viewport>
                    <div class="shipping-track" data-shipping-track aria-hidden="true">
                        <div class="shipping-group"><?php for ($noticeIndex = 0; $noticeIndex < 4; $noticeIndex++): ?><span>Free
                                    Malaysia delivery on orders over RM 200</span><?php endfor; ?></div>
                    </div>
                </div><a href="<?= e(url('help', ['topic' => 'delivery'])) ?>">Delivery & returns ↗</a><button type="button"
                    data-editorial-announcement-close aria-label="Dismiss delivery announcement">×</button>
            </div><?php endif; ?><?php if ($page === 'checkout'): ?>
            <header class="site-header checkout-site-header"><a class="wordmark" href="<?= e(url()) ?>"
                    aria-label="HIFIVE home"><img class="brand-logo brand-logo-primary" src="<?= e(brand_asset()) ?>" width="72"
                        height="72" alt="HIFIVE"></a><a class="checkout-back" href="<?= e(url('cart')) ?>">← Edit shopping
                    bag</a>
            </header><?php else: ?>
            <header class="site-header editorial-header <?= $page === 'home' ? 'overlay' : '' ?>"><a class="wordmark"
                    href="<?= e(url()) ?>" aria-label="HIFIVE home"><img class="brand-logo brand-logo-primary"
                        src="<?= e(brand_asset()) ?>" width="72" height="72"
                        alt="<?= e(setting('brand_name', 'HIFIVE')) ?>"><?php if ($page === 'home'): ?><img
                            class="brand-logo brand-logo-white" src="<?= e(brand_asset('primary_white')) ?>" width="64" height="64"
                            alt="" aria-hidden="true"><?php endif; ?></a><button class="menu-toggle icon-button"
                    aria-label="Open navigation" aria-expanded="false" aria-controls="main-navigation"><svg viewBox="0 0 24 24"
                        fill="none" stroke="currentColor" stroke-width="1.4" aria-hidden="true">
                        <path d="M3 7h18M3 12h18M3 17h18" />
                    </svg></button>
                <nav class="main-nav" id="main-navigation" aria-label="Main navigation"><a href="<?= e(url('catalog')) ?>"
                        <?= ($page === 'catalog' && empty($_GET['department']) && empty($_GET['category'])) ? 'aria-current="page"' : '' ?>>Shop
                        all</a><?php foreach (['Women', 'Men', 'Kids'] as $department): ?><a
                            href="<?= e(url('catalog', ['department' => $department])) ?>" <?= ($page === 'catalog' && ($_GET['department'] ?? '') === $department) ? 'aria-current="page"' : '' ?>><?= e($department) ?></a><?php endforeach; ?><a href="<?= e(url('newin')) ?>" <?= ($page === 'newin') ? 'aria-current="page"' : '' ?>>New In</a><a href="<?= e(url('about')) ?>">Our Story</a></nav>
                <div class="header-tools"><a href="<?= e(url('search')) ?>" data-search-open aria-label="Search products"
                        title="Search"><?= icon('search') ?></a><a href="<?= e(url('wishlist')) ?>" aria-label="Wishlist"
                        title="Wishlist"><?= icon('heart') ?></a><a href="<?= e(url($currentUser ? 'account' : 'login')) ?>"
                        class="account-link" aria-label="<?= $currentUser ? 'My account' : 'Sign in' ?>"
                        title="<?= $currentUser ? 'My account' : 'Sign in' ?>"><?= icon('account') ?></a><a
                        href="<?= e(url('cart')) ?>" class="bag-link"
                        aria-label="Shopping bag, <?= $cartCount ?> items"><?= icon('bag') ?>
                        <span><?= $cartCount ?></span></a></div>
            </header><?php endif; ?>
    <?php endif; ?>
    <?php if (isset($_SESSION['flash'])):
        [$msg, $type] = $_SESSION['flash'];
        unset($_SESSION['flash']); ?>
        <div class="notice toast <?= e($type) ?>" role="status"><?= e($msg) ?><button type="button"
                aria-label="Dismiss notification" data-dismiss>×</button></div><?php endif; ?>
    <?php if ($fieldErrors): ?>
        <script type="application/json"
            data-validation-errors><?= json_encode($fieldErrors, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
    <?php endif; ?>
    <main id="main">
        <?php
        try {
            if (in_array($page, ['forgot_password', 'verify_email', 'reset_password'], true))
                require __DIR__ . '/app/email-auth-page.php';
            elseif ($page === 'admin')
                require __DIR__ . '/app/admin.php';
            elseif ($page === 'home')
                require __DIR__ . '/app/home.php';
            elseif ($page === 'payment')
                require __DIR__ . '/app/payment.php';
            elseif ($page === 'search')
                require __DIR__ . '/app/search-page.php';
            elseif ($page === 'newin')
                require __DIR__ . '/app/new-in.php';
            elseif (in_array($page, ['catalog', 'product'], true))
                require __DIR__ . '/app/catalog.php';
            elseif (in_array($page, ['cart', 'checkout', 'orders', 'order', 'wishlist'], true))
                require __DIR__ . '/app/shop.php';
            else
                require __DIR__ . '/app/account.php';
        } catch (Throwable $ex) {
            error_log($ex->getMessage());
            http_response_code(500);
            echo '<section class="container empty-state"><h1>Something needs attention.</h1><p>Please try again. If this continues, check the PHP error log.</p><a href="index.php" class="btn">Back to the store</a></section>';
        }
        ?>
    </main>
    <?php if ($page !== 'admin'): ?>
        <?php if ($page === 'home'): ?>
            <section class="service-strip service-promises" aria-label="Shopping with HIFIVE">
                <div class="service-promise">
                    <div>
                        <h3>Thoughtfully selected</h3>
                    </div>
                </div>
                <div class="service-promise">
                    <div>
                        <h3>Complimentary delivery</h3>
                        <p>Across Malaysia on orders of RM 200 or more.</p>
                    </div>
                </div>
                <div class="service-promise">
                    <div>
                        <h3>Everyday favourites</h3>
                    </div>
                </div>
            </section>
        <?php else: ?>
            <section class="service-strip"><span>Thoughtfully selected</span><span>Free Malaysia delivery over RM
                    200</span><span>Made for everyday moments</span></section>
        <?php endif; ?>
        <footer class="site-footer">
            <div><a class="wordmark footer-brand" href="index.php"><img class="brand-symbol"
                        src="<?= e(brand_asset('brand')) ?>" width="96" height="96" loading="lazy" alt=""><span
                        class="brand-name"><?= e(setting('brand_name', 'HIFIVE')) ?></span></a>
                <p>Considered everyday wear.</p><small>Student project · Test checkout</small>
            </div>
            <div>
                <h3>About HIFIVE</h3><a href="<?= e(url('about')) ?>">Our story</a><a href="<?= e(url('catalog')) ?>">The
                    collection</a><a href="<?= e(url('newin')) ?>">New In</a>
            </div>
            <div>
                <h3>Customer Care</h3><a href="<?= e(url('help', ['topic' => 'delivery'])) ?>">Delivery & returns</a><a
                    href="<?= e(url('help', ['topic' => 'size'])) ?>">Size guide</a><a
                    href="<?= e(url('help', ['topic' => 'contact'])) ?>">Contact & FAQ</a><a
                    href="<?= e(url('help', ['topic' => 'order-help'])) ?>">Order help</a><a
                    href="<?= e(url('help', ['topic' => 'care'])) ?>">Garment care</a>
            </div>
            <div>
                <h3>Your HIFIVE</h3><a href="<?= e(url('account')) ?>">My account</a><a href="<?= e(url('orders')) ?>">My
                    orders</a><a
                    href="<?= e(url('wishlist')) ?>">Wishlist</a><?php if (($currentUser['role'] ?? '') === 'admin'): ?><a
                        href="<?= e(url('admin')) ?>">Manage store →</a><?php endif; ?>
            </div>
            <div class="footer-bottom"><span>© <?= date('Y') ?> HIFIVE · Assignment demonstration</span><span
                    class="footer-legal"><a href="<?= e(url('help', ['topic' => 'privacy'])) ?>">Privacy Policy</a><a
                        href="<?= e(url('help', ['topic' => 'terms'])) ?>">Terms of Use</a><a
                        href="<?= e(url('help', ['topic' => 'cookies'])) ?>">Cookies & storage</a></span><span>Malaysia ·
                    MYR</span></div>
        </footer><?php require __DIR__ . '/app/search-dialog.php';
        if ($currentUser): ?>
            <dialog class="shop-drawer cart-drawer" data-cart-drawer data-endpoint="<?= e(url('cart_drawer')) ?>"
                aria-labelledby="cart-drawer-title">
                <header class="shop-drawer-header">
                    <h2 id="cart-drawer-title">Your shopping bag. <span class="drawer-bag-count"
                            data-drawer-bag-count><?= (int) $cartCount ?></span></h2><button type="button" data-drawer-close
                        aria-label="Close shopping bag">&times;</button>
                </header>
                <p class="drawer-status" role="status" data-cart-status></p>
                <div class="shop-drawer-content" data-cart-content></div>
            </dialog><?php endif;
        require __DIR__ . '/app/assistant-widget.php';
    endif; ?>
</body>

</html>