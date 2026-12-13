<footer class="drawer-summary" aria-label="Selected items summary">
    <?php if (empty($cartLocked)):
        $remaining = max(0, FREE_DELIVERY_THRESHOLD_CENTS - $quote['subtotal']); ?>
        <div class="bag-delivery-progress">
            <p><?= $remaining ? 'Add ' . money($remaining / 100) . ' in selected items for free delivery.' : 'Free delivery unlocked.' ?>
            </p>
            <progress aria-label="Progress towards free delivery" max="<?= FREE_DELIVERY_THRESHOLD_CENTS ?>"
                value="<?= min(FREE_DELIVERY_THRESHOLD_CENTS, $quote['subtotal']) ?>"></progress>
        </div>
    <?php endif; ?>
    <p class="summary-line"><span>Selected subtotal</span><span data-bag-amount="subtotal"
            data-cents="<?= $quote['subtotal'] ?>"><?= money($quote['subtotal'] / 100) ?></span></p>
    <p class="summary-line"><span>Delivery</span><span data-bag-amount="shipping"
            data-cents="<?= $quote['shipping'] ?>"><?= money($quote['shipping'] / 100) ?></span></p>
    <p class="summary-line bag-total"><span>Estimated total</span><strong data-bag-amount="total"
            data-cents="<?= $quote['total'] ?>"><?= money($quote['total'] / 100) ?></strong></p>
    <?php if (!empty($cartLocked)): ?><a class="btn full"
            href="<?= e(url('payment', ['order' => $pendingPayment['id']])) ?>">Continue payment
            ↗</a><?php elseif ($rows && !$unavailable): ?><a class="btn full" data-cart-checkout
            href="<?= e(url('checkout')) ?>">Checkout
            selected items <span aria-hidden="true">↗</span></a><?php else: ?>
        <p class="notice info">
            <?= $unavailable ? 'Reduce, remove or unselect unavailable items to continue.' : 'Select at least one item to continue.' ?>
        </p><?php endif; ?>
    <?php if (empty($cartLocked)): ?><small>Discounts apply at checkout. Unselected items stay in your
            bag.</small><?php endif; ?>
</footer>