<?php
function seed_demo(): void
{
    if (one('SELECT id FROM categories LIMIT 1'))
        return;
    $departments = ['Women', 'Men', 'Kids'];
    foreach ($departments as $d)
        foreach (['Tops', 'Bottoms', ($d === 'Kids' ? 'Sets' : 'Outerwear')] as $name)
            query('INSERT INTO categories(department,name,image) VALUES(?,?,?)', [$d, $name, 'assets/category-' . strtolower($d) . '.svg']);
    query('INSERT INTO categories(department,name,image) VALUES(?,?,?)', ['Women', 'Dresses', 'assets/category-women.svg']);
    $catalog = [['Women', 'Tops', 'The Everyday Linen Shirt', 129.90, 'An easy silhouette in airy linen. Designed for slow mornings and everything after.', '100% linen. Cold gentle wash.', 'sage'], ['Women', 'Bottoms', 'Fluid Wide-Leg Trousers', 159.90, 'A relaxed wide leg with a beautiful drape. An elevated essential that moves with you.', '65% viscose, 35% linen. Gentle wash.', 'sand'], ['Men', 'Tops', 'Essential Cotton Overshirt', 149.90, 'A considered layer with clean lines, generous pockets and an easy fit.', '100% cotton. Machine wash cold.', 'ink'], ['Kids', 'Sets', 'Little Days Cotton Set', 89.90, 'Made for little adventures. Soft, breathable cotton for everyday comfort.', '100% cotton. Machine wash cold.', 'clay'], ['Women', 'Dresses', 'The Weekend Midi Dress', 189.90, 'A simple statement with a gently shaped waist and effortless movement.', 'Linen blend. Gentle wash cold.', 'sand'], ['Men', 'Bottoms', 'Relaxed Tailored Trousers', 169.90, 'A modern straight leg with room to move. From the weekday to the weekend.', 'Cotton twill. Machine wash cold.', 'ink'], ['Kids', 'Tops', 'Everyday Pocket Tee', 49.90, 'A little pocket, a lot of possibilities. A comfortable everyday favourite.', '100% cotton. Machine wash cold.', 'sage'], ['Women', 'Outerwear', 'Soft Structure Jacket', 219.90, 'Lightweight structure. A clean, unlined layer for a considered wardrobe.', 'Cotton linen blend. Dry clean recommended.', 'clay']];
    foreach ($catalog as $i => $p) {
        $cat = one('SELECT id FROM categories WHERE department=? AND name=?', [$p[0], $p[1]]);
        query('INSERT INTO products(category_id,name,price,description,material,featured) VALUES(?,?,?,?,?,?)', [$cat['id'], $p[2], $p[3], $p[4], $p[5], $i < 4 ? 1 : 0]);
        $pid = (int) db()->lastInsertId();
        $colors = [$p[6], $p[6] === 'sand' ? 'ink' : 'sand'];
        $hex = ['sage' => '#89947E', 'sand' => '#D0BFA6', 'ink' => '#343D44', 'clay' => '#B57C66'];
        foreach ($colors as $color)
            foreach ($p[0] === 'Kids' ? ['3-4Y', '5-6Y', '7-8Y'] : ['XS', 'S', 'M', 'L', 'XL'] as $size)
                query('INSERT INTO variants(product_id,color,hex,size,sku,stock,image) VALUES(?,?,?,?,?,?,?)', [$pid, ucfirst($color), $hex[$color], $size, 'FM-' . $pid . '-' . strtoupper($color) . '-' . $size, 12, 'assets/product-' . $color . '.svg']);
        foreach ($colors as $color)
            query('INSERT INTO product_images(product_id,color,image) VALUES(?,?,?)', [$pid, ucfirst($color), 'assets/detail-' . $color . '.svg']);
    }
    require_once __DIR__ . '/new-in-selection.php';
    if (new_in_selection_available())
        query('UPDATE products SET new_in_at=created_at WHERE active=1 ORDER BY created_at DESC,id DESC LIMIT 12');
    $banners = [['hero', 'Less, but better.', 'Considered everyday wear. Made for your own rhythm.', 'assets/hero-sage.svg', '#FFFFFF', 'left', 'Explore the collection', 'index.php?page=catalog&department=Women', 0], ['hero', 'A quieter kind of statement.', 'Soft structure. Natural textures. Everyday possibilities.', 'assets/hero-sand.svg', '#FFFFFF', 'left', 'Discover new arrivals', 'index.php?page=newin', 1], ['campaign', 'Everyday, considered.', 'Good clothes. A little more intention. Discover the pieces you will reach for again and again.', 'assets/hero-sand.svg', '#FFFFFF', 'right', 'Meet your essentials', 'index.php?page=catalog', 0]];
    foreach ($banners as $b)
        query('INSERT INTO banners(placement,title,subtitle,image,text_color,alignment,button_text,link,sort_order) VALUES(?,?,?,?,?,?,?,?,?)', $b);
}
