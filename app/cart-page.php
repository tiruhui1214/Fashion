<?php
require_once __DIR__ . '/cart-service.php';
$uid = (int) $currentUser['id'];
$pendingPayment = stripe_pending_order($uid);
$allRows = cart_rows($uid);
$lockedCartItems = array_fill_keys(array_column(stripe_reserved_cart_items($pendingPayment), 'cart_item_id'), true);
$editableRows = array_values(array_filter($allRows, fn($r) => !isset($lockedCartItems[$r['id']])));
$rows = array_values(array_filter($editableRows, fn($r) => (bool) $r['is_selected']));
$quote = checkout_quote($rows);
$unavailable = (bool) array_filter($rows, fn($r) => !$r['active'] || (int) $r['quantity'] > (int) $r['stock']);
$variantOptions = cart_variant_options($editableRows);
$isDrawer = false;
$cartSelectionId = 'cart-selection';
?>
<section class="container section cart-page">
    <header class="commerce-heading">
        <h1>Your shopping bag<span>.</span></h1>
    </header>
    <?php $cartLocked = (bool) $pendingPayment;
    if ($cartLocked):
        require __DIR__ . '/cart-payment-notice.php'; endif; ?>
    <?php if (!$allRows): ?>
        <div class="empty-state">
            <h2>Your bag is waiting.</h2><a class="btn" href="<?= e(url('catalog')) ?>">Explore the collection ↗</a>
        </div>
    <?php else: ?>
        <div class="cart-page-shell">
            <div class="drawer-cart-body"><?php if ($editableRows): ?>
                    <form method="post" action="<?= e(url('cart')) ?>" id="<?= $cartSelectionId ?>" class="drawer-selection">
                        <?= token() ?><input type="hidden" name="action" value="cart_select"><label class="checkbox"><input
                                type="checkbox" data-select-all <?= count($rows) === count($editableRows) ? 'checked' : '' ?>>Select
                            all</label><button class="bag-update">Update selection</button></form><?php endif; ?>
                <?php require __DIR__ . '/cart-items.php'; ?>
                <?php if (!$cartLocked): ?>
                    <section class="cart-page-recommendations">
                        <h2>Complete your selection.</h2>
                        <?php if ($rows):
                            require_once __DIR__ . '/recommendations.php';
                            render_recommendations(recommendations([], '', [], $rows), true); else: ?>
                            <p data-cart-recommendation-prompt>Select an item above to see matching pieces.</p><?php endif; ?>
                    </section><?php endif; ?>
                <a class="text-link bag-continue" href="<?= e(url('catalog')) ?>">Continue shopping ↗</a>
            </div><?php require __DIR__ . '/cart-summary.php'; ?>
        </div><?php endif; ?>
</section>