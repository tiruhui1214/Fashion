<?php
declare(strict_types=1);
require_once __DIR__ . '/feature-rules.php';
// Add-only, explicitly labelled catalogue fixtures. Never changes existing catalogue rows.
function seed_recommendation_demo(PDO $pdo): array
{
    $admin = ($pdo instanceof EntityStore ? $pdo->run("SELECT id FROM users WHERE role='admin' ORDER BY id LIMIT 1") : $pdo->query("SELECT id FROM users WHERE role='admin' ORDER BY id LIMIT 1"))->fetchColumn();
    if (!$admin)
        throw new RuntimeException('Create an administrator before adding demo products.');
    $created = 0;
    $skipped = 0;
    $products = [];
    $run = static function (string $sql, array $params = []) use ($pdo): PDOStatement {
        if ($pdo instanceof EntityStore)
            return $pdo->run($sql, $params);
        $s = $pdo->prepare($sql);
        $s->execute($params);
        return $s; };
    $pdo->beginTransaction();
    try {
        foreach (['Women', 'Men', 'Kids'] as $department) {
            foreach ([['Shirts', 'Cotton Shirt', '69.00'], ['Trousers', 'Relaxed Trousers', '89.00'], ['Jackets', 'Lightweight Jacket', '119.00']] as $role => $entry) {
                [$category, $title, $price] = $entry;
                $code = 'HIFIVE-TESTREC-' . strtoupper(substr($department, 0, 1)) . '-' . ($role + 1);
                $name = '[TEST] ' . $department . ' ' . $title;
                $existing = $run('SELECT DISTINCT p.id,p.name FROM products p JOIN variants v ON v.product_id=p.id WHERE v.sku LIKE ?', [$code . '-%'])->fetchAll(PDO::FETCH_ASSOC);
                if ($existing) {
                    if (count($existing) !== 1 || $existing[0]['name'] !== $name)
                        throw new RuntimeException('Demo SKU conflicts with an existing product. No changes saved.');
                    $products[] = ['id' => (int) $existing[0]['id'], 'name' => $name];
                    $skipped++;
                    continue;
                }
                $categoryId = $run('SELECT id FROM categories WHERE department=? AND name=?', [$department, $category])->fetchColumn();
                if (!$categoryId) {
                    $run('INSERT INTO categories(department,name,image) VALUES(?,?,?)', [$department, $category, 'assets/product-sage.svg']);
                    $categoryId = $pdo->lastInsertId();
                }
                $run('INSERT INTO products(category_id,name,price,description,material,style,occasion,created_by_admin_id,featured,active) VALUES(?,?,?,?,?,?,?,?,?,?)', [$categoryId, $name, $price, 'TEST CATALOGUE ITEM for shopping bag recommendation checks. Placeholder illustration; remove or unpublish after testing.', 'Cotton blend (demo)', 'minimalist, classic, smart casual', 'casual, work, travel, school', $admin, 0, 1]);
                $pid = (int) $pdo->lastInsertId();
                foreach ([['Clay', '#B6785F', 'assets/product-clay.svg'], ['Sage', '#A2AD94', 'assets/product-sage.svg']] as $colourIndex => $colour) {
                    foreach ($department === 'Kids' ? array_slice(department_size_options('Kids'), 0, 3) : ['S', 'M', 'L'] as $size) {
                        $run('INSERT INTO variants(product_id,color,hex,size,sku,stock,image,minimum_stock_level,active) VALUES(?,?,?,?,?,?,?,?,?)', [$pid, $colour[0], $colour[1], $size, $code . '-' . ($colourIndex + 1) . '-' . $size, 12, $colour[2], 3, 1]);
                    }
                    $run('INSERT INTO product_images(product_id,color,image) VALUES(?,?,?)', [$pid, $colour[0], $colour[2]]);
                }
                $products[] = ['id' => $pid, 'name' => $name];
                $created++;
            }
        }
        $pdo->commit();
        return ['created' => $created, 'skipped' => $skipped, 'products' => $products];
    } catch (Throwable $e) {
        if ($pdo->inTransaction())
            $pdo->rollBack();
        throw $e;
    }
}
