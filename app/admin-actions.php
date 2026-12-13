<?php
require_once __DIR__ . '/admin-pagination.php';
$section = (string) ($_POST['section'] ?? 'dashboard');
$id = (int) ($_POST['id'] ?? 0);
if (in_array($action, ['admin_model_save', 'admin_model_remove'], true)) {
    require_once __DIR__ . '/new-in-models.php';
    save_model_image($id, $action === 'admin_model_remove');
    return;
}
require __DIR__ . '/admin-feature-actions.php';
if ($action === 'admin_password_change') {
    require_once __DIR__ . '/admin-password.php';
    $version = admin_update_password((int) admin_required()['id'], string_password_field('password'), string_password_field('confirm_password'), string_password_field('current_password'));
    session_regenerate_id(true);
    $_SESSION['auth_version'] = $version;
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
    flash('Password changed. Other sessions have been signed out.');
    go('admin', ['section' => 'account-settings']);
}
if ($action === 'admin_contact_status') {
    require_once __DIR__ . '/contact-service.php';
    $status = scalar_value($_POST, 'status');
    if (!in_array($status, contact_statuses(), true))
        throw new RuntimeException('Invalid enquiry status.');
    query('UPDATE contact_enquiries SET status=? WHERE id=?', [$status, $id]);
    flash('Enquiry status saved.');
    go('admin', ['section' => 'enquiries', 'view' => $id]);
}
if ($action === 'admin_site_image_save') {
    $slot = scalar_value($_POST, 'image_slot');
    $departments = ['women', 'men', 'kids'];
    if ($slot === 'signin') {
        $key = 'home_signin_image';
        $section = 'signin-image';
    } elseif (in_array($slot, $departments, true)) {
        $key = 'home_department_' . $slot;
        $section = 'content';
    } else {
        throw new RuntimeException('Invalid image slot.');
    }
    $image = upload('image', '', true);
    query('INSERT INTO settings(setting_key,setting_value) VALUES(?,?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)', [$key, $image]);
    flash('Image saved.');
    go('admin', ['section' => $section]);
    return;
}
if ($action === 'admin_home_content_save') {
    require __DIR__ . '/admin-home-content-actions.php';
    return;
}
if (in_array($action, ['admin_promotion_save', 'admin_promotion_delete'], true)) {
    require __DIR__ . '/admin-promotions-actions.php';
    return;
}
if (in_array($action, ['admin_catalog_banner_save', 'admin_catalog_banner_reset'], true)) {
    $scope = text_input('target', 60);
    $targets = catalog_banner_targets();
    if (!isset($targets[$scope]))
        throw new RuntimeException('Choose a valid category page.');
    if ($action === 'admin_catalog_banner_reset') {
        db()->beginTransaction();
        foreach (catalog_banner_keys($scope) as $key)
            query('DELETE FROM settings WHERE setting_key=?', [$key]);
        db()->commit();
    } else {
        $old = catalog_banner($scope);
        $heading = text_input('title', 100);
        $subtitle = text_input('subtitle', 180);
        $color = color_input('text_color');
        $image = upload('image', $old['image'], true);
        $mobile = isset($_POST['clear_mobile']) ? '' : upload('mobile_image', $old['mobile_image']);
        $values = ['image' => $image, 'mobile_image' => $mobile, 'title' => $heading, 'subtitle' => $subtitle, 'text_color' => $color];
        db()->beginTransaction();
        foreach ($values as $field => $value)
            query('INSERT INTO settings(setting_key,setting_value) VALUES(?,?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)', ['catalog_' . $scope . '_' . $field, $value]);
        db()->commit();
    }
    flash('Category page banner saved.');
    go('admin', ['section' => 'catalog', 'target' => $scope]);
} elseif ($action === 'admin_banner_save') {
    $old = $id ? one('SELECT * FROM banners WHERE id=?', [$id]) : null;
    $placement = (string) ($_POST['placement'] ?? 'hero');
    $alignment = (string) ($_POST['alignment'] ?? 'left');
    if ($id && !$old)
        throw new RuntimeException('Banner not found.');
    if (!in_array($placement, ['hero', 'campaign'], true) || !in_array($alignment, ['left', 'center', 'right'], true))
        throw new RuntimeException('Invalid banner settings.');
    $title = text_input('title', 150);
    $subtitle = text_input('subtitle', 255);
    $button = text_input('button_text', 60);
    $link = text_input('link', 255);
    if (!homepage_valid_link($link))
        throw new FormValidationException('Use an internal index.php destination.', ['link' => 'Use an internal destination, for example index.php?page=catalog.']);
    $values = [$placement, $title, $subtitle, upload('image', $old['image'] ?? '', true), upload('mobile_image', $old['mobile_image'] ?? ''), color_input('text_color'), $alignment, $button, $link, integer_input('sort_order', 0, 999), isset($_POST['active']) ? 1 : 0];
    if ($id)
        query('UPDATE banners SET placement=?,title=?,subtitle=?,image=?,mobile_image=?,text_color=?,alignment=?,button_text=?,link=?,sort_order=?,active=? WHERE id=?', array_merge($values, [$id]));
    else
        query('INSERT INTO banners(placement,title,subtitle,image,mobile_image,text_color,alignment,button_text,link,sort_order,active) VALUES(?,?,?,?,?,?,?,?,?,?,?)', $values);
    $section = 'content';
} elseif ($action === 'admin_banner_delete') {
    query('DELETE FROM banners WHERE id=?', [$id]);
    $section = 'content';
} elseif ($action === 'admin_category_save') {
    $dep = text_input('department', 10);
    if (!in_array($dep, ['Women', 'Men', 'Kids'], true))
        throw new RuntimeException('Invalid department.');
    $values = [$dep, text_input('name', 80)];
    preserve_department_card_images();
    if ($id) {
        $sizes = department_size_options($dep);
        $marks = implode(',', array_fill(0, count($sizes), '?'));
        if (one("SELECT p.id FROM products p JOIN categories c ON c.id=p.category_id JOIN variants v ON v.product_id=p.id WHERE c.id=? AND c.department<>? AND v.size NOT IN ($marks) LIMIT 1", [$id, $dep, ...$sizes])) {
            throw new FormValidationException('Incompatible product sizes.', ['department' => 'Existing products have sizes outside this department.']);
        }
    }
    if ($id)
        query('UPDATE categories SET department=?,name=? WHERE id=?', array_merge($values, [$id]));
    else
        query('INSERT INTO categories(department,name,image) VALUES(?,?,?)', array_merge($values, ['assets/category-' . strtolower($dep) . '.svg']));
    $section = 'categories';
} elseif ($action === 'admin_category_delete') {
    preserve_department_card_images();
    query('DELETE FROM categories WHERE id=?', [$id]);
    $section = 'categories';
} elseif (in_array($action, ['admin_gallery_add', 'admin_gallery_save'], true)) {
    require_once __DIR__ . '/gallery-service.php';
    $product = integer_input('product_id', 1);
    save_product_photo($product, $action === 'admin_gallery_save' ? $id : 0, scalar_value($_POST, 'color'));
    flash($action === 'admin_gallery_save' ? 'Product photo updated.' : 'Product photo added.');
    go('admin', admin_list_return('inventory', ['product_id' => $product]));
} elseif ($action === 'admin_gallery_delete') {
    $photo = one('SELECT product_id FROM product_images WHERE id=?', [$id]);
    if (!$photo)
        throw new RuntimeException('Photo not found.');
    query('DELETE FROM product_images WHERE id=?', [$id]);
    flash('Product photo removed.');
    go('admin', admin_list_return('inventory', ['product_id' => (int) $photo['product_id']]));
} elseif ($action === 'admin_order_delete') {
    db()->beginTransaction();
    $order = one('SELECT o.*,p.payment_status AS recorded_payment_status,p.paid_at AS recorded_paid_at FROM orders o LEFT JOIN payments p ON p.order_id=o.id WHERE o.id=? FOR UPDATE', [$id]);
    if (!$order || !admin_order_can_delete($order))
        throw new RuntimeException('Only cancelled simulated orders and cancelled unpaid Stripe test orders can be deleted.');
    query('DELETE FROM orders WHERE id=?', [$id]);
    db()->commit();
    $section = 'orders';
} elseif ($action === 'admin_settings_save') {
    $email = text_input('contact_email', 190);
    if (!filter_var($email, FILTER_VALIDATE_EMAIL))
        throw new FormValidationException('Enter a valid contact email.', ['contact_email' => 'Enter a valid email address.']);
    require_once __DIR__ . '/contact-service.php';
    $whatsapp = trim(scalar_value($_POST, 'contact_whatsapp', setting('contact_whatsapp', '')));
    $whatsappNumber = contact_whatsapp_number($whatsapp);
    if ($whatsapp !== '' && $whatsappNumber === '')
        throw new FormValidationException('Enter a WhatsApp number with its international country code.', ['contact_whatsapp' => 'Use an international number, such as +60 followed by the subscriber number.']);
    $values = [text_input('brand_name', 50), text_input('tagline', 100), $email, text_input('contact_phone', 40), $whatsappNumber, upload('logo', setting('logo'))];
    foreach (array_combine(['brand_name', 'tagline', 'contact_email', 'contact_phone', 'contact_whatsapp', 'logo'], $values) as $key => $value)
        query('INSERT INTO settings(setting_key,setting_value) VALUES(?,?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)', [$key, $value]);
    $section = 'settings';
} elseif ($action === 'admin_customer_delete') {
    if (one('SELECT id FROM orders WHERE user_id=?', [$id]))
        throw new RuntimeException('Customers with orders cannot be deleted.');
    query("DELETE FROM users WHERE id=? AND role='customer'", [$id]);
    $section = 'customers';
} else
    throw new RuntimeException('Unknown administrator action.');
flash('Changes saved.');
go('admin', admin_list_return($section));
