<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli')
    exit;
if (!putenv('HIFIVE_LOCAL_ID_PREVIEW=1'))
    exit(1);
session_save_path(sys_get_temp_dir());
require dirname(__DIR__) . '/app/bootstrap.php';
require_once ROOT . '/app/assistant-history.php';
require_once ROOT . '/app/recommendations.php';
function verify_preview(bool $result, string $label): void
{
    if (!$result)
        throw new RuntimeException($label);
    echo "PASS $label\n";
}
$db = db();
verify_preview($db instanceof EntityStore && $db->query('SELECT DATABASE()')->fetchColumn() === 'hifive_id_preview', 'local adapter');
verify_preview(!stripe_enabled() && !google_ready() && !email_enabled() && !ai_settings()['enabled'], 'external services disabled');
verify_preview(feature_schema_ready() && stripe_schema_ready() && google_schema_ready(), 'schema readiness');
$before = $db->query('SELECT * FROM id_sequences ORDER BY entity')->fetchAll();
$tag = bin2hex(random_bytes(5));
$db->beginTransaction();
try {
    query('INSERT INTO users(name,email,password_hash) VALUES(?,?,?)', ['Fixture', "$tag@example.invalid", password_hash($tag, PASSWORD_DEFAULT)]);
    $uid = (int) $db->lastInsertId();
    query('INSERT INTO auth_security(user_id,session_version,email_verified_at) VALUES(?,0,NULL)', [$uid]);
    query('INSERT INTO auth_google_identities(user_id,subject) VALUES(?,?)', [$uid, $tag]);
    $_SESSION['uid'] = $uid;
    $_SESSION['auth_version'] = 0;
    verify_preview(user()['id'] === $uid && one('SELECT user_id FROM auth_google_identities WHERE subject=?', [$tag])['user_id'] === $uid, 'account and identity');
    query('INSERT INTO addresses(user_id,label,recipient,phone,line1,city,postcode) VALUES(?,?,?,?,?,?,?)', [$uid, 'Home', 'Test', '000', 'Fixture', 'Test', '00000']);
    $aid = (int) $db->lastInsertId();
    query('INSERT INTO categories(department,name,image) VALUES(?,?,?)', ['Women', $tag, 'x']);
    $cat = (int) $db->lastInsertId();
    query('INSERT INTO products(category_id,name,price,description,material,created_by_admin_id) VALUES(?,?,?,?,?,?)', [$cat, $tag, '50.00', 'x', 'x', $uid]);
    $pid = (int) $db->lastInsertId();
    query('INSERT INTO variants(product_id,color,hex,size,sku,image,stock) VALUES(?,?,?,?,?,?,?)', [$pid, 'Blue', '#123456', 'S', $tag, 'x', 5]);
    $vid = (int) $db->lastInsertId();
    query('INSERT INTO product_images(product_id,color,image) VALUES (?,?,?),(?,?,?)', [$pid, 'Blue', 'a', $pid, 'Blue', 'b']);
    query('INSERT INTO new_in_model_images(product_id,color,image) VALUES(?,?,?)', [$pid, 'Blue', 'x']);
    query('INSERT INTO wishlist(user_id,product_id) VALUES(?,?)', [$uid, $pid]);
    verify_preview(count(all('SELECT * FROM product_images WHERE product_id=?', [$pid])) === 2 && in_array($vid, array_column(recommendation_catalog(), 'variant_id'), true), 'catalogue, images and recommendations');
    query('INSERT INTO cart_items(user_id,variant_id,quantity,is_selected) VALUES(?,?,?,0) ON DUPLICATE KEY UPDATE quantity=VALUES(quantity)', [$uid, $vid, 2]);
    $cid = (int) $db->lastInsertId();
    query('UPDATE cart_items SET is_selected=1 WHERE user_id=? AND id IN (?,?)', [$uid, $cid, $cid + 1]);
    query('INSERT INTO promotions(promo_code,discount_rate,minimum_purchase_amount,start_date,end_date,active,created_by_admin_id) VALUES(?,?,?,?,?,1,?)', [strtoupper($tag), '10.00', '1.00', '2020-01-01', '2099-12-31', $uid]);
    $quote = checkout_quote(selected_cart($uid, true), $tag, true);
    verify_preview($quote['total'] === 9800 && $quote['discount'] === 1000 && $quote['shipping'] === 800, 'selected cart, promotion and shipping');
    query('INSERT INTO orders(user_id,reference,recipient,phone,address,subtotal,shipping,total,checkout_key,promotion_id,discount_amount,shipping_address_id) VALUES(?,?,?,?,?,?,?,?,?,?,?,?)', [$uid, $tag, 'Test', '000', 'x', 100, 8, 98, hash('sha256', $tag), $quote['promotion_id'], 10, $aid]);
    $oid = (int) $db->lastInsertId();
    query('INSERT INTO order_items(order_id,variant_id,product_id,name,color,size,image,unit_price,quantity) VALUES(?,?,?,?,?,?,?,?,?)', [$oid, $vid, $pid, $tag, 'Blue', 'S', 'x', 50, 2]);
    query('INSERT INTO payments(order_id,amount,payment_reference,paid_at) VALUES(?,?,?,?)', [$oid, 98, $tag, date('Y-m-d H:i:s')]);
    query('INSERT INTO stripe_cart_items(order_id,cart_item_id,variant_id,quantity) VALUES(?,?,?,?)', [$oid, $cid, $vid, 2]);
    record_status($oid, $uid, null, 'Confirmed');
    verify_preview(cart_rows($uid, true)[0]['variant_id'] === $vid, 'locked cart join');
    verify_preview(one('SELECT o.*,p.payment_status AS recorded_payment_status,p.paid_at AS recorded_paid_at FROM orders o LEFT JOIN payments p ON p.order_id=o.id WHERE o.id=? FOR UPDATE', [$oid])['user_id'] === $uid, 'locked order join');
    $order = stripe_owned_order($oid, $uid);
    stripe_session_matches(['object' => 'checkout.session', 'livemode' => false, 'mode' => 'payment', 'id' => 'cs_test_' . $tag, 'metadata' => ['app' => 'hifive', 'order_id' => (string) $oid, 'order_reference' => $tag], 'client_reference_id' => (string) $oid, 'currency' => 'myr', 'amount_total' => 9800], $order);
    verify_preview($order['shipping_address_id'] === $aid && !one('SELECT * FROM orders WHERE id=? AND user_id=?', [$oid, $uid + 1]), 'order ownership and legacy Stripe reference');
    query('UPDATE variants SET stock=stock-? WHERE id=?', [2, $vid]);
    query('INSERT INTO reviews(user_id,product_id,rating,comment,is_hidden) VALUES(?,?,?,?,?)', [$uid, $pid, 5, 'Test', 0]);
    $rid = (int) $db->lastInsertId();
    query('INSERT INTO review_replies(review_id,reply) VALUES(?,?) ON DUPLICATE KEY UPDATE reply=VALUES(reply)', [$rid, 'Test']);
    query('UPDATE reviews SET customer_deleted=1 WHERE id=? AND user_id=? AND product_id=?', [$rid, $uid, $pid]);
    query('INSERT INTO reviews(user_id,product_id,rating,comment,is_hidden) VALUES(?,?,?,?,?)', [$uid, $pid, 4, 'Test', 0]);
    verify_preview((int) review_summary($pid)['review_count'] === 1, 'replacement review');
    query('INSERT INTO assistant_conversations(id,user_id,title,state_json,is_archived,revision) VALUES(?,?,?,?,0,1)', [bin2hex(random_bytes(16)), $uid, 'Test', '{"messages":[],"preferences":[]}']);
    verify_preview((new AssistantHistoryStore($db))->current($uid)['revision'] === 1, 'chat history');
    query('INSERT INTO banners(placement,title,subtitle,image,button_text,link) VALUES(?,?,?,?,?,?)', ['hero', 'Test', 'Test', 'x', 'Test', 'x']);
    query('INSERT INTO contact_enquiries(reference,name,email,topic,message,order_reference) VALUES(?,?,?,?,?,?)', ['HF-ENQ-' . strtoupper($tag) . '00', 'Test', "$tag@example.invalid", 'Other', 'Test', null]);
    foreach ($before as $seq) {
        $t = $seq['entity'];
        $key = ENTITY_KEYS[$t][0];
        $s = $db->prepare("SELECT COUNT(*) FROM $t WHERE $key=?");
        $s->execute([entity_key($t, $seq['last_number'] + 1)]);
        verify_preview((int) $s->fetchColumn() === 1, "physical key $t");
    }
    query('DELETE FROM cart_items WHERE id=? AND user_id=?', [$cid, $uid]);
    verify_preview(!cart_rows($uid) && one('SELECT stock FROM variants WHERE id=?', [$vid])['stock'] === 3, 'stock and bag');
} finally {
    if ($db->inTransaction())
        $db->rollBack();
}
verify_preview($before === $db->query('SELECT * FROM id_sequences ORDER BY entity')->fetchAll(), 'rollback including sequence counters');

$ids = $db->query('SELECT variant_id FROM variants ORDER BY variant_id LIMIT 2')->fetchAll(PDO::FETCH_COLUMN);
verify_preview(count($ids) === 2, 'two variants for lock isolation');
$other = new PDO('mysql:host=127.0.0.1;port=3306;dbname=hifive_id_preview', 'root', getenv('HIFIVE_LOCAL_DB_PASSWORD') ?: '');
$db->beginTransaction();
$other->beginTransaction();
try {
    one('SELECT id FROM variants WHERE id=? FOR UPDATE', [entity_number('variants', $ids[0])]);
    verify_preview(one('SELECT v.*,(v.active AND p.active) active FROM variants v JOIN products p ON p.id=v.product_id WHERE v.id=? FOR UPDATE', [entity_number('variants', $ids[0])])['id'] === entity_number('variants', $ids[0]), 'locked product join');
    $lock = $other->prepare('SELECT variant_id FROM variants WHERE variant_id=? FOR UPDATE NOWAIT');
    $lock->execute([$ids[1]]);
    verify_preview($lock->fetchColumn() === $ids[1], 'unrelated variant is unlocked');
    $blocked = false;
    try {
        $lock->execute([$ids[0]]);
    } catch (PDOException $e) {
        if (($e->errorInfo[1] ?? 0) !== 1205)
            throw $e;
        $blocked = true;
    }
    verify_preview($blocked, 'same variant is locked');
} finally {
    $other->rollBack();
    $db->rollBack();
}
