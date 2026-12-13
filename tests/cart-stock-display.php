<?php
declare(strict_types=1);
$pdo = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
$pdo->exec('CREATE TABLE products(id INTEGER PRIMARY KEY,name TEXT,price TEXT,active INTEGER,category_id INTEGER);CREATE TABLE categories(id INTEGER PRIMARY KEY,name TEXT,department TEXT);CREATE TABLE variants(id INTEGER PRIMARY KEY,product_id INTEGER,stock INTEGER,minimum_stock_level INTEGER,color TEXT,size TEXT,image TEXT,active INTEGER);CREATE TABLE cart_items(id INTEGER PRIMARY KEY,user_id INTEGER,variant_id INTEGER,quantity INTEGER,is_selected INTEGER);INSERT INTO categories VALUES(1,"Shirts","Men");INSERT INTO products VALUES(1,"Cotton Shirt","50.00",1,1);INSERT INTO variants VALUES(10,1,2,2,"Navy","M","image.webp",1),(11,1,5,2,"White","M","image.webp",1);INSERT INTO cart_items VALUES(1,1,11,1,1),(2,1,10,1,0),(3,2,11,1,1)');
function all($sql, $params = []): array
{
    global $pdo;
    $s = $pdo->prepare(str_replace(' FOR UPDATE', '', $sql));
    $s->execute($params);
    return $s->fetchAll();
}
function e($v): string
{
    return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
}
function money($v): string
{
    return 'RM ' . $v;
}
function safe_image($v): string
{
    return $v;
}
function token(): string
{
    return '<input type="hidden" name="csrf" value="test">';
}
function url($p, $v = []): string
{
    return 'index.php?' . http_build_query(['page' => $p] + $v);
}
// Execute the actual isolated query function without application bootstrap or private config.
$source = file_get_contents(dirname(__DIR__) . '/app/bootstrap.php');
preg_match('/^function cart_rows\(.*?^}/ms', $source, $match);
require_once dirname(__DIR__) . '/app/feature-rules.php';
eval ($match[0]);
$checks = 0;
function check($v, $m): void
{
    global $checks;
    $checks++;
    if (!$v)
        throw new RuntimeException($m);
}
$pdo->exec('UPDATE variants SET size="5-6Y" WHERE id=10');
$mismatch = cart_rows(1)[0];
check(!$mismatch['active'] && $mismatch['size'] === 'Size unavailable', 'mismatched size cannot checkout');
$pdo->exec('UPDATE variants SET size="M" WHERE id=10');
$rows = cart_rows(1);
check(array_column($rows, 'id') === [2, 1], 'new additions first and owner scoped');
check($rows[0]['minimum_stock_level'] === 2, 'threshold loaded with stock');
$pdo->exec('UPDATE cart_items SET quantity=2 WHERE id=1');
check(array_column(cart_rows(1), 'id') === [2, 1], 'quantity update keeps initial addition order');
function render_bag(): string
{
    $allRows = cart_rows(1);
    $cartSelectionId = 'test';
    $isDrawer = true;
    $variantOptions = [];
    $cartLocked = false;
    ob_start();
    require dirname(__DIR__) . '/app/cart-items.php';
    return ob_get_clean();
}
$html = render_bag();
check(str_contains($html, 'Only 2 left') && str_contains($html, 'In stock'), 'threshold warning distinct from normal stock');
check(str_contains($html, 'data-auto-quantity') && str_contains($html, 'data-saved-quantity'), 'quantity fallback and rollback snapshot');
$pdo->exec('UPDATE variants SET stock=0 WHERE id=10');
$html = render_bag();
check(str_contains($html, 'Out of stock') && substr_count($html, 'data-cart-item=') === 2, 'sold-out row stays visible');
$pdo->exec('UPDATE variants SET stock=1 WHERE id=11');
$html = render_bag();
check(str_contains($html, 'Only 1 available. Reduce the quantity'), 'insufficient quantity explained');
echo "$checks cart stock display checks passed.\n";
