<footer class="drawer-summary" aria-label="Selected items summary">
    <p class="summary-line"><span>Selected subtotal</span><span><?= money($quote['subtotal'] / 100) ?></span></p>
    <p class="summary-line"><span>Delivery</span><span><?= money($quote['shipping'] / 100) ?></span></p>
    <p class="summary-line bag-total"><span>Estimated total</span><strong><?= money($quote['total'] / 100) ?></strong></p>
    <?php if (!empty($cartLocked)): ?><a class="btn full" href="<?=e(url('payment',['order'=>$pendingPayment['id']]))?>">Continue payment ↗</a><?php elseif ($rows && !$unavailable): ?><a class="btn full" data-cart-checkout href="<?= e(url('checkout')) ?>">Checkout
            selected items <span aria-hidden="true">↗</span></a><?php else: ?>
        <p class="notice info">
            <?= $unavailable ? 'Reduce, remove or unselect unavailable items to continue.' : 'Select at least one item to continue.' ?>
        </p><?php endif; ?>
    <?php if(empty($cartLocked)):?><small>Discounts apply at checkout. Unselected items stay in your bag.</small><?php endif;?>
</footer>