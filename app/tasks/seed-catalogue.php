<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require dirname(__DIR__) . '/bootstrap.php';
session_write_close();

$styles = [
    'Tops' => ['Cotton Pocket Tee', 'Linen Button Shirt', 'Ribbed Crew Top', 'Poplin Camp Shirt'],
    'Bottoms' => ['Twill Straight Trousers', 'Cotton Pull-On Shorts', 'Linen Drawstring Trousers', 'Pleated Relaxed Trousers'],
    'Outerwear' => ['Cotton Utility Jacket', 'Linen Collarless Jacket', 'Ribbed Knit Cardigan', 'Poplin Zip Jacket'],
    'Dresses' => ['Cotton Tie-Waist Midi Dress', 'Linen Square-Neck Dress', 'Ribbed Column Dress', 'Poplin Gathered Shirt Dress'],
    'Sets' => ['Cotton Pocket Tee Set', 'Linen Blend Summer Set', 'Ribbed Lounge Set', 'Poplin Weekend Set'],
];
$details = [
    ['A soft everyday piece with room to move.', '100% cotton. Machine wash cold.', 'casual', 'everyday'],
    ['A breathable piece with an easy fit for warm days.', '55% linen, 45% cotton. Gentle cold wash.', 'minimalist', 'weekend'],
    ['A softly textured piece designed for relaxed layering.', '95% cotton, 5% elastane. Wash cold and dry flat.', 'relaxed', 'everyday'],
    ['A crisp piece with clean lines and a comfortable fit.', '100% cotton poplin. Wash cold and hang to dry.', 'classic', 'smart casual'],
];
$colours = ['Sage' => '#89947E', 'Sand' => '#D0BFA6', 'Ink' => '#343D44', 'Clay' => '#B57C66'];
$basePrices = ['Tops' => 69, 'Bottoms' => 99, 'Outerwear' => 139, 'Dresses' => 149, 'Sets' => 89];
$pdo = db();
$apply = in_array('--apply', $argv, true);
$categories = all('SELECT id, department, name FROM categories ORDER BY department, name, id');
try {
    foreach ($categories as $category) {
        $id = (int) $category['id'];
        $department = $category['department'];
        $categoryName = $category['name'];
        $type = array_key_exists($categoryName, $styles) ? $categoryName : ucfirst(strtolower($categoryName));
        $titles = $styles[$type] ?? array_map(
            static fn($fabric) => $fabric . ' ' . $type,
            ['Everyday Cotton', 'Easy Linen Blend', 'Soft Rib', 'Weekend Poplin']
        );
        $added = 0;
        foreach ($titles as $index => $title) {
            $name = $department . ' ' . $title;
            if (one('SELECT id FROM products WHERE category_id=? AND name=?', [$id, $name])) {
                continue;
            }
            $sku = "HF-CAT-$id-" . ($index + 1);
            if (one("SELECT id FROM variants WHERE sku LIKE CONCAT(?, '-%') LIMIT 1", [$sku])) {
                continue;
            }
            if ($apply) {
                $pdo->beginTransaction();
                [$description, $material, $style, $occasion] = $details[$index];
                $price = ($basePrices[$type] ?? 79) + ($index * 10) - ($department === 'Kids' ? 20 : 0);
                query(
                    'INSERT INTO products(category_id,name,price,description,material,style,occasion,featured,active) VALUES(?,?,?,?,?,?,?,0,1)',
                    [$id, $name, sprintf('%d.90', $price), $title . '. ' . $description, $material, $style, $occasion]
                );
                $productId = (int) $pdo->lastInsertId();
                $sizes = $department === 'Kids' ? ['3-4Y', '5-6Y', '7-8Y', '9-10Y'] : ['XS', 'S', 'M', 'L', 'XL'];
                $variants = [];
                $images = [];
                foreach (array_slice(array_keys($colours), $index % 3, 2) as $colour) {
                    $slug = strtolower($colour);
                    foreach ($sizes as $size) {
                        array_push($variants, $productId, $colour, $colours[$colour], $size, "$sku-$slug-$size", "assets/product-$slug.svg");
                    }
                    array_push($images, $productId, $colour, "assets/detail-$slug.svg");
                }
                query('INSERT INTO variants(product_id,color,hex,size,sku,stock,image,minimum_stock_level,active) VALUES '
                    . implode(',', array_fill(0, count($variants) / 6, '(?,?,?,?,?,12,?,3,1)')), $variants);
                query('INSERT INTO product_images(product_id,color,image) VALUES (?,?,?),(?,?,?)', $images);
                $pdo->commit();
            }
            $added++;
        }
        printf("%s / %s: %d %s\n", $department, $categoryName, $added, $apply ? 'added' : 'planned');
    }
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) {
        try {
            $pdo->rollBack();
        } catch (PDOException) {
        }
    }
    $code = $exception instanceof PDOException ? ($exception->errorInfo[1] ?? $exception->getCode()) : 'internal';
    fwrite(STDERR, "Catalogue update failed (error $code).\n");
    exit(1);
}
