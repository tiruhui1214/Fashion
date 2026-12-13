<?php
declare(strict_types=1);
$codeRoot = dirname(__DIR__);
$fixtureRoot = sys_get_temp_dir() . '/hifive-payments-' . bin2hex(random_bytes(6));
mkdir($fixtureRoot);
mkdir($fixtureRoot . '/database');
define('ROOT', $fixtureRoot);
date_default_timezone_set('Asia/Kuala_Lumpur');
$_SESSION = [];
copy($codeRoot . '/database/payment-schema.php', ROOT . '/database/payment-schema.php');
file_put_contents(ROOT . '/payment.local.php', "<?php return ['enabled'=>true,'api_key'=>'sk_test_fixture','webhook_secret'=>'whsec_fixture','public_url'=>'https://example.test'];");
register_shutdown_function(static function () {
    @unlink(ROOT . '/payment.local.php');
    @unlink(ROOT . '/database/payment-schema.php');
    @rmdir(ROOT . '/database');
    @rmdir(ROOT); });
$pdo = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
$pdo->exec(<<<'SQL'
PRAGMA foreign_keys=ON;
CREATE TABLE users(id INTEGER PRIMARY KEY,active INTEGER);
CREATE TABLE settings(setting_key TEXT PRIMARY KEY,setting_value TEXT);
INSERT INTO settings VALUES('payments_version','20261201');
CREATE TABLE variants(id INTEGER PRIMARY KEY,stock INTEGER,active INTEGER,product_id INTEGER DEFAULT 1,color TEXT DEFAULT 'Sage',size TEXT DEFAULT 'S');
CREATE TABLE cart_items(id INTEGER PRIMARY KEY,user_id INTEGER,variant_id INTEGER,quantity INTEGER,is_selected INTEGER);
CREATE TABLE orders(id INTEGER PRIMARY KEY AUTOINCREMENT,user_id INTEGER,reference TEXT UNIQUE,recipient TEXT,phone TEXT,address TEXT,subtotal TEXT,shipping TEXT,total TEXT,checkout_key TEXT UNIQUE,promotion_id INTEGER,promo_code_used TEXT,discount_amount TEXT,shipping_address_id INTEGER,status TEXT,payment_status TEXT,payment_provider TEXT,stripe_session_id TEXT UNIQUE,stripe_payment_intent TEXT,reserved_until TEXT,stock_reserved INTEGER DEFAULT 0,stripe_payment_methods TEXT,paid_at TEXT,created_at TEXT DEFAULT CURRENT_TIMESTAMP);
CREATE TABLE order_items(id INTEGER PRIMARY KEY,order_id INTEGER,variant_id INTEGER,product_id INTEGER,name TEXT,color TEXT,size TEXT,image TEXT,unit_price TEXT,quantity INTEGER);
CREATE TABLE payments(id INTEGER PRIMARY KEY,order_id INTEGER UNIQUE,payment_method TEXT,amount TEXT,payment_status TEXT,payment_reference TEXT UNIQUE,paid_at TEXT);
CREATE TABLE stripe_cart_items(order_id INTEGER,cart_item_id INTEGER,variant_id INTEGER,quantity INTEGER,PRIMARY KEY(order_id,cart_item_id));
CREATE TABLE stripe_events(event_id TEXT PRIMARY KEY,event_type TEXT,order_id INTEGER,processed_at TEXT DEFAULT CURRENT_TIMESTAMP);
CREATE TABLE order_status_history(id INTEGER PRIMARY KEY,order_id INTEGER,actor_user_id INTEGER,from_status TEXT,to_status TEXT);
SQL);
function db(): PDO
{
    global $pdo;
    return $pdo;
}
function query(string $sql, array $p = []): PDOStatement
{
    $sql = str_replace(' FOR UPDATE', '', $sql);
    $sql = str_replace('INSERT IGNORE INTO', 'INSERT OR IGNORE INTO', $sql);
    $s = db()->prepare($sql);
    $s->execute($p);
    return $s;
}
function one(string $sql, array $p = []): ?array
{
    return query($sql, $p)->fetch() ?: null;
}
function all(string $sql, array $p = []): array
{
    if (str_contains($sql, 'information_schema.COLUMNS')) {
        $out = [];
        foreach (['orders', 'payments', 'stripe_cart_items', 'stripe_events'] as $table)
            foreach (db()->query('PRAGMA table_info(' . $table . ')') as $c)
                $out[] = ['TABLE_NAME' => $table, 'COLUMN_NAME' => $c['name']];
        return $out;
    }
    return query($sql, $p)->fetchAll();
}
function url(string $page = 'home', array $p = []): string
{
    return 'index.php?' . http_build_query(['page' => $page] + $p);
}
function cart_rows(int $uid, bool $lock = false): array
{
    $rows = all('SELECT c.*,v.stock,v.active FROM cart_items c JOIN variants v ON v.id=c.variant_id WHERE c.user_id=? ORDER BY v.id', [$uid]);
    foreach ($rows as &$r)
        $r += ['product_id' => 1, 'name' => 'Test shirt', 'color' => 'Sage', 'size' => 'S', 'image' => 'assets/product-sage.svg', 'price' => '50.00', 'department' => 'Women', 'category' => 'Top'];
    unset($r);
    return $rows;
}
function cart_subtotal(array $rows): int
{
    $n = 0;
    foreach ($rows as $r)
        $n += to_cents($r['price']) * (int) $r['quantity'];
    return $n;
}
function money($n): string
{
    return 'RM ' . number_format((float) $n, 2);
}
require $codeRoot . '/app/feature-services.php';
require $codeRoot . '/app/stripe-service.php';
$checks = 0;
function check($value, string $label): void
{
    global $checks;
    $checks++;
    if (!$value)
        throw new RuntimeException($label);
}
function fails(callable $f, string $label): void
{
    try {
        $f();
    } catch (Throwable $e) {
        check(true, $label);
        return;
    }
    throw new RuntimeException('Expected rejection: ' . $label);
}
function reset_fixture(): void
{
    foreach (['stripe_events', 'stripe_cart_items', 'order_status_history', 'payments', 'order_items', 'orders', 'cart_items', 'variants', 'users'] as $t)
        db()->exec('DELETE FROM ' . $t);
    db()->exec('INSERT INTO users VALUES(1,1),(2,1);INSERT INTO variants(id,stock,active) VALUES(10,5,1),(11,4,1);INSERT INTO cart_items VALUES(7,1,10,2,1),(8,1,11,1,0);');
    $_SESSION['quote_secret'] = 'fixture';
}
$sessions = [];
$calls = 0;
$remote = static function (string $method, string $path, array $params = [], string $key = '') use (&$sessions, &$calls): array {
    check(!db()->inTransaction(), 'Remote API never runs inside DB transaction');
    $calls++;
    if ($method === 'POST' && $path === '/checkout/sessions') {
        check(!array_key_exists('payment_method_types', $params) && ($params['allowed_payment_method_types'] ?? null) === ['card', 'fpx'], 'Endive creation uses snapshotted Card and FPX options');
        $id = 'cs_test_fixture' . $params['metadata']['order_id'];
        return $sessions[$id] ??= $params + ['id' => $id, 'object' => 'checkout.session', 'livemode' => false, 'status' => 'open', 'payment_status' => 'unpaid', 'amount_total' => $params['line_items'][0]['price_data']['unit_amount'], 'currency' => 'myr', 'url' => 'https://checkout.stripe.com/c/pay/' . $id, 'payment_intent' => 'pi_fixture'];
    }
    preg_match('~(cs_test_[A-Za-z0-9]+)~', $path, $m);
    $id = $m[1];
    if (str_ends_with($path, '/expire')) {
        if ($sessions[$id]['payment_status'] === 'paid')
            throw new StripeApiException('Cannot expire paid.', false);
        $sessions[$id]['status'] = 'expired';
    }
    return $sessions[$id];
};
$address = ['id' => null, 'recipient' => 'Test User', 'phone' => '0123456789', 'line1' => 'Test Street', 'line2' => '', 'postcode' => '50000', 'city' => 'KL', 'state' => 'Kuala Lumpur', 'country' => 'Malaysia'];
$start = static function (string $key = 'aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa') use ($address, $remote): array {
    $rows = selected_cart(1);
    return stripe_begin_checkout(1, $key, $address, quote_signature($rows, checkout_quote($rows)), $remote);
};
reset_fixture();
check(stripe_schema_ready(), 'schema readiness');
$result = $start();
$oid = $result['order_id'];
$o = one('SELECT * FROM orders WHERE id=?', [$oid]);
$sid = $o['stripe_session_id'];
check($o['status'] === 'PendingPayment' && $o['payment_status'] === 'Pending', 'pending state');
check(one('SELECT stock FROM variants WHERE id=10')['stock'] === 3, 'stock reserved once');
check(count(cart_rows(1)) === 2, 'cart retained while unpaid');
check(one('SELECT paid_at FROM payments WHERE order_id=?', [$oid])['paid_at'] === null, 'unpaid has no paid timestamp');
$again = $start();
check($again['order_id'] === $oid && one('SELECT stock FROM variants WHERE id=10')['stock'] === 3, 'duplicate checkout reuses order');
fails(fn() => stripe_owned_order($oid, 2), 'foreign order access');
fails(fn() => stripe_guard_cart(1), 'second checkout is locked');
fails(fn() => stripe_guard_cart(1, 7), 'reserved cart line is locked');
fails(fn() => stripe_guard_cart(1, null, 10), 'reserved variant cannot be added to the same line');
stripe_guard_cart(1, 8, 11);
$sessions[$sid]['status'] = 'complete';
$sessions[$sid]['payment_status'] = 'paid';
stripe_reconcile_order($oid, false, $remote);
$o = one('SELECT * FROM orders WHERE id=?', [$oid]);
check($o['status'] === 'Confirmed' && $o['payment_status'] === 'Paid' && (int) $o['stock_reserved'] === 0, 'paid confirms order');
check(one('SELECT stock FROM variants WHERE id=10')['stock'] === 3, 'paid does not deduct twice');
check(count(cart_rows(1)) === 1 && (int) cart_rows(1)[0]['id'] === 8, 'only selected purchased cart rows removed');
check(one('SELECT payment_method FROM payments WHERE order_id=?', [$oid])['payment_method'] === 'Stripe test', 'payment trace');
stripe_apply_session($sessions[$sid], 'evt_fixture', 'checkout.session.completed');
stripe_apply_session($sessions[$sid], 'evt_fixture', 'checkout.session.completed');
check(one('SELECT COUNT(*) n FROM stripe_events')['n'] === 1, 'event idempotency');
check(one("SELECT COUNT(*) n FROM order_status_history WHERE to_status='Confirmed'")['n'] === 1, 'status written once');
stripe_guard_cart(1);
$bad = $sessions[$sid];
$bad['amount_total']++;
fails(fn() => stripe_apply_session($bad), 'wrong amount');
$bad = $sessions[$sid];
$bad['livemode'] = true;
fails(fn() => stripe_apply_session($bad), 'live payment blocked');
$bad = $sessions[$sid];
$bad['currency'] = 'usd';
fails(fn() => stripe_apply_session($bad), 'wrong currency');
reset_fixture();
$result = $start();
$oid = $result['order_id'];
stripe_reconcile_order($oid, true, $remote);
$o = one('SELECT * FROM orders WHERE id=?', [$oid]);
check(in_array($o['status'], ['Cancelled', 'Expired'], true) && (int) $o['stock_reserved'] === 0, 'unpaid cancel closes');
check(one('SELECT stock FROM variants WHERE id=10')['stock'] === 5, 'cancel restores inventory');
check(count(cart_rows(1)) === 2, 'cancel preserves bag');
stripe_reconcile_order($oid, true, $remote);
check(one('SELECT stock FROM variants WHERE id=10')['stock'] === 5, 'cancel repeated no duplicate restore');
reset_fixture();
$rows = selected_cart(1);
fails(fn() => stripe_begin_checkout(1, str_repeat('b', 64), $address, 'wrong', $remote), 'tampered quote');
check(one('SELECT COUNT(*) n FROM orders')['n'] === 0 && one('SELECT stock FROM variants WHERE id=10')['stock'] === 5, 'quote rejection rolls back');
reset_fixture();
query('UPDATE variants SET stock=1 WHERE id=10');
$rows = selected_cart(1);
fails(fn() => stripe_begin_checkout(1, str_repeat('c', 64), $address, quote_signature($rows, checkout_quote($rows)), $remote), 'stock changed');
check(one('SELECT COUNT(*) n FROM orders')['n'] === 0, 'stock rejection no pending order');
reset_fixture();
$rows = selected_cart(1);
$ambiguous = static function () {
    throw new StripeApiException('Temporary issue.', true); };
fails(fn() => stripe_begin_checkout(1, str_repeat('d', 64), $address, quote_signature($rows, checkout_quote($rows)), $ambiguous), 'ambiguous remote failure');
check(one('SELECT stock FROM variants WHERE id=10')['stock'] === 3 && one('SELECT status FROM orders')['status'] === 'PendingPayment', 'unknown outcome retains reservation');
reset_fixture();
$rows = selected_cart(1);
$rejected = static function () {
    throw new StripeApiException('Invalid request.', false); };
fails(fn() => stripe_begin_checkout(1, str_repeat('e', 64), $address, quote_signature($rows, checkout_quote($rows)), $rejected), 'definitive creation failure');
check(one('SELECT stock FROM variants WHERE id=10')['stock'] === 5 && one('SELECT status FROM orders')['status'] === 'PaymentFailed', 'definitive rejection releases once');
// Authoritative webhook processing and cancellation/payment races.
reset_fixture();
$result = $start();
$oid = $result['order_id'];
$o = one('SELECT * FROM orders WHERE id=?', [$oid]);
$sid = $o['stripe_session_id'];
check(strtotime($o['reserved_until']) >= time() + 1800, 'session expiry allows Stripe minimum 30-minute window');
$event = ['id' => 'evt_webhook', 'type' => 'checkout.session.completed', 'livemode' => false, 'data' => ['object' => $sessions[$sid]]];
$sessions[$sid]['status'] = 'complete';
$sessions[$sid]['payment_status'] = 'paid';
check(stripe_handle_event($event, $remote) === 'processed', 'webhook retrieves authoritative session rather than trusting event payment state');
check(stripe_handle_event($event, $remote) === 'duplicate', 'duplicate webhook short-circuits');
stripe_reconcile_order($oid, true, $remote);
check(one('SELECT stock FROM variants WHERE id=10')['stock'] === 3, 'paid wins cancellation without stock release');
$expired = $event;
$expired['id'] = 'evt_oldexpiry';
$expired['type'] = 'checkout.session.expired';
stripe_handle_event($expired, $remote);
check(one('SELECT payment_status FROM orders WHERE id=?', [$oid])['payment_status'] === 'Paid', 'out-of-order expiry cannot undo verified payment');
$other = $event;
$other['data']['object']['metadata']['app'] = 'another-store';
check(stripe_handle_event($other, $remote) === 'ignored', 'other app webhook ignored');
$bad = $event;
$bad['livemode'] = true;
fails(fn() => stripe_handle_event($bad, $remote), 'live webhook blocked');
reset_fixture();
$result = $start();
$oid = $result['order_id'];
$sid = one('SELECT stripe_session_id FROM orders WHERE id=?', [$oid])['stripe_session_id'];
$cannotExpire = static function ($method, $path, $params = [], $key = '') use ($remote) {
    if (str_ends_with($path, '/expire'))
        throw new StripeApiException('temporary', true);
    return $remote($method, $path, $params, $key); };
fails(fn() => stripe_reconcile_order($oid, true, $cannotExpire), 'failed remote cancellation stays pending');
check(one('SELECT stock FROM variants WHERE id=10')['stock'] === 3 && one('SELECT stock_reserved FROM orders')['stock_reserved'] === 1, 'uncertain cancellation retains stock');
$sessions[$sid]['status'] = 'expired';
stripe_reconcile_order($oid, false, $remote);
check(one('SELECT stock FROM variants WHERE id=10')['stock'] === 5, 'verified expiry releases stock');
$sessions[$sid]['status'] = 'complete';
$sessions[$sid]['payment_status'] = 'paid';
fails(fn() => stripe_apply_session($sessions[$sid]), 'unexpected paid closed order requires review');
check(one('SELECT stock FROM variants WHERE id=10')['stock'] === 5, 'late conflict never deducts released inventory silently');
reset_fixture();
query('UPDATE users SET active=0 WHERE id=1');
fails($start, 'inactive account blocked');
check(one('SELECT COUNT(*) n FROM orders')['n'] === 0, 'inactive account leaves no order');

reset_fixture();
$rows = selected_cart(1);
$signature = quote_signature($rows, checkout_quote($rows));
$key = str_repeat('f', 64);
fails(fn() => stripe_begin_checkout(1, $key, $address, $signature, $ambiguous), 'first request unknown');
fails(fn() => stripe_begin_checkout(1, $key, $address, $signature, $rejected), 'later request definitively rejected');
check(one('SELECT status FROM orders')['status'] === 'PendingPayment' && one('SELECT stock FROM variants WHERE id=10')['stock'] === 3, 'definitive retry cannot release earlier unknown session reservation');
// An unpaid completion never fulfils a new payment method prematurely.
reset_fixture();
$result = $start();
$oid = $result['order_id'];
$sid = one('SELECT stripe_session_id FROM orders WHERE id=?', [$oid])['stripe_session_id'];
check(one('SELECT stripe_payment_methods FROM orders WHERE id=?', [$oid])['stripe_payment_methods'] === '["card","fpx"]', 'new order snapshots method configuration');
$sessions[$sid]['status'] = 'complete';
$sessions[$sid]['payment_status'] = 'unpaid';
stripe_apply_session($sessions[$sid]);
check(one('SELECT status FROM orders')['status'] === 'PendingPayment' && one('SELECT stock_reserved FROM orders')['stock_reserved'] === 1, 'unpaid completion remains reserved without fulfilment');
check((int) one('SELECT COUNT(*) n FROM cart_items WHERE user_id=1')['n'] === 2, 'unpaid redirect leaves cart untouched');
$sessions[$sid]['payment_status'] = 'paid';
$event = ['id' => 'evt_fpxpaid', 'type' => 'checkout.session.async_payment_succeeded', 'livemode' => false, 'data' => ['object' => $sessions[$sid]]];
stripe_handle_event($event, $remote);
check(one('SELECT status FROM orders')['status'] === 'Confirmed', 'authoritative later success confirms order');
check(stripe_handle_event($event, $remote) === 'duplicate', 'later success idempotent');
// Existing unresolved legacy order recreates the same card-only request.
reset_fixture();
$result = $start();
$oid = $result['order_id'];
query('UPDATE orders SET stripe_payment_methods=NULL,stripe_session_id=NULL WHERE id=?', [$oid]);
$legacy = static function ($method, $path, $params = [], $key = '') use ($remote) {
    if ($method === 'POST' && $path === '/checkout/sessions') {
        check($params['allowed_payment_method_types'] === ['card'], 'legacy retry preserves original request methods');
        $params['allowed_payment_method_types'] = ['card', 'fpx']; }return $remote($method, $path, $params, $key); };
stripe_session_for_order($oid, $legacy);
// Render the actual pending checkout/payment/drawer templates with isolated records.
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
function token(): string
{
    return '<input name="csrf" value="fixture" type="hidden">';
}
function safe_image($value): string
{
    return (string) $value;
}
reset_fixture();
$result = $start();
$currentUser = ['id' => 1];
$_GET = ['order' => $result['order_id']];
$page = 'checkout';
ob_start();
require $codeRoot . '/app/shop-checkout.php';
$html = ob_get_clean();
check(str_contains($html, 'Continue payment') && !str_contains($html, 'checkout-form'), 'pending checkout offers resume rather than second checkout');
ob_start();
require $codeRoot . '/app/payment.php';
$html = ob_get_clean();
check(str_contains($html, 'stripe_resume') && str_contains($html, 'stripe_cancel') && str_contains($html, 'data-payment-page'), 'payment view exposes protected resume/cancel and status polling');
require $codeRoot . '/app/cart-drawer.php';
$payload = cart_drawer_payload(1);
check(str_contains($payload['html'], 'Continue payment') && str_contains($payload['html'], 'cart_update'), 'pending drawer retains resume and other item controls');
check(str_contains($payload['html'], 'bag-item-locked" data-cart-item="7"') && str_contains($payload['html'], 'data-cart-item="8"') && str_contains($payload['html'], 'cart_select'), 'only the reserved row is locked');
echo $checks . " Stripe payment transaction checks passed.\n";
