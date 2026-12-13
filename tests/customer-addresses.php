<?php
// Isolated SQL tests: never load application bootstrap or configured connections.
require dirname(__DIR__) . '/app/feature-rules.php';
$pdo = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
$pdo->exec("PRAGMA foreign_keys=ON; CREATE TABLE users(id INTEGER PRIMARY KEY,role TEXT); INSERT INTO users VALUES(1,'customer'),(2,'customer'),(3,'admin'); CREATE TABLE addresses(id INTEGER PRIMARY KEY AUTOINCREMENT,user_id INTEGER,label TEXT,recipient TEXT,phone TEXT,line1 TEXT,line2 TEXT,city TEXT,state TEXT,postcode TEXT,country TEXT,is_default INTEGER); CREATE TABLE orders(id INTEGER PRIMARY KEY,shipping_address_id INTEGER REFERENCES addresses(id) ON DELETE SET NULL,address TEXT);");
function db()
{
    global $pdo;
    return $pdo;
}
function query($sql, $params = [])
{
    $s = db()->prepare(str_replace(' FOR UPDATE', '', $sql));
    $s->execute($params);
    return $s;
}
function one($sql, $params = [])
{
    return query($sql, $params)->fetch() ?: null;
}
function check($value, $message)
{
    if (!$value)
        throw new RuntimeException($message);
}
function rejects($callback)
{
    try {
        $callback();
    } catch (InvalidArgumentException | RuntimeException $e) {
        return;
    }
    throw new Exception('Expected rejection');
}
require dirname(__DIR__) . '/app/customer-address-service.php';
$v = ['label' => 'Home', 'recipient' => 'Customer', 'phone' => '0123456789', 'line1' => '1 Road', 'line2' => '', 'city' => 'Shah Alam', 'state' => 'Selangor', 'postcode' => '40000', 'country' => 'Malaysia'];
$a = admin_customer_address_save(1, 0, $v);
check(one('SELECT is_default FROM addresses WHERE id=?', [$a])['is_default'] == 1, 'First address is default');
$b = admin_customer_address_save(1, 0, $v);
admin_customer_address_save(1, $b, $v + ['is_default' => '1']);
check(one('SELECT COUNT(*) n FROM addresses WHERE user_id=1 AND is_default=1')['n'] == 1, 'Single default');
admin_customer_address_save(1, $b, $v);
check(one('SELECT is_default FROM addresses WHERE id=?', [$b])['is_default'] == 1, 'Unchecking only default retains default');
$c = admin_customer_address_save(2, 0, $v);
rejects(fn() => admin_customer_address_save(1, $c, $v));
rejects(fn() => admin_customer_address_delete(1, $c));
rejects(fn() => admin_customer_address_save(3, 0, $v));
rejects(fn() => admin_customer_address_save(99, 0, $v));
rejects(fn() => admin_customer_address_save(1, 0, array_replace($v, ['postcode' => 'bad'])));
query('INSERT INTO orders VALUES(1,?,?)', [$b, 'Original shipping snapshot']);
admin_customer_address_save(1, $b, array_replace($v, ['line1' => 'New Road']));
check(one('SELECT address FROM orders')['address'] === 'Original shipping snapshot', 'Edit preserves snapshot');
admin_customer_address_delete(1, $b);
$order = one('SELECT * FROM orders');
check($order['shipping_address_id'] === null && $order['address'] === 'Original shipping snapshot', 'Delete preserves snapshot and nulls FK');
check(one('SELECT is_default FROM addresses WHERE id=?', [$a])['is_default'] == 1, 'Delete promotes fallback');
admin_customer_address_delete(1, $a);
check(!one('SELECT id FROM addresses WHERE user_id=1'), 'Delete final address');
check(one('SELECT id FROM addresses WHERE id=?', [$c]) !== null, 'Other customer unchanged');
echo "Customer address SQL tests passed.\n";
