<?php if (in_array($page, ['cart', 'checkout'], true)) {
    require __DIR__ . '/shop-checkout.php';
    return;
}
$uid = (int) $currentUser['id'];
$standaloneWishlist = $page === 'wishlist' && ($_GET['from'] ?? '') !== 'account'; ?>
<?php if ($standaloneWishlist): ?>
    <section class="container section wishlist-space"><?php else:
    require __DIR__ . '/account-shell-start.php'; endif; ?>
    <section class="shop-page account-shop-content <?= $page === 'order' ? 'order-detail-page' : '' ?>">
        <?php if ($page === 'wishlist'): ?>    <?php if ($standaloneWishlist): ?>
                <h1>Saved for later.</h1><?php else: ?>
                <h2>Saved for later.</h2>
            <?php endif; ?>    <?php $products = all('SELECT p.*,c.department FROM wishlist w JOIN products p ON p.id=w.product_id JOIN categories c ON c.id=p.category_id WHERE w.user_id=? AND p.active=1', [$uid]); ?>
            <p class="wishlist-count" data-wishlist-count aria-live="polite"><?= count($products) ?> saved
                <?= count($products) === 1 ? 'piece' : 'pieces' ?></p>
            <div class="product-grid" data-wishlist-grid <?= $products ? '' : 'hidden' ?>>
                <?php foreach ($products as $p):
                    $p['is_saved'] = true;
                    product_card($p); endforeach; ?></div>
            <div class="empty-state wishlist-empty" data-wishlist-empty <?= $products ? 'hidden' : '' ?>>
                <h2>Your wishlist is waiting.</h2>
                <p>Save pieces you love with the heart button.</p><a class="btn" href="<?= e(url('catalog')) ?>">Explore the
                    collection</a>
            </div>
        <?php elseif ($page === 'orders'): require __DIR__ . '/customer-orders.php'; ?>
        <?php elseif ($page === 'order'):
            require __DIR__ . '/order-detail.php'; ?>
        <?php endif; ?>
    </section>
    <?php if ($standaloneWishlist): ?>
    </section><?php else:
        require __DIR__ . '/account-shell-end.php'; endif; ?>