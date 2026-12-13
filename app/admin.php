<?php
require_once __DIR__ . '/admin-pagination.php';
$section = (string) ($_GET['section'] ?? 'dashboard');
$sections = ['dashboard' => 'Overview', 'content' => 'Homepage content', 'categories' => 'Departments & categories', 'catalog' => 'Category page banners', 'signin-image' => 'Sign-in image', 'products' => 'Products', 'inventory' => 'Inventory', 'promotions' => 'Promotions', 'orders' => 'Orders', 'reviews' => 'Reviews & ratings', 'customers' => 'Customers', 'enquiries' => 'Contact enquiries', 'settings' => 'Brand settings', 'account-settings' => 'Account settings', 'guide' => 'Setup & help'];
if (!isset($sections[$section]))
    $section = 'dashboard';
require_once __DIR__ . '/admin-workspace.php';
$GLOBALS['admin_form_restore'] = false;
function admin_hidden(string $action, string $section, int $id = 0): void
{
    global $old;
    if (in_array($section, ['products', 'inventory', 'customers', 'orders', 'reviews', 'promotions', 'categories', 'content'], true))
        echo '<input type="hidden" name="list_page" value="' . e(scalar_value($_GET, 'list_page', '1')) . '"><input type="hidden" name="list_search" value="' . e(scalar_value($_GET, 'search')) . '"><input type="hidden" name="list_product_id" value="' . e(scalar_value($_GET, 'product_id')) . '"><input type="hidden" name="list_status" value="' . e(scalar_value($_GET, 'status')) . '"><input type="hidden" name="list_visibility" value="' . e(scalar_value($_GET, 'visibility')) . '">';
    $GLOBALS['admin_form_restore'] = ($old['action'] ?? '') === $action && (string) ($old['id'] ?? '0') === (string) $id;
    echo token() . '<input type="hidden" name="action" value="' . e($action) . '"><input type="hidden" name="section" value="' . e($section) . '"><input type="hidden" name="id" value="' . $id . '">';
}
function afield(string $name, string $label, $value = '', string $type = 'text', bool $required = true): void
{
    global $old;
    if (!empty($GLOBALS['admin_form_restore']) && $type !== 'password')
        $value = $old[$name] ?? $value;
    $examples = ['name' => 'e.g. Relaxed Linen Shirt', 'price' => 'e.g. 129.90', 'description' => 'e.g. A relaxed fit with a button front and breathable fabric.', 'material' => 'e.g. 100% cotton. Machine wash cold.', 'style' => 'e.g. minimalist, smart casual', 'occasion' => 'e.g. work, dinner', 'color' => 'e.g. Clay', 'sku' => 'e.g. HF-W-SHIRT-CLAY-M', 'minimum_stock_level' => 'e.g. 5', 'email' => 'e.g. customer@example.com', 'phone' => 'e.g. 0123456789', 'title' => 'e.g. The everyday edit', 'subtitle' => 'e.g. Considered pieces for every day.', 'link' => 'e.g. index.php?page=catalog', 'button_text' => 'e.g. Explore the collection', 'image_alt' => 'e.g. Model wearing a clay linen shirt'];
    if ($name === 'name' && str_contains($label, 'Customer'))
        $examples['name'] = 'e.g. Aina Tan';
    if ($name === 'name' && str_contains($label, 'Category'))
        $examples['name'] = 'e.g. Shirts';
    if ($name === 'price')
        $type = 'number';
    $limits = ['name' => str_contains($label, 'Customer') || str_contains($label, 'Category') ? 100 : 150, 'email' => 190, 'description' => 10000, 'material' => 255, 'style' => 255, 'occasion' => 255, 'sku' => 100, 'title' => 150, 'subtitle' => 255, 'link' => 255, 'button_text' => 100, 'image_alt' => 255];
    $maxLength = isset($limits[$name]) ? ' maxlength="' . $limits[$name] . '"' : '';
    $numberAttrs = $name === 'price' ? ' min="0.01" max="999999.99" step="0.01"' : ($type === 'number' ? ' min="0" step="1"' : '');
    $placeholder = isset($examples[$name]) && !in_array($type, ['file', 'color', 'password'], true) ? ' placeholder="' . e($examples[$name]) . '"' : '';
    if ($name === 'phone') {
        require_once __DIR__ . '/phone.php';
        echo '<label>' . e($label);
        phone_input($name, (string) $value, $required);
        echo '</label>';
        return;
    }
    echo '<label>' . e($label);
    if ($type === 'textarea')
        echo '<textarea name="' . e($name) . '"' . $placeholder . $maxLength . ' ' . ($required ? 'required' : '') . '>' . e($value) . '</textarea>';
    else
        echo '<input name="' . e($name) . '" type="' . e($type) . '"' . $placeholder . $maxLength . ' ' . ($type === 'file' ? 'accept="image/jpeg,image/png,image/webp"' : 'value="' . e($value) . '"') . ' ' . ($required ? 'required' : '') . $numberAttrs . ($name === 'price' ? ' inputmode="decimal"' : '') . ($type === 'password' ? ' autocomplete="new-password" minlength="8" maxlength="72"' : '') . '>';
    echo '</label>';
}
function aselect(string $name, string $label, array $options, $value = ''): void
{
    global $old;
    if (!empty($GLOBALS['admin_form_restore']))
        $value = $old[$name] ?? $value;
    echo '<label>' . e($label) . '<select name="' . e($name) . '" required>';
    foreach ($options as $key => $text)
        echo '<option value="' . e($key) . '" ' . ((string) $value === (string) $key ? 'selected' : '') . '>' . e($text) . '</option>';
    echo '</select></label>';
}
function acheck(string $name, string $label, bool $checked): void
{
    global $old;
    if (!empty($GLOBALS['admin_form_restore']))
        $checked = isset($old[$name]);
    echo '<label class="checkbox"><input name="' . e($name) . '" type="checkbox" ' . ($checked ? 'checked' : '') . '>' . e($label) . '</label>';
}
function delete_form(string $action, string $section, int $id, string $label = 'Delete'): void
{ ?>
    <form method="post" data-confirm="Delete this record? Records used elsewhere may be protected.">
        <?php admin_hidden($action, $section, $id); ?><button class="text-button danger"><?= e($label) ?></button></form>
<?php }
?>
<div class="admin-layout">
    <aside class="admin-sidebar"><a class="wordmark admin-brand" href="<?= e(url('admin')) ?>"><img class="brand-symbol"
                src="<?= e(brand_asset('brand')) ?>" width="72" height="72" alt=""><span
                class="brand-name">HIFIVE</span><span>STORE MANAGEMENT</span></a>
        <nav aria-label="Store management"><?php foreach ($sections as $key => $title):
            if (in_array($key, ['enquiries', 'account-settings'], true))
                continue;
            if ($key === 'customers'): ?>
                    <details class="admin-nav-group" <?= in_array($section, ['customers', 'enquiries'], true) ? 'open' : '' ?>>
                        <summary>Customers</summary>
                        <a class="<?= $section === 'customers' ? 'active' : '' ?>"
                            href="<?= e(url('admin', ['section' => 'customers'])) ?>">Customer records</a>
                        <a class="<?= $section === 'enquiries' ? 'active' : '' ?>"
                            href="<?= e(url('admin', ['section' => 'enquiries'])) ?>">Contact enquiries</a>
                    </details>
                    <?php continue; endif; ?>
                <a class="<?= ($section === $key) ? 'active' : '' ?>"
                    href="<?= e(url('admin', ['section' => $key])) ?>"><?= e($title) ?></a><?php endforeach; ?>
        </nav>
    </aside>
    <div class="admin-main">
        <header class="admin-top">
            <div>
                <h1><?= e($sections[$section]) ?></h1>
            </div>
            <div class="admin-top-actions"><?php require __DIR__ . '/admin-stock-notice.php'; ?>
                <div class="admin-account-menu">
                    <button type="button" class="admin-account-trigger" aria-expanded="false"
                        aria-controls="admin-account-panel" aria-label="Administrator account options"><svg
                            viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                            <circle cx="12" cy="8" r="3.5" />
                            <path d="M5 21v-2a7 7 0 0 1 14 0v2" />
                        </svg><span data-admin-name><?= e($currentUser['name']) ?></span><svg
                            class="admin-account-chevron" viewBox="0 0 16 16" width="16" height="16" fill="none"
                            stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                            <path d="m4 6 4 4 4-4" stroke-linecap="round" stroke-linejoin="round" />
                        </svg></button>
                    <div class="admin-account-panel" id="admin-account-panel" hidden><a
                            href="<?= e(url('admin', ['section' => 'account-settings'])) ?>">Account settings</a><a
                            href="index.php">View store ↗</a>
                        <form method="post" data-confirm="You will need to sign in again to access your account."
                            data-confirm-title="Log out?" data-confirm-label="Log out"
                            data-confirm-cancel-label="Stay signed in"><?= token() ?><input type="hidden" name="action"
                                value="logout"><button class="admin-account-logout" type="submit">Log out</button>
                        </form>
                    </div>
                </div>
            </div>
        </header>
        <div class="admin-content" tabindex="-1" data-admin-section="<?= e($section) ?>">
            <?php admin_website_navigation($section); ?>
            <?php if ($section === 'dashboard'): require __DIR__ . '/admin-dashboard.php'; ?>
            <?php elseif ($section === 'promotions'): require __DIR__ . '/admin-promotions.php'; ?>
            <?php elseif ($section === 'content'):
                require __DIR__ . '/admin-homepage.php'; ?>
            <?php elseif ($section === 'catalog'): require __DIR__ . '/admin-catalog-banners.php'; ?>
            <?php elseif ($section === 'signin-image'): require __DIR__ . '/admin-site-images.php'; ?>
            <?php elseif ($section === 'categories'):
                $editing = one('SELECT * FROM categories WHERE id=?', [(int) ($_GET['edit'] ?? 0)]) ?? [];
                $categoryPaging = admin_page_window((int) (one('SELECT COUNT(*) n FROM categories')['n'] ?? 0), $_GET['list_page'] ?? 1);
                ?>
                <div class="admin-split">
                    <section class="admin-card">
                        <h2>Departments & categories</h2>
                        <div class="table-wrap">
                            <table>
                                <thead>
                                    <tr>
                                        <th>Department / category</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach (all('SELECT * FROM categories ORDER BY department,id LIMIT ' . $categoryPaging['size'] . ' OFFSET ' . $categoryPaging['offset']) as $c): ?>
                                        <tr <?= ((int) $c['id'] === (int) ($editing['id'] ?? 0)) ? 'class="admin-current-row"' : '' ?>>
                                            <td><?= e($c['department'] . ' / ' . $c['name']) ?></td>
                                            <td><a
                                                    href="<?= e(url('admin', ['section' => 'categories', 'edit' => $c['id'], 'list_page' => max(1, (int) scalar_value($_GET, 'list_page', '1'))])) ?>">Edit</a><?php delete_form('admin_category_delete', 'categories', (int) $c['id']); ?>
                                            </td>
                                        </tr><?php endforeach; ?>
                                </tbody>
                            </table>
                        </div><?php admin_page_links($categoryPaging); ?>
                    </section>
                    <details class="admin-card admin-editor"
                        <?= ($editing || ($old['action'] ?? '') === 'admin_category_save') ? 'open' : '' ?>>
                        <summary><?= $editing ? 'Edit category' : 'Add category' ?></summary>
                        <form method="post" enctype="multipart/form-data" class="form-grid">
                            <?php admin_hidden('admin_category_save', 'categories', (int) ($editing['id'] ?? 0));
                            aselect('department', 'Department', ['Women' => 'Women', 'Men' => 'Men', 'Kids' => 'Kids'], $editing['department'] ?? 'Women');
                            afield('name', 'Category name', $editing['name'] ?? ''); ?><button
                                class="btn">Save category</button></form>
                        <p>Categories containing products cannot be deleted. Move those products first.</p>
                    </details>
                </div>
            <?php elseif ($section === 'reviews'): require __DIR__ . '/admin-reviews.php'; ?>
            <?php elseif ($section === 'products'): require __DIR__ . '/admin-products.php'; ?>
            <?php elseif ($section === 'inventory'): require __DIR__ . '/admin-inventory.php'; ?>
            <?php elseif ($section === 'orders'): require __DIR__ . '/admin-orders.php'; ?>
            <?php elseif ($section === 'customers'): require __DIR__ . '/admin-customers.php'; ?>
            <?php elseif ($section === 'enquiries'): require __DIR__ . '/admin-contact.php'; ?>
            <?php elseif ($section === 'account-settings'): require __DIR__ . '/admin-account-settings.php'; ?>
            <?php elseif ($section === 'settings'): ?>
                <section class="admin-card narrow">
                    <h2>Brand & contact</h2>
                    <p class="admin-description">Logos and the favicon are managed in the site assets.</p>
                    <form method="post" enctype="multipart/form-data" class="form-grid">
                        <?php admin_hidden('admin_settings_save', 'settings');
                        afield('brand_name', 'Brand name', setting('brand_name', 'HIFIVE'));
                        afield('tagline', 'Tagline', setting('tagline', 'CONSIDERED EVERYDAY WEAR'));
                        afield('contact_email', 'Contact email', setting('contact_email', 'hello@example.com'), 'email');
                        afield('contact_phone', 'Contact phone', (setting('contact_phone', '011-28821496') === 'Demo contact — replace before use' ? '011-28821496' : setting('contact_phone', '011-28821496')));
                        afield('contact_whatsapp', 'WhatsApp number with country code', setting('contact_whatsapp', '601128821496'), 'tel', false); ?><button
                            class="btn">Save brand settings</button></form>
                </section>
            <?php else: ?>
                <section class="admin-card editorial">
                    <h2>Your local store checklist</h2>
                    <ol>
                        <li>Set department card images in Homepage content.</li>
                        <li>Create products and their colour / size variants.</li>
                        <li>Upload a main photo for each colour and add detail photos.</li>
                        <li>Update hero and campaign banners in Homepage content.</li>
                        <li>Register a separate customer account and place a simulated order.</li>
                        <li>Process the order and test cancellation / stock restoration.</li>
                    </ol>
                    <p>JPG, PNG and WebP only; maximum 5 MB per file. SVG uploads and executable files are rejected.
                        Original sample illustrations are bundled locally.</p>
                    <h2>Moving computers</h2>
                    <p>Copy the project, including uploads. Export the configured database from phpMyAdmin, then import it
                        on the other computer. See README.md for installation, backup and deployment instructions.</p>
                    <h2>Assignment scope</h2>
                    <p>This is a learning starter. Only cancelled demonstration orders can be deleted. Confirm that this
                        rule matches your tutor-approved module definition. Prepare your own Figma prototype, diagrams, test
                        evidence and individual code walkthrough.</p>
                </section><?php endif; ?>
        </div>
    </div>
</div>