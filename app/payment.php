<?php
require_once __DIR__ . '/test-receipt-rules.php';
try {
    $paymentOrder = stripe_owned_order((int) ($_GET['order'] ?? 0), (int) $currentUser['id']);
} catch (RuntimeException $e) {
    echo '<section class="container section"><h1>Order not found.</h1></section>';
    return;
}
if (($paymentOrder['payment_provider'] ?? '') !== 'stripe') {
    echo '<section class="container section"><a href="' . e(url('order', ['id' => $paymentOrder['id']])) . '">View order →</a></section>';
    return;
}
$pending = $paymentOrder['status'] === 'PendingPayment';
$paid = $paymentOrder['payment_status'] === 'Paid';
?>
<section class="container section narrow payment-page <?= $paid ? "payment-confirmed" : "" ?>" data-payment-page
    data-status-url="<?= e(url('payment_status', ['order' => $paymentOrder['id']])) ?>" data-pending="<?= $pending ? '1' : '0' ?>">
    <?php if ($paid): ?><span class="payment-confirmed-icon" aria-hidden="true"><?= icon("check") ?></span><?php else: ?>
        <p class="eyebrow">STRIPE / TEST CHECKOUT</p><?php endif; ?>
    <h1><?= $paid ? 'Payment confirmed.' : ($pending ? 'Complete your test payment.' : 'Payment closed.') ?></h1>
    <?php if ($paid): ?>
        <p class="payment-confirmed-message">Thank you for shopping with HIFIVE.</p><?php endif; ?>
    <dl class="payment-summary">
        <div>
            <dt>Order reference</dt>
            <dd class="payment-reference"><span
                    data-order-reference><?= e($paymentOrder['reference']) ?></span><?php if ($paid): ?><button
                        class="payment-copy-reference" type="button" data-copy-reference aria-label="Copy order reference"
                        title="Copy order reference" hidden><span data-copy-icon><?= icon("copy") ?></span><span
                            data-copied-icon hidden><?= icon("check") ?></span></button><span class="sr-only" role="status"
                        data-copy-feedback></span><?php endif; ?></dd>
        </div>
        <div>
            <dt><?= $paid ? "Total paid" : "Total · MYR" ?></dt>
            <dd class="payment-total"><?= money($paymentOrder['total']) ?></dd>
        </div>
        <div>
            <dt>Order status</dt>
            <dd><?= e($paymentOrder['status']) ?></dd>
        </div>
        <div>
            <dt>Payment status</dt>
            <dd><?= e($paymentOrder['payment_status']) ?></dd>
        </div>
    </dl><?php if (!$paid): ?>
        <p class="payment-sandbox">Stripe sandbox · No real money is
            collected.<?= $pending ? " Use Stripe test card details." : "" ?></p><?php endif; ?>
    <?php if ($pending): ?>
        <p>Your selected items are reserved until the checkout session closes. You can still add and edit other items in
            your shopping bag.</p>
        <p data-payment-status role="status">Waiting for a verified payment result.</p>
        <div class="payment-actions">
            <form method="post"><?= token() ?><input type="hidden" name="action" value="stripe_resume"><input type="hidden"
                    name="id" value="<?= (int) $paymentOrder['id'] ?>"><button class="btn full checkout-submit"
                    data-payment-slide data-slide-required><span data-slide-label>Open Stripe test checkout
                        ↗</span></button></form>
            <form method="post"
                data-confirm="Close the unpaid test checkout? Stock is released only after Stripe confirms it cannot be paid.">
                <?= token() ?><input type="hidden" name="action" value="stripe_cancel"><input type="hidden" name="id"
                    value="<?= (int) $paymentOrder['id'] ?>"><button class="text-button danger">Cancel unpaid checkout</button>
            </form>
        </div>
    <?php elseif ($paid): ?>
        <div class="payment-actions payment-confirmed-actions"><a class="btn"
                href="<?= e(url('order', ['id' => $paymentOrder['id']])) ?>">View order
                ↗</a><?php if (test_receipt_available($paymentOrder)): ?><a class="text-link" target="_blank" rel="noopener"
                    href="<?= e(url('order', ['id' => $paymentOrder['id'], 'document' => 'receipt'])) ?>">Download test
                    receipt</a><?php endif; ?><a class="text-link" href="<?= e(url('catalog')) ?>">Continue shopping</a></div>
        <p class="payment-sandbox">Test payment · No real money charged.</p>
    <?php else: ?>
        <p>No purchased items were removed from your shopping bag. If you saw a successful payment in Stripe, contact the
            maintainer with this order reference before retrying.</p><a class="btn" href="<?= e(url('cart')) ?>">Return to bag
            ↗</a><?php endif; ?>
    <?php if (!$paid): ?>
        <p class="section-small"><a class="text-link" href="<?= e(url('orders')) ?>">My orders ↗</a></p><?php endif; ?>
</section>