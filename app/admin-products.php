<?php
if (!empty($adminCsv)) {
    $selectedId = filter_var($_GET['product_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $filename = 'products-all-' . date('Y-m-d');
    if ($selectedId) {
        $product = one('SELECT name FROM products WHERE id=?', [$selectedId]);
        $slug = trim(preg_replace('/[^a-z0-9]+/i', '-', strtolower($product['name'] ?? '')), '-');
        $slug = rtrim(substr($slug, 0, 64), '-');
        $productCode = db() instanceof EntityStore ? entity_key('products', $selectedId) : (string) $selectedId;
        $filename = 'product-' . $productCode . ($slug !== '' ? '-' . $slug : '') . '-' . date('Y-m-d');
    }
    admin_csv(
        $filename,
        ['Product ID', 'Product', 'Department', 'Category', 'Price (MYR)', 'Published'],
        query('SELECT p.id,p.name,c.department,c.name,p.price,p.active FROM products p JOIN categories c ON c.id=p.category_id' . ($selectedId ? ' WHERE p.id=?' : '') . ' ORDER BY p.name,p.id', $selectedId ? [$selectedId] : []),
        [0 => "products"]
    );
    return;
}

$kidsCollections = kids_collection_options();
$editId = max(0, (int) scalar_value($_GET, 'edit', '0'));
$editing = $editId ? one('SELECT * FROM products WHERE id=?', [$editId]) : null;
$showEditor = isset($_GET['add']) || $editId || ($old['action'] ?? '') === 'admin_product_save';
$returnParams = ['section' => 'products', 'search' => scalar_value($_GET, 'search'), 'list_page' => max(1, (int) scalar_value($_GET, 'list_page', '1'))];
$returnUrl = url('admin', $editId ? product_back_params($editId) : $returnParams);
if ($editId && !$editing): ?>
    <section class="admin-card">
        <h2>Product not found.</h2><a class="text-link admin-back-link" href="<?= e($returnUrl) ?>"
            aria-label="Back to products">← Back</a>
    </section>
    <?php return; endif;
if ($showEditor):
    $cats = [];
    foreach (all('SELECT * FROM categories ORDER BY department,name') as $c)
        $cats[$c['id']] = $c['department'] . ' / ' . $c['name'];
    ?>
    <section class="admin-product-page">
        <?php if ($editing)
            admin_product_navigation($editing, 'details'); ?>
        <header class="admin-product-page-heading"><?php if (!$editing): ?><a class="text-link admin-back-link"
                    href="<?= e($returnUrl) ?>" aria-label="Back to products">← Back</a><?php endif; ?>
            <h2><?= $editing ? 'Edit product' : 'Add product' ?></h2>
        </header>
        <form method="post" id="admin-product-form" data-guard-edits>
            <?php admin_hidden('admin_product_save', 'products', (int) ($editing['id'] ?? 0)); ?>
            <div class="admin-product-page-grid">
                <div class="admin-product-main">
                    <section class="admin-card">
                        <h3>Product details</h3>
                        <?php afield('name', 'Product name', $editing['name'] ?? '');
                        afield('description', 'Description', $editing['description'] ?? '', 'textarea');
                        afield('material', 'Materials & care', $editing['material'] ?? ''); ?>
                    </section>
                    <section class="admin-card">
                        <h3>Images & variants</h3>
                        <?php if ($editing):
                            $photos = all('SELECT DISTINCT image,color FROM variants WHERE product_id=? ORDER BY color LIMIT 12', [$editId]); ?>
                            <div class="admin-product-photos"><?php foreach ($photos as $photo): ?>
                                    <figure><img src="<?= e(safe_image($photo['image'])) ?>" alt="<?= e($photo['color']) ?>">
                                        <figcaption><?= e($photo['color']) ?></figcaption>
                                    </figure><?php endforeach; ?>
                            </div>
                            <?php if (!$photos): ?>
                                <p>No variant images yet.</p><?php endif; ?>
                        <?php else: ?>
                            <p>Save the product to add its first colour, size, image and stock. Each variant keeps its own
                                image.</p><?php endif; ?>
                    </section>
                    <section class="admin-card">
                        <h3>Recommendation tags</h3>
                        <div class="admin-product-fields">
                            <?php afield('style', 'Style tags', $editing['style'] ?? '', 'text', false);
                            afield('occasion', 'Occasion tags', $editing['occasion'] ?? '', 'text', false); ?>
                        </div>
                    </section>
                </div>
                <aside class="admin-product-options">
                    <section class="admin-card">
                        <h3>Organisation & price</h3>
                        <?php aselect('category_id', 'Category', $cats, $editing['category_id'] ?? '');
                        afield('price', 'Price · RM', $editing['price'] ?? ''); ?>
                        <?php if ($kidsCollections): ?>
                            <?php $selectedCollection = !empty($GLOBALS['admin_form_restore'])
                                ? ($old['kids_audience'] ?? $editing['kids_audience'] ?? '')
                                : ($editing['kids_audience'] ?? ''); ?>
                            <label data-kids-collection>Kids collection
                                <select name="kids_audience">
                                    <?php foreach ($kidsCollections as $value => $label): ?>
                                        <option value="<?= e($value) ?>" <?= $selectedCollection === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </label>
                        <?php endif; ?>
                    </section>
                    <section id="publish-product" tabindex="-1" class="admin-card">
                        <h3>Visibility</h3><?php if ($editing)
                            acheck('active', 'Publish product', (bool) $editing['active']);
                        else
                            echo '<p>Saved as a draft until it has an active variant.</p>';
                        acheck('featured', 'Show in homepage featured edit', (bool) ($editing['featured'] ?? false));
                        require_once __DIR__ . '/new-in-selection.php';
                        if (new_in_selection_available())
                            acheck('show_in_new_in', 'Show in New In', !empty($editing['new_in_at']));
                        else
                            echo '<p>Apply the New In database migration to curate this page.</p>'; ?>
                    </section>
                </aside>
            </div>
            <footer class="admin-product-save"><a class="btn btn-outline" href="<?= e($returnUrl) ?>">Cancel</a><button
                    class="btn"><?= $editing ? 'Save product' : 'Save & add images / variants' ?></button></footer>
        </form>
    </section>
    <?php return; endif;
$productSearch = '%' . scalar_value($_GET, 'search') . '%';
$productPaging = admin_page_window((int) (one('SELECT COUNT(*) n FROM products WHERE name LIKE ?', [$productSearch])['n'] ?? 0), $_GET['list_page'] ?? 1);
feature_search_form('products', 'Product name');
?>
<div class="admin-editor-launch"><a class="btn" href="<?= e(url('admin', array_merge($returnParams, ['add' => 1]))) ?>">Add
        product</a><a class="btn btn-outline admin-export-action" download
        href="<?= e(url('admin', ['section' => 'products', 'export' => 'csv'])) ?>"><?= icon('download') ?>Export all products</a>
</div>
<section class="admin-card">
    <h2>Collection</h2>
    <div class="table-wrap">
        <table class="admin-product-table">
            <thead>
                <tr>
                    <th>Product</th>
                    <th>Price</th>
                    <th>Visibility</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach (all('SELECT p.*,c.department FROM products p JOIN categories c ON c.id=p.category_id WHERE p.name LIKE ? ORDER BY p.id DESC LIMIT ' . $productPaging['size'] . ' OFFSET ' . $productPaging['offset'], [$productSearch]) as $p):
                    $currentProduct = (int) $p['id'] === $editId; ?>
                    <tr <?= $currentProduct ? 'class="admin-current-row"' : '' ?>>
                        <td><?= e($p['name']) ?><?php if ($currentProduct): ?><small
                                    class="admin-current-label">Editing</small><?php endif; ?><small><?= e($p['department']) ?></small>
                        </td>
                        <td class="admin-money"><?= money($p['price']) ?></td>
                        <td><span class="badge"><?= $p['active'] ? 'Published' : 'Hidden' ?></span><?php if ($p['featured']): ?>
                                <span class="badge">Featured</span><?php endif; ?></td>
                        <td>
                            <div class="admin-row-actions"><a
                                    href="<?= e(url('admin', array_merge($returnParams, ['edit' => $p['id']]))) ?>">Edit</a><a
                                    href="<?= e(url('admin', inventory_params((int) $p['id']))) ?>">Colours, images &
                                    stock</a><a class="text-link admin-export-action" download
                                    href="<?= e(url('admin', ['section' => 'products', 'product_id' => $p['id'], 'export' => 'csv'])) ?>"
                                    aria-label="Export <?= e($p['name']) ?> CSV"><?= icon('download') ?>Export
                                    CSV</a><?php delete_form('admin_product_delete', 'products', (int) $p['id']); ?></div>
                        </td>
                    </tr><?php endforeach; ?>
            </tbody>
        </table>
    </div><?php admin_page_links($productPaging); ?>
</section>