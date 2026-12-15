<?php
require_once __DIR__ . '/test-receipt-rules.php';
$o = one('SELECT * FROM orders WHERE id=? AND user_id=?', [(int) ($_GET['id'] ?? 0), $uid]);
if (!$o) {
    http_response_code(404);
    echo '<h1>Order not found.</h1>';
    return;
}
$titles = ['Confirmed' => 'Your order is confirmed.', 'Processing' => 'Your order is being prepared.', 'Shipped' => 'Your order is marked shipped.', 'Completed' => 'Your order is complete.', 'Cancelled' => 'Your order was cancelled.', 'Expired' => 'Your checkout has expired.', 'PaymentFailed' => 'Your payment was not completed.', 'PendingPayment' => 'Your payment is pending.'];
$stripeOrder = ($o['payment_provider'] ?? '') === 'stripe';
$pending = $o['status'] === 'PendingPayment';
$accepted = in_array($o['status'], ['Confirmed', 'Processing', 'Shipped', 'Completed'], true) && (!$stripeOrder || $o['payment_status'] === 'Paid');
$payment = one('SELECT * FROM payments WHERE order_id=?', [$o['id']]);
?>
<a class="text-link order-detail-back" href="<?= e(url('orders')) ?>">← Back to my orders</a>
<header class="commerce-heading order-confirm-heading"><?php if ($accepted): ?><span class="order-check"
            aria-hidden="true">✓</span><?php endif; ?>
    <h1><?= e($titles[$o['status']] ?? 'Your order record.') ?></h1><?php if ($pending): ?>
        <p>Complete your test payment to confirm your order.</p><?php endif; ?>
    <div class="order-meta"><strong><?= e($o['reference']) ?></strong><span
            class="badge"><?= e($o['status']) ?></span><time><?= e($o['created_at']) ?></time></div>
</header>
<?php
$timeline = [['label' => 'Order placed', 'time' => $o['created_at'], 'status' => null]];
foreach (all('SELECT to_status,changed_at FROM order_status_history WHERE order_id=? ORDER BY id', [$o['id']]) as $event) {
    $status = $event['to_status'];
    $timeline[] = ['label' => rtrim($titles[$status] ?? $status, '.'), 'time' => $event['changed_at'], 'status' => $status];
}
if ($timeline[array_key_last($timeline)]['status'] !== $o['status']) {
    $timeline[] = ['label' => rtrim($titles[$o['status']] ?? $o['status'], '.'), 'time' => null, 'status' => $o['status']];
}
?>
<section class="order-timeline" aria-labelledby="order-timeline-title">
    <h2 id="order-timeline-title">Order timeline</h2>
    <ol><?php foreach ($timeline as $index => $step):
        $latest = $index === array_key_last($timeline); ?>
            <li <?= $latest ? 'aria-current="step"' : '' ?>>
                <strong><?= e($step['label']) ?></strong>
                <?php if ($step['time']): ?><time
                        datetime="<?= e(str_replace(' ', 'T', $step['time'])) ?>"><?= e(date('d M Y, H:i', strtotime($step['time']))) ?></time><?php endif; ?>
            </li>
        <?php endforeach; ?>
    </ol>
</section>
<?php if ($pending && $stripeOrder): ?>
    <p class="notice info">Your selected stock is reserved while this test checkout is open.</p>
    <div class="order-payment-actions">
        <a class="btn" href="<?= e(url('payment', ['order' => $o['id']])) ?>">Continue payment ↗</a>
        <form method="post" data-confirm="Your items will stay in your shopping bag."
            data-confirm-title="Cancel this unpaid order?" data-confirm-label="Cancel unpaid order"
            data-confirm-cancel-label="Keep order">
            <?= token() ?>
            <input type="hidden" name="action" value="stripe_cancel">
            <input type="hidden" name="id" value="<?= (int) $o['id'] ?>">
            <button type="submit" class="text-button danger">Cancel unpaid order</button>
        </form>
    </div>
<?php endif; ?>
<div class="commerce-layout order-detail-layout">
    <section class="order-selection">
        <h2>Your selection</h2><?php foreach (all('SELECT * FROM order_items WHERE order_id=?', [$o['id']]) as $r): ?>
            <article class="order-piece"><img src="<?= e(safe_image($r['image'])) ?>" alt="<?= e($r['name']) ?>" width="112"
                    height="148">
                <div>
                    <h3><?= e($r['name']) ?></h3>
                    <p><?= e($r['color'] . ' / ' . $r['size']) ?></p>
                    <p>Quantity <?= $r['quantity'] ?></p><?php if ($o['status'] === 'Completed'): ?><a
                            href="<?= e(url('product', ['id' => $r['product_id']])) ?>#reviews">Write / edit review
                            ↗</a><?php endif; ?>
                </div><strong><?= money((float) $r['unit_price'] * $r['quantity']) ?></strong>
            </article><?php endforeach; ?>
    </section>
    <aside class="commerce-summary order-detail-summary">
        <h2>Delivery details</h2>
        <p class="order-delivery"><?= e($o['recipient']) ?><br><?= e($o['phone']) ?><br><?= e($o['address']) ?></p>
        <div class="commerce-totals">
            <p class="summary-line"><span>Subtotal</span><span><?= money($o['subtotal']) ?></span></p>
            <p class="summary-line"><span>Discount
                    <?= e($o['promo_code_used'] ?? '') ?></span><span>−<?= money($o['discount_amount']) ?></span></p>
            <p class="summary-line"><span>Delivery</span><span><?= money($o['shipping']) ?></span></p>
            <p class="summary-line summary-total"><span>Total
                    <small>MYR</small></span><strong><?= money($o['total']) ?></strong></p>
        </div>
        <details class="order-payment-record">
            <summary>Payment record · <span
                    class="badge"><?= e($payment['payment_status'] ?? $o['payment_status']) ?></span></summary>
            <dl class="payment-facts">
                <div>
                    <dt>Method</dt>
                    <dd><?= e($payment['payment_method'] ?? ($stripeOrder ? 'Stripe test' : 'Simulated')) ?></dd>
                </div>
                <div>
                    <dt>Amount</dt>
                    <dd><?= money($payment['amount'] ?? $o['total']) ?></dd>
                </div>
                <div>
                    <dt>Status</dt>
                    <dd><?= e($payment['payment_status'] ?? $o['payment_status']) ?></dd>
                </div>
                <div>
                    <dt>Paid at</dt>
                    <dd><?= e($payment['paid_at'] ?? 'Not paid') ?></dd>
                </div><?php if ($payment): ?>
                    <div class="payment-reference-row">
                        <dt>Payment reference</dt>
                        <dd><?= e($payment['payment_reference']) ?></dd>
                    </div><?php endif; ?>
            </dl>
        </details>
        <div class="order-detail-support">
            <?php if (test_receipt_available($o)): ?>
                <a class="text-link" target="_blank" rel="noopener"
                    href="<?= e(url('order', ['id' => $o['id'], 'document' => 'receipt'])) ?>">Download test receipt</a>
            <?php endif; ?>
            <a class="text-link" href="<?= e(url('help', ['topic' => 'contact', 'order' => $o['id']])) ?>">Contact about this order</a>
        </div>
        <p class="checkout-test-note"><?= $stripeOrder ? 'Stripe sandbox order' : 'Demonstration order' ?> · No real money
            collected.</p>
        <?php if (!$stripeOrder && in_array($o['status'], ['Confirmed', 'Processing'], true)): ?>
            <form method="post" data-confirm="Cancel this order? Its stock will be restored."><?= token() ?><input
                    type="hidden" name="action" value="cancel_order"><input type="hidden" name="id"
                    value="<?= $o['id'] ?>"><button class="text-button danger">Cancel order</button></form><?php endif; ?>
    </aside>
</div>
<div class="order-detail-footer">
    <a class="btn secondary" href="<?= e(url('catalog')) ?>">Continue shopping ↗</a>
</div>
