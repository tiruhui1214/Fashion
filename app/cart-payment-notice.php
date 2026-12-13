<aside class="notice info cart-payment-notice" aria-label="Pending payment"><strong>Payment pending</strong>
    <p>Items in this checkout are reserved. You can keep editing the rest of your bag.</p><a class="text-link"
        href="<?= e(url('payment', ['order' => $pendingPayment['id']])) ?>">Manage payment ↗</a>
</aside>