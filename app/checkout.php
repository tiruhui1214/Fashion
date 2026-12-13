<?php
$uid = (int) $currentUser['id'];
$pendingPayment = stripe_pending_order($uid);
if ($pendingPayment): ?>
    <section class="container section checkout-page">
        <h1>Your checkout is waiting.</h1>
        <p>Your selected pieces are reserved. Finish or cancel this payment before starting another checkout. You can still
            edit other items in your bag.</p><a class="btn"
            href="<?= e(url('payment', ['order' => $pendingPayment['id']])) ?>">Continue payment ↗</a>
    </section><?php return; endif;
$allRows = cart_rows($uid);
$rows = array_values(array_filter($allRows, fn($r) => (bool) $r['is_selected']));
if (!$rows): ?>
    <section class="container section checkout-page">
        <h1>Your bag, almost ready.</h1>
        <p>Select at least one piece to continue to checkout.</p><a class="btn" href="<?= e(url('cart')) ?>">Return to bag
            ↗</a>
    </section>
    <?php return; endif;
$pieceCount = array_sum(array_map('intval', array_column($rows, 'quantity')));
$quoteError = '';
$paymentSetupError = '';
$stripeMode = false;
try {
    $stripeMode = stripe_enabled();
    if ($stripeMode && !stripe_schema_ready())
        $paymentSetupError = 'Test checkout is being configured. Please try again later.';
} catch (Throwable $e) {
    $paymentSetupError = 'Test checkout is temporarily unavailable. Contact the maintainer.';
}
try {
    $quote = checkout_quote($rows, (string) ($_SESSION['promo_code'] ?? ''));
} catch (RuntimeException $e) {
    $quoteError = $e->getMessage();
    $quote = checkout_quote($rows);
}
if (empty($_SESSION['checkout_key']) || one('SELECT id FROM orders WHERE checkout_key=? AND user_id=?', [$_SESSION['checkout_key'], $uid]))
    $_SESSION['checkout_key'] = bin2hex(random_bytes(32));
$addresses = all('SELECT * FROM addresses WHERE user_id=? ORDER BY is_default DESC,id', [$uid]);
$addressId = isset($_GET['address']) ? max(0, (int) $_GET['address']) : (isset($old['address_id']) ? max(0, (int) $old['address_id']) : (int) ($addresses[0]['id'] ?? 0));
$address = null;
foreach ($addresses as $a)
    if ((int) $a['id'] === $addressId)
        $address = $a;
if ($addressId && !$address)
    $addressId = 0;
?>
<section class="container checkout-page">
    <header class="commerce-heading">
        <h1>The final details<span>.</span></h1>
    </header>
    <ol class="checkout-progress" aria-label="Checkout progress">
        <li aria-current="step"><span>01</span> Details</li>
        <li><span>02</span> Payment</li>
        <li><span>03</span> Confirmation</li>
    </ol>
    <div class="commerce-layout">
        <div class="checkout-details">
            <?php if ($quoteError): ?>
                <p class="notice error"><?= e($quoteError) ?></p><?php endif; ?><?php if ($paymentSetupError): ?>
                <p class="notice error"><?= e($paymentSetupError) ?></p><?php endif; ?>
            <section class="checkout-section">
                <div class="checkout-section-heading">
                    <h2>Contact</h2><a href="<?= e(url('account', ['tab' => 'details'])) ?>">Edit</a>
                </div>
                <p class="checkout-contact"><?= e($currentUser['name']) ?><span><?= e($currentUser['email']) ?></span></p>
            </section>
            <section class="checkout-section">
                <h2>Delivery address</h2>
                <form method="post" class="form-grid checkout-address-form"
                    data-address-initial="<?= $addressId ? 'saved' : 'new' ?>" id="checkout-form"><?= token() ?><input
                        type="hidden" name="action" value="checkout"><input type="hidden" name="checkout_key"
                        value="<?= e($_SESSION['checkout_key']) ?>"><input type="hidden" name="quote_signature"
                        value="<?= e(quote_signature($rows, $quote)) ?>">
                    <fieldset class="checkout-address-list">
                        <legend><?= $addresses ? 'Choose a delivery address' : 'Delivery address' ?></legend>
                        <?php foreach ($addresses as $a): ?><label class="checkout-address-option"><input type="radio"
                                    name="address_id" value="<?= (int) $a['id'] ?>"
                                    <?= $addressId === (int) $a['id'] ? 'checked' : '' ?> required><span><span
                                        class="address-option-heading"><strong><?= e($a['label']) ?></strong><?php if ($a['is_default']): ?><span
                                                class="address-default-badge">Default</span><?php endif; ?></span><span><?= e($a['recipient'] . ' · ' . $a['phone']) ?></span><span><?= e(address_snapshot($a)) ?></span></span></label><?php endforeach; ?>
                        <label class="checkout-address-option new-address-option"><input type="radio" name="address_id"
                                value="0" <?= $addressId === 0 ? 'checked' : '' ?> required><span><strong>Use a new
                                    address</strong><span>Enter delivery details for this order.</span></span></label>
                    </fieldset>
                    <?php if ($addresses): ?><a class="checkout-manage-addresses"
                            href="<?= e(url('account', ['tab' => 'addresses'])) ?>">Manage saved addresses ↗</a><?php endif; ?>
                    <details class="checkout-new-address" data-new-address-details open>
                        <summary>New delivery details</summary>
                        <fieldset class="checkout-address-fields" data-new-address-fields>
                            <legend class="sr-only">New delivery address</legend>
                            <?php $addressFields = ['recipient' => $currentUser['name'], 'phone' => $currentUser['phone'] ?? ''];
                            $addressPrefix = 'checkout-';
                            $addressFieldsRequired = !$addresses;
                            require __DIR__ . '/address-fields.php';
                            unset($addressFieldsRequired); ?>
                        </fieldset>
                    </details>
                </form>
            </section>
            <section class="checkout-section checkout-payment">
                <h2>Payment</h2>
                <p><?= $stripeMode ? (stripe_multi_method_ready() ? 'Choose an available card or FPX option on Stripe’s secure test checkout.' : 'Complete your test card payment on Stripe’s secure checkout.') : 'This checkout uses a local payment demonstration.' ?>
                </p>
                <?php if (!$stripeMode): ?><label>Demo payment result<select name="payment_result" form="checkout-form">
                            <option value="success">Approve demo payment</option>
                            <option value="failure">Decline demo payment</option>
                        </select></label><?php endif; ?>
                <button class="btn full checkout-submit" type="submit" form="checkout-form"
                    <?= $stripeMode ? 'data-payment-slide' : '' ?>
                    <?= ($quoteError || $paymentSetupError) ? 'disabled' : '' ?>><?= $stripeMode ? 'Continue to test payment' : 'Place demo order' ?><span><?= money($quote['total'] / 100) ?>
                        ↗</span></button>
                <p class="checkout-test-note">Test checkout only · No real money is collected.</p>
            </section>
        </div>
        <aside class="commerce-summary" aria-labelledby="checkout-summary-title">
            <div class="summary-heading">
                <h2 id="checkout-summary-title">Your selection</h2><span><?= $pieceCount ?>
                    <?= $pieceCount === 1 ? 'piece' : 'pieces' ?></span>
            </div>
            <div class="summary-items"><?php foreach ($rows as $r): ?>
                    <article class="summary-item"><img src="<?= e(safe_image($r['image'])) ?>" alt="<?= e($r['name']) ?>"
                            width="72" height="96">
                        <div>
                            <h3><?= e($r['name']) ?></h3>
                            <p><?= e($r['color'] . ' / ' . $r['size']) ?></p>
                            <p>Qty <?= $r['quantity'] ?></p>
                        </div><strong><?= money((float) $r['price'] * $r['quantity']) ?></strong>
                    </article><?php endforeach; ?>
            </div>
            <details class="checkout-promotion" <?= $quoteError || isset($_SESSION['promo_code']) ? 'open' : '' ?>>
                <summary>Have a promotion code?</summary>
                <form method="post" class="promotion-form"><?= token() ?><input type="hidden" name="action"
                        value="promotion_apply"><label>Promotion code<input name="promo_code" maxlength="40"
                            value="<?= e($_SESSION['promo_code'] ?? '') ?>" required></label><button
                        class="text-button">Apply</button></form><?php if (isset($_SESSION['promo_code'])): ?>
                    <form method="post"><?= token() ?><input type="hidden" name="action" value="promotion_remove"><button
                            class="text-button">Remove promotion</button></form><?php endif; ?>
            </details>
            <div class="commerce-totals">
                <p class="summary-line"><span>Subtotal</span><span data-bag-amount="subtotal"
                        data-cents="<?= $quote['subtotal'] ?>"><?= money($quote['subtotal'] / 100) ?></span></p>
                <p class="summary-line">
                    <span>Discount<?= $quote['code'] ? ' · ' . e($quote['code']) : '' ?></span><span>−<?= money($quote['discount'] / 100) ?></span>
                </p>
                <p class="summary-line"><span>Delivery</span><span data-bag-amount="shipping"
                        data-cents="<?= $quote['shipping'] ?>"><?= money($quote['shipping'] / 100) ?></span></p>
                <p class="summary-line summary-total"><span>Total <small>MYR</small></span><strong
                        data-bag-amount="total"
                        data-cents="<?= $quote['total'] ?>"><?= money($quote['total'] / 100) ?></strong></p>
            </div>
            <p class="summary-footnote">Free Malaysia delivery from RM 200 before discounts.</p>
        </aside>
    </div>
</section>