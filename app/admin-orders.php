<?php
$search = scalar_value($_GET, 'search');
$status = scalar_value($_GET, 'status');
$where = [];
$params = [];
if ($search !== '') {
    $where[] = '(o.reference LIKE ? OR u.email LIKE ? OR u.name LIKE ?)';
    $params = array_fill(0, 3, '%' . $search . '%');
}
$statusNames = [
    'PendingPayment' => 'pending-payment', 'Confirmed' => 'confirmed',
    'Processing' => 'processing', 'Shipped' => 'shipped', 'Completed' => 'completed',
    'Cancelled' => 'cancelled', 'Expired' => 'expired', 'PaymentFailed' => 'payment-failed',
];
if (isset($statusNames[$status])) {
    $where[] = 'o.status=?';
    $params[] = $status;
}
$orderListParams = ['section' => 'orders', 'list_page' => max(1, (int) scalar_value($_GET, 'list_page', '1')), 'search' => $search, 'status' => $status];
if (!empty($adminCsv)) {
    $orderWhere = $where ? ' WHERE ' . implode(' AND ', $where) : '';
    $scope = $statusNames[$status] ?? ($search !== '' ? 'filtered' : 'all');
    if (isset($statusNames[$status]) && $search !== '')
        $scope .= '-filtered';
    admin_csv(
        'orders-' . $scope . '-' . date('Y-m-d'),
        ['Order ID', 'Order reference', 'Placed', 'Total (MYR)', 'Payment status', 'Order status'],
        query('SELECT o.id,o.reference,o.created_at,o.total,o.payment_status,o.status FROM orders o JOIN users u ON u.id=o.user_id' . $orderWhere . ' ORDER BY o.id DESC', $params),
        [0 => "orders"]
    );
    return;
}
$viewOrder = scalar_value($_GET, 'view');
$detail = $viewOrder !== '' ? one('SELECT o.*,u.email,a.name updated_by FROM orders o JOIN users u ON u.id=o.user_id LEFT JOIN users a ON a.id=o.last_status_updated_by_admin_id WHERE o.id=?', [(int) $viewOrder]) : null;
?>
<?php if ($detail): ?>
    <section class="admin-order-page" data-order-details="<?= e((string) $detail['id']) ?>"
        aria-labelledby="admin-order-details-title">
        <header class="admin-order-heading">
            <div>
                <h2 id="admin-order-details-title" tabindex="-1">Order <?= e($detail['reference']) ?></h2>
                <span
                    class="badge admin-order-status"><?= e($detail['status'] === 'PendingPayment' ? 'Pending payment' : $detail['status']) ?></span>
            </div>
            <a class="text-link admin-back-link" href="<?= e(url('admin', $orderListParams)) ?>" data-order-details-back
                aria-label="Back to orders">← Back</a>
        </header>
        <div class="admin-order-body">
            <section class="admin-card admin-order-section" aria-labelledby="admin-order-items-title">
                <h3 id="admin-order-items-title">Items ordered</h3>
                <ul class="admin-order-items">
                    <?php foreach (all('SELECT * FROM order_items WHERE order_id=?', [$detail['id']]) as $item): ?>
                        <li>
                            <div><strong><?= e($item['name']) ?></strong><small><?= e($item['color'] . ' · ' . $item['size']) ?> · Qty
                                    <?= (int) $item['quantity'] ?></small></div>
                            <span><?= money((float) $item['unit_price'] * $item['quantity']) ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
                <p class="admin-order-total"><strong>Total</strong><strong><?= money($detail['total']) ?></strong></p>
                <details class="admin-order-disclosure">
                    <summary>Price breakdown</summary>
                    <dl class="admin-order-totals">
                        <div>
                            <dt>Subtotal</dt>
                            <dd><?= money($detail['subtotal']) ?></dd>
                        </div>
                        <div>
                            <dt>Discount<?= !empty($detail['promo_code_used']) ? ' · ' . e($detail['promo_code_used']) : '' ?></dt>
                            <dd><?= money($detail['discount_amount']) ?></dd>
                        </div>
                        <div>
                            <dt>Delivery</dt>
                            <dd><?= money($detail['shipping']) ?></dd>
                        </div>
                    </dl>
                </details>
            </section>
            <section class="admin-card admin-order-section" aria-labelledby="admin-order-delivery-title">
                <h3 id="admin-order-delivery-title">Delivery details</h3>
                <p><strong><?= e($detail['recipient']) ?></strong><br><?= e($detail['address']) ?></p>
                <p><?= e($detail['phone']) ?><br><?= e($detail['email']) ?></p>
            </section>
            <?php
            $payment = one('SELECT * FROM payments WHERE order_id=?', [$detail['id']]);
            $isStripe = ($detail['payment_provider'] ?? '') === 'stripe';
            $paymentPending = $isStripe && $detail['status'] === 'PendingPayment';
            $paymentMessage = $isStripe ? match ($detail['status']) {
                'PendingPayment' => ($payment['payment_status'] ?? '') === 'Creating'
                    ? 'HIFIVE has yet to verify the Stripe checkout session. Refresh to check its current status.'
                    : 'Stripe has yet to confirm payment.',
                'Cancelled', 'Expired' => 'The unpaid checkout is closed.',
                'PaymentFailed' => 'The test payment did not complete.',
                default => ($detail['payment_status'] ?? '') === 'Paid' ? 'Test payment confirmed.' : '',
            } : '';
            ?>
            <section class="admin-card admin-order-section admin-order-payment" aria-labelledby="admin-order-payment-title">
                <h3 id="admin-order-payment-title">Payment record</h3>
                <?php if ($payment): ?>
                    <p><strong><span class="badge"><?= e($paymentPending ? 'Pending payment' : $payment['payment_status']) ?></span> ·
                            <?= money($payment['amount']) ?></strong></p>
                    <p><?= e($payment['payment_method']) ?></p>
                    <details class="admin-order-disclosure">
                        <summary>Payment details</summary>
                        <dl class="admin-order-payment-facts">
                            <?php if ($paymentPending): ?>
                                <div>
                                    <dt>Payment status</dt>
                                    <dd><?= e($payment['payment_status']) ?></dd>
                                </div><?php endif; ?>
                            <div>
                                <dt>Paid at</dt>
                                <dd><?= e($payment['paid_at'] ?? 'Not paid') ?></dd>
                            </div>
                            <div class="admin-order-payment-reference">
                                <dt>Payment reference</dt>
                                <dd><?= e($payment['payment_reference']) ?></dd>
                            </div>
                        </dl>
                    </details>
                <?php elseif ($paymentPending): ?>
                    <p><strong>Payment pending</strong></p>
                <?php endif; ?>
                <?php if ($isStripe): ?>
                    <p><small>Stripe sandbox · No real money collected.</small></p><?php endif; ?>
                <?php if ($paymentMessage !== ''): ?>
                    <p><?= e($paymentMessage) ?></p><?php endif; ?>
                <?php if ($paymentPending): ?>
                    <div class="order-payment-actions">
                        <form method="post">
                            <?php admin_hidden('stripe_refresh', 'orders', (int) $detail['id']); ?>
                            <button type="submit" class="btn btn-outline">Refresh payment status</button>
                        </form>
                        <form method="post"
                            data-confirm="Reserved stock is released once Stripe confirms the checkout can no longer be paid."
                            data-confirm-title="Cancel this unpaid order?" data-confirm-label="Cancel unpaid order"
                            data-confirm-cancel-label="Keep order">
                            <?php admin_hidden('stripe_cancel', 'orders', (int) $detail['id']); ?>
                            <button type="submit" class="btn btn-danger">Cancel unpaid order</button>
                        </form>
                    </div>
                <?php endif; ?>
            </section>
            <section class="admin-card admin-order-section" aria-labelledby="admin-order-history-title">
                <h3 id="admin-order-history-title">Status history</h3>
                <ol class="admin-order-history">
                    <?php foreach (all('SELECT h.*,u.name actor FROM order_status_history h LEFT JOIN users u ON u.id=h.actor_user_id WHERE h.order_id=? ORDER BY h.id', [$detail['id']]) as $h): ?>
                        <li>
                            <strong><?= e(($h['from_status'] ?? 'New') . ' → ' . $h['to_status']) ?></strong>
                            <span><?= e($h['actor'] ?? 'System') ?> · <?= e($h['changed_at']) ?></span>
                        </li>
                    <?php endforeach; ?>
                </ol>
                <p><small>Last administrator: <?= e($detail['updated_by'] ?? 'Not updated by an administrator') ?></small></p>
            </section>
        </div>
    </section>
    <?php
    return;
endif;
if ($viewOrder !== ''): ?>
    <p class="notice error">Order not found.</p>
<?php endif;
$orderWhere = $where ? ' WHERE ' . implode(' AND ', $where) : '';
$orderPaging = admin_page_window((int) (one('SELECT COUNT(*) n FROM orders o JOIN users u ON u.id=o.user_id' . $orderWhere, $params)['n'] ?? 0), $_GET['list_page'] ?? 1);
$orderListParams['list_page'] = $orderPaging['page'];
$orders = all('SELECT o.*,u.email,p.payment_status AS recorded_payment_status,p.paid_at AS recorded_paid_at FROM orders o JOIN users u ON u.id=o.user_id LEFT JOIN payments p ON p.order_id=o.id' . $orderWhere . ' ORDER BY o.id DESC LIMIT ' . $orderPaging['size'] . ' OFFSET ' . $orderPaging['offset'], $params);
?>
<form method="get" class="inline-form"><input type="hidden" name="page" value="admin"><input type="hidden"
        name="section" value="orders"><label>Reference, customer name or email<input name="search"
            value="<?= e($search) ?>" maxlength="100"></label><label>Status<select name="status">
            <option value="">All</option>
            <?php foreach (['PendingPayment', 'Confirmed', 'Processing', 'Shipped', 'Completed', 'Cancelled', 'Expired', 'PaymentFailed'] as $s): ?>
                <option <?= $s === $status ? 'selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?>
        </select></label><button class="btn btn-outline">Search</button><a
        href="<?= e(url('admin', ['section' => 'orders'])) ?>">Clear</a></form>
<section class="admin-card">
    <div class="admin-register-heading">
        <h2>Order register</h2><a class="btn admin-export-action" download
            href="<?= e(url('admin', ['section' => 'orders', 'search' => $search, 'status' => $status, 'export' => 'csv'])) ?>"><?= icon('download') ?>Export
            CSV</a>
    </div>
    <div class="table-wrap">
        <table class="admin-order-table">
            <thead>
                <tr>
                    <th>Order</th>
                    <th>Customer</th>
                    <th>Total</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($orders as $o): ?>
                    <tr <?= ((int) $o['id'] === (int) ($detail['id'] ?? 0)) ? 'class="admin-current-row"' : '' ?>>
                        <td><a class="text-link" href="<?= e(url('admin', $orderListParams + ['view' => $o['id']])) ?>"
                                data-order-details-view="<?= e((string) $o['id']) ?>"
                                aria-label="View details for order <?= e($o['reference']) ?>"><?= e($o['reference']) ?></a><small><?= e($o['created_at']) ?></small>
                        </td>
                        <td><?= e($o['email']) ?></td>
                        <td><?= money($o['total']) ?></td>
                        <td><?= e($o['status']) ?></td>
                        <td>
                            <div class="admin-row-actions">
                                <?php $next = ['Confirmed' => 'Processing', 'Processing' => 'Shipped', 'Shipped' => 'Completed'];
                                if (isset($next[$o['status']])): ?>
                                    <form method="post" <?php if (in_array($next[$o['status']], ['Shipped', 'Completed'], true)): ?>data-confirm="<?= e($next[$o['status']] === 'Shipped' ? 'Confirm this order has been dispatched before marking it as shipped.' : 'Confirm fulfilment is complete before marking this order as completed.') ?>"
                                            data-confirm-title="<?= e('Mark as ' . strtolower($next[$o['status']]) . '?') ?>"
                                            data-confirm-label="<?= e('Mark ' . $next[$o['status']]) ?>" <?php endif; ?>>
                                        <?php admin_hidden('admin_order_status', 'orders', (int) $o['id']); ?><input type="hidden"
                                            name="status" value="<?= e($next[$o['status']]) ?>"><button class="text-button">Mark
                                            <?= e($next[$o['status']]) ?></button></form><?php endif; ?>
                                <?php if (($o['payment_provider'] ?? 'simulated') !== 'stripe' && in_array($o['status'], ['Confirmed', 'Processing'], true)): ?>
                                    <form method="post" data-confirm="Cancel this order and restore stock once?">
                                        <?php admin_hidden('cancel_order', 'orders', (int) $o['id']); ?><button
                                            class="text-button danger">Cancel order</button></form><?php endif; ?>
                                <?php if (admin_order_can_delete($o))
                                    delete_form('admin_order_delete', 'orders', (int) $o['id'], 'Delete cancelled order'); ?>
                            </div>
                        </td>
                    </tr><?php endforeach; ?>
                <?php if (!$orders): ?>
                    <tr>
                        <td colspan="5">No matching orders.</td>
                    </tr><?php endif; ?>
            </tbody>
        </table>
    </div><?php admin_page_links($orderPaging); ?>
</section>