<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/recommendation-demo.php';
require dirname(__DIR__) . '/app/feature-rules.php';
require dirname(__DIR__) . '/app/recommendations.php';
$pdo = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
$pdo->exec("CREATE TABLE users(id INTEGER PRIMARY KEY,role TEXT);INSERT INTO users VALUES(1,'admin');CREATE TABLE categories(id INTEGER PRIMARY KEY AUTOINCREMENT,department TEXT,name TEXT,image TEXT,UNIQUE(department,name));CREATE TABLE products(id INTEGER PRIMARY KEY AUTOINCREMENT,category_id INTEGER,name TEXT,price NUMERIC,description TEXT,material TEXT,style TEXT,occasion TEXT,created_by_admin_id INTEGER,featured INTEGER,active INTEGER);CREATE TABLE variants(id INTEGER PRIMARY KEY AUTOINCREMENT,product_id INTEGER,color TEXT,hex TEXT,size TEXT,sku TEXT UNIQUE,stock INTEGER,image TEXT,minimum_stock_level INTEGER,active INTEGER);CREATE TABLE product_images(id INTEGER PRIMARY KEY AUTOINCREMENT,product_id INTEGER,color TEXT,image TEXT);");
function all(string $sql, array $params = []): array
{
    global $pdo;
    $s = $pdo->prepare($sql);
    $s->execute($params);
    return $s->fetchAll();
}
$checks = 0;
function check_demo(bool $v, string $label): void
{
    global $checks;
    $checks++;
    if (!$v)
        throw new RuntimeException($label);
}
$r = seed_recommendation_demo($pdo);
check_demo($r['created'] === 9, 'nine demo products');
check_demo((int) $pdo->query('SELECT COUNT(*) FROM variants')->fetchColumn() === 54, '54 variants');
$pdo->exec('UPDATE variants SET stock=7 WHERE id=1');
$r = seed_recommendation_demo($pdo);
check_demo($r['created'] === 0 && $r['skipped'] === 9, 'repeat does not duplicate');
check_demo((int) $pdo->query('SELECT stock FROM variants WHERE id=1')->fetchColumn() === 7, 'repeat preserves stock');
foreach (['Women', 'Men', 'Kids'] as $department) {
    $shirt = all("SELECT p.id product_id,c.department,c.name category FROM products p JOIN categories c ON c.id=p.category_id WHERE c.department=? AND c.name='Shirts'", [$department])[0];
    $r = recommendations([], '', [], [$shirt]);
    check_demo(count($r['items']) >= 2, 'complement candidates');
    foreach ($r['items'] as $item)
        check_demo($item['department'] === $department && in_array($item['category'], ['Trousers', 'Jackets'], true), 'same department complementary roles');
}
echo "$checks demo catalogue checks passed.\n";
