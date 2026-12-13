<?php $cartLocked = (bool) $pendingPayment;
if ($cartLocked):
    require __DIR__ . '/cart-payment-notice.php'; endif; ?>
<?php if (!$allRows): ?>
    <div class="drawer-empty">
        <h3>Your bag is empty.</h3><a class="btn" href="<?= e(url('catalog')) ?>">Explore the collection ↗</a>
    </div>
<?php else:
    $isDrawer = true;
    $cartSelectionId = 'drawer-cart-selection'; ?>
    <div class="drawer-cart-body"><?php if ($editableRows): ?>
            <form method="post" action="<?= e(url('cart')) ?>" id="<?= $cartSelectionId ?>" class="drawer-selection">
                <?= token() ?><input type="hidden" name="action" value="cart_select"><label class="checkbox"><input
                        type="checkbox" data-drawer-select-all <?= count($rows) === count($editableRows) ? 'checked' : '' ?>>Select
                    all</label><span><?= count($rows) ?> of <?= count($editableRows) ?> selected</span></form><?php endif; ?>
        <div class="drawer-items"><?php require __DIR__ . '/cart-items.php'; ?></div>
        <?php if (!$cartLocked): ?>
            <section class="drawer-recommendations">
                <h3>Complete your selection.</h3><?php if ($rows): ?>
                    <p data-recommendation-status role="status"></p>
                    <div data-cart-recommendations data-selection-key="<?= e($selectionKey) ?>"></div><?php else: ?>
                    <p data-cart-recommendation-prompt>Select an item to see recommendations.</p><?php endif; ?>
            </section><?php endif; ?>
    </div>
    <?php require __DIR__ . '/cart-summary.php'; endif; ?>