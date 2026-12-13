<?php
declare(strict_types=1);
require_once __DIR__ . '/stripe-api.php';

/** New orders snapshot their method set; legacy retries keep their original card request. */
function stripe_multi_method_ready(): bool
{
    static $ready;
    if ($ready !== null)
        return $ready;
    foreach (all('SELECT TABLE_NAME,COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE()') as $column)
        if ($column['TABLE_NAME'] === 'orders' && $column['COLUMN_NAME'] === 'stripe_payment_methods')
            return $ready = true;
    return $ready = false;
}
function stripe_order_payment_methods(array $order): array
{
    if (($order['stripe_payment_methods'] ?? null) === null)
        return ['card'];
    $methods = json_decode((string) $order['stripe_payment_methods'], true);
    if (!is_array($methods) || !array_is_list($methods) || !$methods || count($methods) !== count(array_unique($methods, SORT_REGULAR)))
        throw new InvalidArgumentException('Invalid stored payment methods.');
    foreach ($methods as $method)
        if (!is_string($method) || !in_array($method, ['card', 'fpx'], true))
            throw new InvalidArgumentException('Invalid stored payment methods.');
    return $methods;
}
function stripe_enabled(): bool
{
    return stripe_settings()['enabled'];
}
function stripe_schema_ready(): bool
{
    static $ready;
    if ($ready !== null)
        return $ready;
    if (!one("SELECT setting_value FROM settings WHERE setting_key='payments_version' AND setting_value='20261201'"))
        return $ready = false;
    $required = ['orders' => array_merge(['status', 'payment_status'], array_keys(require ROOT . '/database/payment-schema.php')), 'payments' => ['paid_at', 'payment_reference'], 'stripe_cart_items' => ['order_id', 'cart_item_id', 'variant_id', 'quantity'], 'stripe_events' => ['event_id', 'event_type', 'order_id', 'processed_at']];
    $actual = [];
    foreach (all('SELECT TABLE_NAME,COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE()') as $r)
        $actual[$r['TABLE_NAME'] . '.' . $r['COLUMN_NAME']] = true;
    foreach ($required as $table => $columns)
        foreach ($columns as $column)
            if (!isset($actual[$table . '.' . $column]))
                return $ready = false;
    return $ready = true;
}
function stripe_owned_order(int $id, int $uid): array
{
    $order = one('SELECT * FROM orders WHERE id=? AND user_id=?', [$id, $uid]);
    if (!$order)
        throw new RuntimeException('Order not found.');
    return $order;
}
function stripe_pending_order(int $uid): ?array
{
    if (!stripe_schema_ready())
        return null;
    return one("SELECT * FROM orders WHERE user_id=? AND payment_provider='stripe' AND status='PendingPayment' ORDER BY id LIMIT 1", [$uid]);
}
// Caller holds the user row lock used by both cart mutations and checkout creation.
function stripe_reserved_cart_items(?array $pending): array
{
    return $pending ? all('SELECT cart_item_id,variant_id FROM stripe_cart_items WHERE order_id=?', [$pending['id']]) : [];
}

function stripe_guard_cart(int $uid, ?int $cartItemId = null, ?int $variantId = null): void
{
    $pending = stripe_pending_order($uid);
    if (!$pending)
        return;
    if ($cartItemId === null && $variantId === null)
        throw new RuntimeException('Finish or cancel your pending test payment before starting another checkout.');
    foreach (stripe_reserved_cart_items($pending) as $row) {
        if (($cartItemId !== null && (int) $row['cart_item_id'] === $cartItemId) || ($variantId !== null && (int) $row['variant_id'] === $variantId)) {
            throw new RuntimeException('This colour and size is in a pending checkout. Finish or cancel its payment before changing it.');
        }
    }
}
function stripe_request(?callable $request, string $method, string $path, array $params = [], string $key = ''): array
{
    return ($request ?? 'stripe_api_request')($method, $path, $params, $key);
}
function stripe_session_matches(array $session, array $order): void
{
    if (
        ($session['object'] ?? '') !== 'checkout.session' || ($session['livemode'] ?? null) !== false || ($session['mode'] ?? '') !== 'payment' ||
        !is_string($session['id'] ?? null) || !preg_match('/^cs_test_[A-Za-z0-9]+$/D', $session['id']) ||
        ($session['metadata']['app'] ?? '') !== 'hifive' || (string) ($session['metadata']['order_id'] ?? '') !== (string) $order['id'] ||
        ($session['metadata']['order_reference'] ?? '') !== $order['reference'] ||
        (string) ($session['client_reference_id'] ?? '') !== (string) $order['id'] || ($session['currency'] ?? '') !== 'myr' ||
        !is_int($session['amount_total'] ?? null) || $session['amount_total'] !== to_cents((string) $order['total']) ||
        (!empty($order['stripe_session_id']) && !hash_equals($order['stripe_session_id'], $session['id']))
    )
        throw new RuntimeException('Payment does not match this test order.');
}
function stripe_lock_order(int $id): array
{
    $known = one('SELECT user_id FROM orders WHERE id=?', [$id]);
    if (!$known)
        throw new RuntimeException('Order not found.');
    db()->beginTransaction();
    try {
        one('SELECT id FROM users WHERE id=? FOR UPDATE', [(int) $known['user_id']]);
        $order = one('SELECT * FROM orders WHERE id=? FOR UPDATE', [$id]);
        if (!$order || ($order['payment_provider'] ?? '') !== 'stripe')
            throw new RuntimeException('Test payment order not found.');
        return $order;
    } catch (Throwable $e) {
        db()->rollBack();
        throw $e;
    }
}
function stripe_release_locked(array $order, string $status): void
{
    if (!in_array($status, ['Cancelled', 'Expired', 'PaymentFailed'], true))
        throw new InvalidArgumentException('Invalid unpaid closing state.');
    if ($order['status'] !== 'PendingPayment')
        return;
    if ((int) $order['stock_reserved'] === 1) {
        foreach (all('SELECT * FROM order_items WHERE order_id=? ORDER BY variant_id', [$order['id']]) as $item) {
            if (!$item['variant_id'])
                throw new RuntimeException('Reserved inventory requires administrator review.');
            query('UPDATE variants SET stock=stock+? WHERE id=?', [(int) $item['quantity'], (int) $item['variant_id']]);
        }
    }
    query('UPDATE orders SET status=?,payment_status=?,stock_reserved=0,reserved_until=NULL WHERE id=?', [$status, $status, $order['id']]);
    query('UPDATE payments SET payment_status=? WHERE order_id=?', [$status, $order['id']]);
    record_status((int) $order['id'], null, 'PendingPayment', $status);
}
function stripe_fail_creation(int $oid): void
{
    $order = stripe_lock_order($oid);
    try {
        // A session attached concurrently means the outcome must be reconciled remotely.
        $payment = one('SELECT payment_status FROM payments WHERE order_id=?', [$oid]);
        if (empty($order['stripe_session_id']) && ($payment['payment_status'] ?? '') === 'Creating')
            stripe_release_locked($order, 'PaymentFailed');
        db()->commit();
    } catch (Throwable $e) {
        db()->rollBack();
        throw $e;
    }
}
function stripe_session_for_order(int $id, ?callable $request = null): array
{
    $order = one('SELECT * FROM orders WHERE id=?', [$id]);
    if (!$order || $order['payment_provider'] !== 'stripe')
        throw new RuntimeException('Test payment order not found.');
    if (!empty($order['stripe_session_id']))
        return stripe_request($request, 'GET', '/checkout/sessions/' . $order['stripe_session_id']);
    $settings = stripe_settings();
    if (!$settings['enabled'])
        throw new RuntimeException('Test payments are disabled.');
    // Persist before sending: a worker can die after Stripe accepts but before ID attachment.
    // A retry becomes Recovering, and no subsequent create error may release its stock.
    if (!$order['reserved_until'] || strtotime($order['reserved_until']) < time() - 22 * 3600)
        throw new RuntimeException('An unresolved test payment needs administrator reconciliation in Stripe. Do not retry a new payment.');
    $locked = stripe_lock_order($id);
    try {
        if ($locked['status'] !== 'PendingPayment')
            throw new RuntimeException('This checkout is closed.');
        if (!empty($locked['stripe_session_id'])) {
            db()->commit();
            return stripe_request($request, 'GET', '/checkout/sessions/' . $locked['stripe_session_id']);
        }
        $payment = one('SELECT payment_status FROM payments WHERE order_id=?', [$id]);
        if (!$payment)
            throw new RuntimeException('Payment record is missing.');
        query('UPDATE payments SET payment_status=? WHERE order_id=?', [($payment['payment_status'] === 'Pending' ? 'Creating' : 'Recovering'), $id]);
        db()->commit();
    } catch (Throwable $e) {
        if (db()->inTransaction())
            db()->rollBack();
        throw $e;
    }
    $params = [
        'mode' => 'payment',
        'allowed_payment_method_types' => stripe_order_payment_methods($order),
        'client_reference_id' => (string) $id,
        'metadata' => ['app' => 'hifive', 'order_id' => (string) $id, 'order_reference' => $order['reference']],
        'success_url' => $settings['public_url'] . '/index.php?page=payment&order=' . $id . '&return=1',
        'cancel_url' => $settings['public_url'] . '/index.php?page=payment&order=' . $id,
        'expires_at' => strtotime($order['reserved_until']),
        'line_items' => [['price_data' => ['currency' => 'myr', 'unit_amount' => to_cents((string) $order['total']), 'product_data' => ['name' => 'HIFIVE test order ' . $order['reference']]], 'quantity' => 1]],
    ];
    try {
        $session = stripe_request($request, 'POST', '/checkout/sessions', $params, 'hifive-checkout-' . $id . '-' . $order['checkout_key']);
    } catch (StripeApiException $e) {
        if (!$e->ambiguous)
            stripe_fail_creation($id);
        throw $e;
    }
    stripe_session_matches($session, $order);
    $locked = stripe_lock_order($id);
    try {
        stripe_session_matches($session, $locked);
        query('UPDATE orders SET stripe_session_id=? WHERE id=?', [$session['id'], $id]);
        db()->commit();
    } catch (Throwable $e) {
        db()->rollBack();
        throw $e;
    }
    return stripe_request($request, 'GET', '/checkout/sessions/' . $session['id']);
}
function stripe_apply_session(array $session, ?string $eventId = null, string $eventType = 'checkout.reconciled', string $unpaidClosing = 'Expired'): array
{
    $id = filter_var($session['metadata']['order_id'] ?? null, FILTER_VALIDATE_INT);
    if (!$id || $id < 1)
        throw new RuntimeException('Invalid payment order.');
    $order = stripe_lock_order($id);
    try {
        stripe_session_matches($session, $order);
        $paid = ($session['payment_status'] ?? '') === 'paid' || (($session['payment_status'] ?? '') === 'no_payment_required' && $session['amount_total'] === 0);
        if ($paid) {
            if ($order['payment_status'] !== 'Paid') {
                if ($order['status'] !== 'PendingPayment' || (int) $order['stock_reserved'] !== 1)
                    throw new RuntimeException('Paid payment conflicts with a closed or unreserved order. Administrator review is required.');
                $now = date('Y-m-d H:i:s');
                $intent = $session['payment_intent'] ?? null;
                if ($intent !== null && (!is_string($intent) || !preg_match('/^pi_[A-Za-z0-9]+$/D', $intent)))
                    throw new RuntimeException('Invalid payment reference.');
                if (!one('SELECT id FROM payments WHERE order_id=?', [$id]))
                    throw new RuntimeException('Payment record is missing.');
                query("UPDATE orders SET status='Confirmed',payment_status='Paid',stripe_session_id=?,stripe_payment_intent=?,stock_reserved=0,reserved_until=NULL,paid_at=? WHERE id=?", [$session['id'], $intent, $now, $id]);
                query("UPDATE payments SET payment_method='Stripe test',payment_status='Paid',payment_reference=?,paid_at=? WHERE order_id=?", [$session['id'], $now, $id]);
                foreach (all('SELECT * FROM stripe_cart_items WHERE order_id=?', [$id]) as $item)
                    query('DELETE FROM cart_items WHERE id=? AND user_id=? AND variant_id=? AND quantity=?', [(int) $item['cart_item_id'], (int) $order['user_id'], (int) $item['variant_id'], (int) $item['quantity']]);
                record_status($id, null, 'PendingPayment', 'Confirmed');
            }
        } elseif (($session['status'] ?? '') === 'expired' && ($session['payment_status'] ?? '') === 'unpaid')
            stripe_release_locked($order, $unpaidClosing);
        // Completed but unpaid sessions remain reserved until an authoritative result arrives.
        if ($eventId !== null)
            query('INSERT IGNORE INTO stripe_events(event_id,event_type,order_id) VALUES(?,?,?)', [$eventId, $eventType, $id]);
        db()->commit();
        return one('SELECT * FROM orders WHERE id=?', [$id]);
    } catch (Throwable $e) {
        if (db()->inTransaction())
            db()->rollBack();
        throw $e;
    }
}
function stripe_reconcile_order(int $id, bool $cancel = false, ?callable $request = null): array
{
    $order = one('SELECT * FROM orders WHERE id=?', [$id]);
    if (!$order || $order['payment_provider'] !== 'stripe')
        throw new RuntimeException('Test payment order not found.');
    if (in_array($order['status'], ['Cancelled', 'Expired', 'PaymentFailed'], true))
        return $order;
    $session = stripe_session_for_order($id, $request);
    stripe_session_matches($session, $order);
    $due = $order['status'] === 'PendingPayment' && $order['reserved_until'] && strtotime($order['reserved_until']) <= time();
    if (($cancel || $due) && ($session['status'] ?? '') === 'open' && ($session['payment_status'] ?? '') === 'unpaid') {
        try {
            $session = stripe_request($request, 'POST', '/checkout/sessions/' . $session['id'] . '/expire', [], 'hifive-expire-' . $session['id']);
        } catch (StripeApiException $e) {
            // Payment can win the race with cancellation. Fetch its authoritative state.
            $session = stripe_request($request, 'GET', '/checkout/sessions/' . $session['id']);
            if (($session['status'] ?? '') === 'open')
                throw $e;
        }
    }
    return stripe_apply_session($session, null, 'checkout.reconciled', $cancel ? 'Cancelled' : 'Expired');
}
function stripe_checkout_url(array $session): string
{
    $url = $session['url'] ?? '';
    $p = is_string($url) ? parse_url($url) : false;
    if (!$p || ($p['scheme'] ?? '') !== 'https' || ($p['host'] ?? '') !== 'checkout.stripe.com' || isset($p['user']) || isset($p['pass']) || isset($p['port']))
        throw new RuntimeException('Invalid test checkout destination.');
    return $url;
}
function stripe_begin_checkout(int $uid, string $key, array $address, string $signature, ?callable $request = null): array
{
    if (!stripe_enabled())
        throw new RuntimeException('Test payments are disabled.');
    if (!stripe_schema_ready())
        throw new RuntimeException('Payment database upgrade required. Ask the administrator to run the payment migration.');
    if (!preg_match('/^[a-f0-9]{64}$/D', $key))
        throw new RuntimeException('Invalid checkout session.');
    db()->beginTransaction();
    try {
        $account = one('SELECT active FROM users WHERE id=? FOR UPDATE', [$uid]);
        if (!$account || !$account['active'])
            throw new RuntimeException('Account is inactive.');
        $order = one('SELECT * FROM orders WHERE checkout_key=? AND user_id=? FOR UPDATE', [$key, $uid]);
        if (!$order) {
            stripe_guard_cart($uid);
            $rows = selected_cart($uid, true);
            if (!$rows)
                throw new RuntimeException('Select at least one item for checkout.');
            foreach ($rows as $r)
                if (!$r['active'] || (int) $r['quantity'] > (int) $r['stock'])
                    throw new RuntimeException('Stock changed. Update your bag.');
            $quote = checkout_quote($rows, (string) ($_SESSION['promo_code'] ?? ''), true);
            if (!hash_equals(quote_signature($rows, $quote), $signature))
                throw new RuntimeException('Prices, selection or discount changed. Review checkout again.');
            if ($quote['total'] > 99999999)
                throw new RuntimeException('The order exceeds the supported test-payment amount.');
            $reference = 'HF-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(6)));
            $until = date('Y-m-d H:i:s', time() + 1860);
            query("INSERT INTO orders(user_id,reference,recipient,phone,address,subtotal,shipping,total,checkout_key,promotion_id,promo_code_used,discount_amount,shipping_address_id,status,payment_status,payment_provider,reserved_until,stock_reserved) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,'PendingPayment','Pending','stripe',?,1)", [$uid, $reference, $address['recipient'], $address['phone'], address_snapshot($address), from_cents($quote['subtotal']), from_cents($quote['shipping']), from_cents($quote['total']), $key, $quote['promotion_id'], $quote['code'] ?: null, from_cents($quote['discount']), $address['id'], $until]);
            $id = (int) db()->lastInsertId();
            if (stripe_multi_method_ready())
                query('UPDATE orders SET stripe_payment_methods=? WHERE id=?', [json_encode(['card', 'fpx']), $id]);
            foreach ($rows as $r) {
                query('INSERT INTO order_items(order_id,variant_id,product_id,name,color,size,image,unit_price,quantity) VALUES(?,?,?,?,?,?,?,?,?)', [$id, $r['variant_id'], $r['product_id'], $r['name'], $r['color'], $r['size'], $r['image'], $r['price'], $r['quantity']]);
                query('UPDATE variants SET stock=stock-? WHERE id=?', [$r['quantity'], $r['variant_id']]);
                query('INSERT INTO stripe_cart_items(order_id,cart_item_id,variant_id,quantity) VALUES(?,?,?,?)', [$id, $r['id'], $r['variant_id'], $r['quantity']]);
            }
            query("INSERT INTO payments(order_id,payment_method,amount,payment_status,payment_reference,paid_at) VALUES(?,'Stripe test',?,'Pending',?,NULL)", [$id, from_cents($quote['total']), 'PENDING-' . $reference]);
            record_status($id, $uid, null, 'PendingPayment');
            $order = one('SELECT * FROM orders WHERE id=?', [$id]);
        }
        db()->commit();
    } catch (Throwable $e) {
        if (db()->inTransaction())
            db()->rollBack();
        throw $e;
    }
    $id = (int) $order['id'];
    if (($order['payment_provider'] ?? '') !== 'stripe' || $order['status'] !== 'PendingPayment')
        return ['order_id' => $id, 'url' => url('order', ['id' => $id])];
    $session = stripe_session_for_order($id, $request);
    $updated = stripe_apply_session($session);
    return ['order_id' => $id, 'url' => $updated['status'] === 'PendingPayment' && ($session['status'] ?? '') === 'open' ? stripe_checkout_url($session) : url('payment', ['order' => $id])];
}

function stripe_handle_event(array $event, ?callable $request = null): string
{
    if (($event['livemode'] ?? null) !== false)
        throw new RuntimeException('Live events are not accepted.');
    if (!in_array($event['type'] ?? '', ['checkout.session.completed', 'checkout.session.expired', 'checkout.session.async_payment_succeeded', 'checkout.session.async_payment_failed'], true))
        return 'ignored';
    $object = $event['data']['object'] ?? [];
    if (($object['metadata']['app'] ?? '') !== 'hifive')
        return 'ignored';
    if (($object['object'] ?? '') !== 'checkout.session' || !preg_match('/^cs_test_[A-Za-z0-9]+$/D', (string) ($object['id'] ?? '')) || !preg_match('/^evt_[A-Za-z0-9]+$/D', (string) ($event['id'] ?? '')))
        throw new RuntimeException('Invalid payment notification.');
    if (one('SELECT event_id FROM stripe_events WHERE event_id=?', [$event['id']]))
        return 'duplicate';
    $session = stripe_request($request, 'GET', '/checkout/sessions/' . $object['id']);
    try {
        stripe_apply_session($session, $event['id'], $event['type']);
        return 'processed';
    } catch (RuntimeException $e) {
        // An expiry notification can arrive after the administrator deletes the closed order.
        $orderId = filter_var($session['metadata']['order_id'] ?? null, FILTER_VALIDATE_INT);
        if (
            $event['type'] === 'checkout.session.expired' && $orderId > 0
            && ($session['id'] ?? null) === $object['id'] && ($session['livemode'] ?? null) === false
            && ($session['status'] ?? '') === 'expired' && ($session['payment_status'] ?? '') === 'unpaid'
            && !one('SELECT id FROM orders WHERE id=?', [$orderId])
        )
            return 'ignored';
        throw $e;
    }
}
