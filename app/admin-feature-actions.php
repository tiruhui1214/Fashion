<?php
// All operations arrive through the existing admin_required() and CSRF gates.
require __DIR__ . '/admin-address-actions.php';
function require_alternative_published_variant(int $productId, int $variantId): void
{
    if (
        one('SELECT id FROM products WHERE id=? AND active=1', [$productId])
        && !one('SELECT id FROM variants WHERE product_id=? AND active=1 AND id<>? LIMIT 1', [$productId, $variantId])
    ) {
        throw new RuntimeException('Unpublish the product before removing its last active variant.');
    }
}

if ($action === 'admin_customer_save') {
    $name = text_input('name', 100);
    $email = strtolower(text_input('email', 190));
    $phone = validated_phone(scalar_value($_POST, 'phone'), true);
    $enabled = isset($_POST['active']) ? 1 : 0;
    if (!filter_var($email, FILTER_VALIDATE_EMAIL))
        throw new FormValidationException('Enter a valid email address.', ['email' => 'Enter a valid email address.']);
    if ($id && !one("SELECT id FROM users WHERE id=? AND role='customer'", [$id]))
        throw new RuntimeException('Customer not found.');
    if (one('SELECT id FROM users WHERE email=? AND id<>?', [$email, $id]))
        throw new FormValidationException('Email is already registered.', ['email' => 'This email is already registered.']);
    if ($id)
        query("UPDATE users SET name=?,email=?,phone=?,active=? WHERE id=? AND role='customer'", [$name, $email, $phone, $enabled, $id]);
    else {
        $hash = new_password_hash(is_string($_POST['password'] ?? null) ? $_POST['password'] : '', is_string($_POST['confirm_password'] ?? null) ? $_POST['confirm_password'] : '', $email);
        query('INSERT INTO users(name,email,phone,active,password_hash) VALUES(?,?,?,?,?)', [$name, $email, $phone, $enabled, $hash]);
    }
    flash('Customer saved.');
    go('admin', admin_list_return('customers'));
}
if ($action === 'admin_product_save') {
    $category = integer_input('category_id', 1);
    $targetCategory = one('SELECT id,department FROM categories WHERE id=?', [$category]);
    if (!$targetCategory)
        throw new FormValidationException('Choose a category.', ['category_id' => 'Choose an existing category.']);
    $price = scalar_value($_POST, 'price');
    try {
        $cents = to_cents($price);
    } catch (InvalidArgumentException $e) {
        throw new FormValidationException('Enter a valid price with up to two decimal places.', ['price' => 'Enter a valid price with up to two decimal places.']);
    }
    if ($cents < 1 || $cents > 99999999)
        throw new FormValidationException('Price must be RM 0.01–999999.99.', ['price' => 'Enter a price between RM 0.01 and RM 999999.99.']);
    $published = $id && isset($_POST['active']);
    $allowed = department_size_options($targetCategory['department']);
    $marks = implode(',', array_fill(0, count($allowed), '?'));
    if ($id && one("SELECT p.id FROM products p JOIN categories c ON c.id=p.category_id JOIN variants v ON v.product_id=p.id WHERE p.id=? AND c.department<>? AND v.size NOT IN ($marks) LIMIT 1", [$id, $targetCategory['department'], ...$allowed])) {
        throw new FormValidationException('Incompatible variant sizes.', ['category_id' => 'Choose a department compatible with the existing sizes.']);
    }
    if ($published && !one("SELECT id FROM variants WHERE product_id=? AND active=1 AND size IN ($marks) LIMIT 1", [$id, ...$allowed])) {
        throw new FormValidationException('Add an active variant before publishing.', ['active' => 'Add an active colour and size variant first.']);
    }
    $values = [$category, text_input('name', 150), from_cents($cents), text_input('description', 10000), text_input('material', 255), isset($_POST['featured']) ? 1 : 0, (int) $published];
    $style = scalar_value($_POST, 'style');
    $occasion = scalar_value($_POST, 'occasion');
    foreach (['style' => $style, 'occasion' => $occasion] as $field => $value)
        if (mb_strlen($value) > 255)
            throw new FormValidationException('Tags must be at most 255 characters.', [$field => 'Use at most 255 characters.']);
    $collections = kids_collection_options();
    $audience = null;
    $saveAudience = $collections && ($targetCategory['department'] !== 'Kids' || array_key_exists('kids_audience', $_POST));
    if ($saveAudience && $targetCategory['department'] === 'Kids') {
        $value = scalar_value($_POST, 'kids_audience');
        if (!array_key_exists($value, $collections))
            throw new FormValidationException('Choose a valid Kids collection.', ['kids_audience' => 'Choose an available collection.']);
        $audience = $value === '' ? null : $value;
    }
    $audienceParams = $saveAudience ? [$audience] : [];
    if ($id) {
        if (!one('SELECT id FROM products WHERE id=?', [$id]))
            throw new RuntimeException('Product not found.');
        query('UPDATE products SET category_id=?,name=?,price=?,description=?,material=?,featured=?,active=?,style=?,occasion=?' . ($saveAudience ? ',kids_audience=?' : '') . ' WHERE id=?', [...$values, $style, $occasion, ...$audienceParams, $id]);
    } else
        query('INSERT INTO products(category_id,name,price,description,material,featured,active,style,occasion,created_by_admin_id' . ($saveAudience ? ',kids_audience' : '') . ') VALUES(?,?,?,?,?,?,?,?,?,?' . ($saveAudience ? ',?' : '') . ')', [...$values, $style, $occasion, (int) $u['id'], ...$audienceParams]);
    $createdProductId = $id ?: (int) db()->lastInsertId();
    require_once __DIR__ . '/new-in-selection.php';
    if (new_in_selection_available()) {
        if (isset($_POST['show_in_new_in']))
            query('UPDATE products SET new_in_at=COALESCE(new_in_at,CURRENT_TIMESTAMP) WHERE id=?', [$createdProductId]);
        else
            query('UPDATE products SET new_in_at=NULL WHERE id=?', [$createdProductId]);
    }
    if (!$id) {
        flash('Draft saved. Add an active variant, then choose Review & publish.');
        go('admin', inventory_params($createdProductId, ['add' => 1]));
    }
    flash('Product saved.');
    go('admin', product_details_params($id));
}
if ($action === 'admin_product_delete') {
    db()->beginTransaction();
    one('SELECT id FROM products WHERE id=? FOR UPDATE', [$id]);
    if (one('SELECT id FROM order_items WHERE product_id=? LIMIT 1', [$id]))
        throw new RuntimeException('This product has order history. Unpublish it instead of deleting it.');
    query('DELETE FROM products WHERE id=?', [$id]);
    db()->commit();
    flash('Product deleted.');
    go('admin', ['section' => 'products', 'list_page' => max(1, (int) scalar_value($_POST, 'list_page', '1')), 'search' => mb_substr(scalar_value($_POST, 'list_search'), 0, 100)]);
}
if ($action === 'admin_variant_restock') {
    require_once __DIR__ . '/inventory-restock.php';
    $variantId = integer_input('id', 1, PHP_INT_MAX);
    $quantity = integer_input('quantity', 1, INVENTORY_STOCK_LIMIT);
    $restock = restock_variant($variantId, $quantity, scalar_value($_POST, 'restock_request_id'));
    $message = $restock['already_recorded'] ? 'Restock already recorded.' : 'Restock saved.';
    flash($message . ' Current stock: ' . $restock['stock'] . '.');
    go('admin', product_context() + ['section' => 'inventory', 'product_id' => $restock['product_id'], 'list_page' => max(1, (int) scalar_value($_POST, 'list_page', '1'))]);
}
if ($action === 'admin_variant_save') {
    require_once __DIR__ . '/inventory-restock.php';
    $variant = $id ? one('SELECT product_id, image FROM variants WHERE id=?', [$id]) : null;
    if ($id && !$variant) {
        throw new RuntimeException('Variant not found.');
    }
    $productId = integer_input('product_id', 1);
    $owner = one('SELECT p.id,c.department FROM products p JOIN categories c ON c.id=p.category_id WHERE p.id=?', [$productId]);
    if (
        !$owner || ($variant && (int) $variant['product_id'] !== $productId)
        || (int) scalar_value($_GET, 'product_id') !== $productId
        || ($id && (int) scalar_value($_GET, 'edit') !== $id)
    ) {
        throw new RuntimeException('Product or variant changed. Reopen the product and try again.');
    }
    $size = text_input('size', 10);
    if (!in_array($size, department_size_options($owner['department']), true)) {
        throw new FormValidationException('Choose a valid size.', ['size' => 'Choose a size for this department.']);
    }
    $color = text_input('color', 60);
    $sku = text_input('sku', 80);
    $duplicateErrors = [];
    if (one('SELECT id FROM variants WHERE sku=? AND id<>?', [$sku, $id]))
        $duplicateErrors['sku'] = 'This SKU is already in use. Choose a unique SKU.';
    if (one('SELECT id FROM variants WHERE product_id=? AND color=? AND size=? AND id<>?', [$productId, $color, $size, $id])) {
        $duplicateErrors['color'] = 'This product already has this colour and size combination.';
        $duplicateErrors['size'] = 'Choose another size or edit the existing variant.';
    }
    if ($duplicateErrors)
        throw new FormValidationException('Check the marked variant fields.', $duplicateErrors);

    $initialStock = $id ? null : integer_input('stock', 0, INVENTORY_STOCK_LIMIT);
    $hex = color_input('hex');
    $minimumStock = integer_input('minimum_stock_level', 0, 100000);
    $applyToColour = $id && isset($_POST['apply_main_photo_to_colour']);
    $image = upload('image', $applyToColour ? '' : ($variant['image'] ?? ''), true);
    $values = [$productId, $color, $hex, $size, $sku, $image, $minimumStock, isset($_POST['active']) ? 1 : 0];
    if ($variant && !isset($_POST['active'])) {
        require_alternative_published_variant((int) $variant['product_id'], $id);
    }
    if ($id) {
        if ($applyToColour)
            db()->beginTransaction();
        query(
            'UPDATE variants SET color=?,hex=?,size=?,sku=?,image=?,minimum_stock_level=?,active=? WHERE id=? AND product_id=?',
            [...array_slice($values, 1), $id, $productId]
        );
        if ($applyToColour) {
            query('UPDATE variants SET image=? WHERE product_id=? AND color=? AND id<>?', [$image, $productId, $color, $id]);
            db()->commit();
        }
    } else {
        query(
            'INSERT INTO variants(product_id,color,hex,size,sku,image,minimum_stock_level,active,stock) VALUES(?,?,?,?,?,?,?,?,?)',
            [...$values, $initialStock]
        );
    }
    flash($applyToColour ? 'Variant saved and main photo updated for all sizes in this colour.' : 'Variant saved.');
    go('admin', product_context() + ['section' => 'inventory', 'product_id' => $productId, 'list_page' => max(1, (int) scalar_value($_POST, 'list_page', '1'))]);
}
if ($action === 'admin_variant_delete') {
    db()->beginTransaction();
    $variant = one('SELECT product_id FROM variants WHERE id=? FOR UPDATE', [$id]);
    if ($variant)
        require_alternative_published_variant((int) $variant['product_id'], $id);
    ensure_deletable_variant($id);
    query('DELETE FROM variants WHERE id=?', [$id]);
    db()->commit();
    flash('Variant deleted.');
    go('admin', admin_list_return('inventory', ['product_id' => (int) ($variant['product_id'] ?? 0)]));
}
if ($action === 'admin_review_moderate') {
    $hidden = integer_input('hidden', 0, 1);
    if (!one('SELECT id FROM reviews WHERE id=?', [$id]))
        throw new RuntimeException('Review not found.');
    query('UPDATE reviews SET is_hidden=?,moderated_by_admin_id=?,moderated_at=? WHERE id=? AND customer_deleted=0', [$hidden, (int) $u['id'], date('Y-m-d H:i:s'), $id]);
    flash('Review moderation saved.');
    go('admin', admin_list_return('reviews'));
}
if (in_array($action, ['admin_review_reply_save', 'admin_review_reply_delete'], true)) {
    require_once __DIR__ . '/review-replies.php';
    if (!review_replies_available())
        throw new RuntimeException('Review replies are not enabled yet.');
    $remove = $action === 'admin_review_reply_delete';
    $reply = $remove ? null : text_input('reply', 1500);
    db()->beginTransaction();
    $review = one('SELECT id,is_hidden,customer_deleted FROM reviews WHERE id=? FOR UPDATE', [$id]);
    if (!$review || $review['customer_deleted'] || (!$remove && $review['is_hidden'])) {
        throw new RuntimeException('Only published reviews can receive a reply.');
    }
    if ($remove) {
        query('DELETE FROM review_replies WHERE review_id=?', [$id]);
    } else {
        query('INSERT INTO review_replies(review_id,reply) VALUES(?,?) ON DUPLICATE KEY UPDATE reply=VALUES(reply)', [$id, $reply]);
    }
    db()->commit();
    flash($remove ? 'Reply removed.' : 'Reply published.');
    go('admin', admin_list_return('reviews'));
}
if ($action === 'admin_order_status') {
    $target = text_input('status', 30);
    db()->beginTransaction();
    $o = one('SELECT * FROM orders WHERE id=? FOR UPDATE', [$id]);
    if (($o['payment_provider'] ?? '') === 'stripe' && $o['payment_status'] !== 'Paid')
        throw new RuntimeException('Only verified paid Stripe orders can enter fulfillment.');
    $next = ['Confirmed' => 'Processing', 'Processing' => 'Shipped', 'Shipped' => 'Completed'];
    if (!$o || ($next[$o['status']] ?? null) !== $target)
        throw new RuntimeException('Invalid order transition. Follow Confirmed → Processing → Shipped → Completed.');
    query('UPDATE orders SET status=?,last_status_updated_by_admin_id=? WHERE id=?', [$target, (int) $u['id'], $id]);
    record_status($id, (int) $u['id'], $o['status'], $target);
    db()->commit();
    flash('Order status updated.');
    go('admin', admin_list_return('orders', ['view' => $id]));
}
