<?php
declare(strict_types=1);
$pdo = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
$pdo->exec('CREATE TABLE products(id INTEGER PRIMARY KEY,name TEXT,active INTEGER);CREATE TABLE variants(id INTEGER PRIMARY KEY,product_id INTEGER,color TEXT,size TEXT,stock INTEGER,minimum_stock_level INTEGER,active INTEGER);INSERT INTO products VALUES(1,"Shirt <test>",1),(2,"Hidden",0);INSERT INTO variants VALUES(1,1,"Navy","S",2,2,1),(2,1,"Navy","M",0,2,1),(3,1,"Navy","L",3,2,1),(4,2,"Black","M",0,2,1),(5,1,"Black","S",0,2,0)');
function all($sql, $params = []): array
{
    global $pdo;
    $s = $pdo->prepare($sql);
    $s->execute($params);
    return $s->fetchAll();
}
function one($sql, $params = []): ?array
{
    return all($sql, $params)[0] ?? null;
}
function e($s): string
{
    return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
}
function url($page, $params = []): string
{
    return 'index.php?' . http_build_query(['page' => $page] + $params);
}
require dirname(__DIR__) . '/app/stock-alerts.php';
$checks = 0;
function check($v, $message): void
{
    global $checks;
    $checks++;
    if (!$v)
        throw new RuntimeException($message);
}
$alerts = admin_stock_alerts();
check($alerts['count'] === 2, 'only active at-or-below threshold variants');
check(array_column($alerts['items'], 'id') === [2, 1], 'out-of-stock first');
ob_start();
render_stock_alert_items($alerts);
$html = ob_get_clean();
check(str_contains($html, 'Out of stock') && str_contains($html, '2 left'), 'clear stock states');
check(str_contains($html, 'Shirt &lt;test&gt;') && !str_contains($html, 'Shirt <test>'), 'escape catalogue data');
check(str_contains($html, 'restock=2'), 'direct replenishment destination');
$pdo->exec('UPDATE variants SET stock=10');
check(admin_stock_alerts()['count'] === 0, 'restock clears notifications');
echo "$checks stock alert checks passed.\n";
