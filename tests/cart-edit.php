<?php
declare(strict_types=1);
$pdo = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
$pdo->exec('CREATE TABLE users(id INTEGER PRIMARY KEY,active INTEGER);CREATE TABLE categories(id INTEGER PRIMARY KEY,department TEXT);INSERT INTO categories VALUES(1,"Men");CREATE TABLE products(id INTEGER PRIMARY KEY,active INTEGER,category_id INTEGER DEFAULT 1);CREATE TABLE variants(id INTEGER PRIMARY KEY,product_id INTEGER,stock INTEGER,active INTEGER,color TEXT,size TEXT);CREATE TABLE cart_items(id INTEGER PRIMARY KEY,user_id INTEGER,variant_id INTEGER,quantity INTEGER,is_selected INTEGER,UNIQUE(user_id,variant_id));');
function db(): PDO
{
    global $pdo;
    return $pdo;
}
function query(string $sql, array $p = []): PDOStatement
{
    $s = db()->prepare(str_replace(' FOR UPDATE', '', $sql));
    $s->execute($p);
    return $s;
}
function one(string $sql, array $p = []): ?array
{
    return query($sql, $p)->fetch() ?: null;
}
function all(string $sql, array $p = []): array
{
    return query($sql, $p)->fetchAll();
}
function stripe_guard_cart(int $uid): void
{
    if ($GLOBALS['frozen'] ?? false)
        throw new RuntimeException('Pending payment.');
}
$checks = 0;
function check($v, string $label): void
{
    global $checks;
    $checks++;
    if (!$v)
        throw new RuntimeException($label);
}
function fail(callable $f, string $label): void
{
    try {
        $f();
    } catch (Throwable $e) {
        check(!db()->inTransaction(), 'failure transaction closed');
        check(true, $label);
        return;
    }
    throw new RuntimeException('Expected failure ' . $label);
}
function reset_cart(): void
{
    db()->exec('DELETE FROM cart_items;DELETE FROM variants;DELETE FROM products;DELETE FROM users;INSERT INTO users VALUES(1,1),(2,1);INSERT INTO products(id,active) VALUES(1,1),(2,1);INSERT INTO variants VALUES(10,1,8,1,"Sage","S"),(11,1,8,1,"Sand","M"),(12,2,8,1,"Ink","M"),(13,1,0,1,"Sage","L");INSERT INTO cart_items VALUES(7,1,10,2,1),(8,1,11,1,0),(9,2,10,1,1);');
    $GLOBALS['frozen'] = false;
}
require dirname(__DIR__) . '/app/cart-service.php';
reset_cart();
$pdo->exec('UPDATE variants SET size="5-6Y" WHERE id=11');
fail(fn() => cart_change_variant(1, 7, 11, 2, 10, 2), 'kids size rejected for adult product');
$pdo->exec('UPDATE variants SET size="M" WHERE id=11');
$r = cart_change_variant(1, 7, 11, 2, 10, 2);
check($r['merged'] && $r['quantity'] === 3, 'same variant merges quantities');
check(!one('SELECT id FROM cart_items WHERE id=7'), 'source row removed after merge');
check(one('SELECT quantity,is_selected FROM cart_items WHERE id=8') === ['quantity' => 3, 'is_selected' => 1], 'selection preserved on merged row');
check(one('SELECT stock FROM variants WHERE id=11')['stock'] === 8, 'cart never deducts stock');
fail(fn() => cart_change_variant(1, 7, 11, 2, 10, 2), 'merged request not applied twice');
check(one('SELECT quantity FROM cart_items WHERE id=8')['quantity'] === 3, 'retry no duplicate increment');
reset_cart();
query('DELETE FROM cart_items WHERE id=8');
$r = cart_change_variant(1, 7, 11, 2, 10, 2);
check(!$r['merged'] && one('SELECT variant_id FROM cart_items WHERE id=7')['variant_id'] === 11, 'replacement keeps row identity');
cart_change_variant(1, 7, 11, 2, 10, 2);
check(one('SELECT quantity FROM cart_items WHERE id=7')['quantity'] === 2, 'identical replacement retry safe');
reset_cart();
fail(fn() => cart_change_variant(1, 9, 11, 2, 10, 1), 'other customer row rejected');
fail(fn() => cart_change_variant(1, 7, 12, 2, 10, 2), 'cross product replacement rejected');
fail(fn() => cart_change_variant(1, 7, 13, 2, 10, 2), 'sold out target rejected');
fail(fn() => cart_change_variant(1, 7, 11, 8, 10, 2), 'merged quantity rechecks stock');
check(one('SELECT quantity FROM cart_items WHERE id=7')['quantity'] === 2, 'failure preserves original');
fail(fn() => cart_change_variant(1, 7, 11, 0, 10, 2), 'positive quantities only');
fail(fn() => cart_change_variant(1, 7, 11, 100, 10, 2), 'quantity limit');
reset_cart();
query('UPDATE cart_items SET quantity=3 WHERE id=7');
fail(fn() => cart_change_variant(1, 7, 11, 2, 10, 2), 'stale source rejected');
reset_cart();
$GLOBALS['frozen'] = true;
fail(fn() => cart_change_variant(1, 7, 11, 2, 10, 2), 'pending checkout freezes variant edits');
reset_cart();
query('UPDATE products SET active=0 WHERE id=1');
fail(fn() => cart_change_variant(1, 7, 11, 2, 10, 2), 'hidden product rejected');
reset_cart();
check(cart_variant_from_choices(1, 7, 'Sand', 'M') === 11, 'separate colour and size resolve owned variant');
fail(fn() => cart_variant_from_choices(1, 7, 'Sand', 'S'), 'invalid colour-size combination rejected');
fail(fn() => cart_variant_from_choices(1, 7, 'Sage', 'L'), 'sold out size rejected');
fail(fn() => cart_variant_from_choices(1, 9, 'Sand', 'M'), 'foreign cart choices rejected');
echo "$checks cart edit checks passed.\n";
