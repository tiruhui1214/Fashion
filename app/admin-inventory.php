<?php
require_once __DIR__ . '/inventory-restock.php';
if (!empty($adminCsv)) {
    $selectedId = filter_var($_GET['product_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    admin_csv(
        'inventory',
        ['Product ID', 'Product', 'Variant ID', 'SKU', 'Colour', 'Size', 'Stock', 'Minimum stock', 'Shortfall to minimum', 'Active'],
        query('SELECT p.id,p.name,v.id,v.sku,v.color,v.size,v.stock,v.minimum_stock_level,GREATEST(CAST(v.minimum_stock_level AS SIGNED)-CAST(v.stock AS SIGNED),0),v.active FROM variants v JOIN products p ON p.id=v.product_id' . ($selectedId ? ' WHERE v.product_id=?' : '') . ' ORDER BY p.name,v.id', $selectedId ? [$selectedId] : []),
        [0 => "products", 2 => "variants"]
    );
    return;
}

$editId = filter_var($_GET['edit'] ?? null, FILTER_VALIDATE_INT);
$restockId = filter_var($_GET['restock'] ?? null, FILTER_VALIDATE_INT);
$editing = $editId ? one('SELECT * FROM variants WHERE id=?', [$editId]) : null;
$restocking = $restockId ? one(
    'SELECT v.id, v.product_id, v.color, v.size, v.stock, p.name AS product_name
     FROM variants v JOIN products p ON p.id=v.product_id WHERE v.id=?',
    [$restockId]
) : null;
$products = array_column(all('SELECT id, name FROM products ORDER BY name'), 'name', 'id');
$requestedProductId = filter_var($_GET['product_id'] ?? null, FILTER_VALIDATE_INT) ?: null;
$productId = (int) ($restocking['product_id'] ?? $requestedProductId ?? $editing['product_id'] ?? array_key_first($products) ?? 0);
$variantPaging = admin_page_window((int) (one('SELECT COUNT(*) n FROM variants WHERE product_id=?', [$productId])['n'] ?? 0), $_GET['list_page'] ?? 1);
$inventoryUrl = url('admin', inventory_params($productId, ['list_page' => $variantPaging['page']]));
$galleryId = max(0, (int) scalar_value($_GET, 'gallery_edit', '0'));
$galleryEditing = $galleryId ? one('SELECT * FROM product_images WHERE id=? AND product_id=?', [$galleryId, $productId]) : null;
?>
<?php $workspaceProduct = $productId ? one('SELECT p.id,p.name,p.active,c.department FROM products p JOIN categories c ON c.id=p.category_id WHERE p.id=?', [$productId]) : null;
if (!$workspaceProduct || ($editing && (int) $editing['product_id'] !== $productId)) {
    echo '<p>Choose an available product from <a class="text-link" href="' . e(url('admin', ['section' => 'products'])) . '">Products</a>.</p>';
    return;
}
$sizes = department_size_options($workspaceProduct['department']);
admin_product_navigation($workspaceProduct, 'inventory'); ?>

<?php if (!$editId && !$restockId && !$galleryId && product_context()['source'] === 'inventory'): ?>
    <form method="get" class="inline-form inventory-product-toolbar" data-auto-filter>
        <input type="hidden" name="page" value="admin">
        <input type="hidden" name="section" value="inventory">
        <input type="hidden" name="source" value="inventory">
        <?php aselect('product_id', 'Show product', $products, $productId); ?>
        <button class="btn btn-outline">Show variants</button>
    </form>
<?php endif; ?>

<?php if ($restocking):
    $sameAttempt = ($old['action'] ?? '') === 'admin_variant_restock' && ($old['id'] ?? '') === (string) $restocking['id'];
    $requestId = $sameAttempt && is_string($old['restock_request_id'] ?? null) ? $old['restock_request_id'] : '';
    if (!preg_match('/\A[a-f0-9]{32}\z/', $requestId)) {
        $requestId = bin2hex(random_bytes(16));
    }
    $quantity = $sameAttempt && is_string($old['quantity'] ?? null) ? $old['quantity'] : '';
    ?>
    <section class="admin-card" data-restock-card>
        <h2>Add Stock</h2>
        <p><strong><?= e($restocking['product_name']) ?></strong> · <?= e($restocking['color'] . ' / ' . $restocking['size']) ?>
        </p>
        <p>Current stock: <strong><?= (int) $restocking['stock'] ?></strong></p>
        <form method="post" class="inline-form" id="inventory-restock" data-guard-edits>
            <?php admin_hidden('admin_variant_restock', 'inventory', (int) $restocking['id']); ?>
            <input type="hidden" name="restock_request_id" value="<?= e($requestId) ?>">
            <label>Quantity to Add
                <input type="number" name="quantity" min="1" max="<?= INVENTORY_STOCK_LIMIT ?>" step="1"
                    value="<?= e($quantity) ?>" data-restock-current="<?= (int) $restocking['stock'] ?>"
                    aria-describedby="restock-limit restock-preview" required>
            </label>
            <p id="restock-preview" aria-live="polite">Enter a quantity to preview the new stock.</p>
            <button type="submit" class="btn">Add Stock</button>
            <a class="text-link" href="<?= e($inventoryUrl) ?>">Cancel</a>
        </form>
        <p id="restock-limit">Maximum total stock: <?= number_format(INVENTORY_STOCK_LIMIT) ?>.</p>
    </section>
<?php elseif ($restockId): ?>
    <p class="notice error">Variant not found.</p>
<?php endif; ?>

<div class="admin-split admin-editor-layout">
    <details class="admin-card admin-editor" id="admin-variant-editor"
        <?= ($editing || isset($_GET['add']) || ($old['action'] ?? '') === 'admin_variant_save') ? 'open' : '' ?>>
        <summary><?= $editing ? 'Edit variant' : 'Add variant' ?></summary>
        <div class="admin-editor-content">
            <form data-guard-edits method="post"
                action="<?= e(url('admin', inventory_params($productId, ['list_page' => $variantPaging['page']] + ($editing ? ['edit' => $editId] : [])))) ?>"
                enctype="multipart/form-data" class="form-grid">
                <?php
                admin_hidden('admin_variant_save', 'inventory', (int) ($editing['id'] ?? 0));
                echo '<input type="hidden" name="product_id" value="' . $productId . '">';
                afield('color', 'Colour name', $editing['color'] ?? '');
                afield('hex', 'Colour swatch', $editing['hex'] ?? '#89947E', 'color');
                $defaultSize = $editing['size'] ?? (in_array('M', $sizes, true) ? 'M' : $sizes[0]);
                if (!in_array($defaultSize, $sizes, true))
                    echo '<p role="alert">Choose a new size for this department.</p>';
                aselect('size', 'Size', ['' => 'Choose size'] + array_combine($sizes, $sizes), $defaultSize);
                afield('sku', 'Unique SKU', $editing['sku'] ?? '');
                if (!$editing):
                    $initialStock = is_string($old['stock'] ?? null) ? $old['stock'] : '12';
                    ?>
                    <label>Initial Stock
                        <input type="number" name="stock" value="<?= e($initialStock) ?>" min="0"
                            max="<?= INVENTORY_STOCK_LIMIT ?>" step="1" required>
                    </label>
                    <?php
                endif;
                afield('minimum_stock_level', 'Minimum stock level', $editing['minimum_stock_level'] ?? 5, 'number');
                acheck('active', 'Variant active', (bool) ($editing['active'] ?? true));
                afield('image', 'Colour-specific main photo', '', 'file', !$editing);
                if ($editing)
                    acheck('apply_main_photo_to_colour', 'Apply to all sizes in this colour', false);
                ?>
                <button class="btn">Save variant</button>
            </form>
            <p>Use a consistent colour name and swatch for all sizes of the same colour. Photos are separate from
                homepage banners.</p>
        </div>
    </details>
    <section class="admin-card">
        <h2>Sizes & stock</h2>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Photo</th>
                        <th>Variant / SKU</th>
                        <th>Stock</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach (sort_variants_by_colour_and_size(all('SELECT * FROM variants WHERE product_id=? ORDER BY color,id LIMIT ' . $variantPaging['size'] . ' OFFSET ' . $variantPaging['offset'], [$productId])) as $variant):
                        $currentVariant = (int) $variant['id'] === (int) ($restocking['id'] ?? $editing['id'] ?? 0);
                        ?>
                        <tr <?= $currentVariant ? 'class="admin-current-row"' : '' ?>>
                            <td><img class="table-thumb" src="<?= e(safe_image($variant['image'])) ?>"
                                    alt="<?= e($variant['color']) ?>"></td>
                            <td><span class="color-dot" style="background:<?= e($variant['hex']) ?>"></span>
                                <?= e($variant['color'] . ' / ' . $variant['size']) ?><small><?= e($variant['sku']) ?></small><?php if ($currentVariant): ?><small
                                        class="admin-current-label"><?= $restocking ? 'Restocking' : 'Editing' ?></small><?php endif; ?>
                            </td>
                            <td>
                                <?= (int) $variant['stock'] ?> / min <?= (int) $variant['minimum_stock_level'] ?>
                                <?php if (!$variant['active']): ?><span
                                        class="badge">Disabled</span><?php elseif ((int) $variant['stock'] === 0): ?><span
                                        class="badge">Out of
                                        stock</span><?php elseif ($variant['stock'] <= $variant['minimum_stock_level']): ?><span
                                        class="badge">Low stock</span><?php endif; ?>
                            </td>
                            <td>
                                <a
                                    href="<?= e(url('admin', product_context() + ['section' => 'inventory', 'product_id' => $productId, 'restock' => $variant['id'], 'list_page' => $variantPaging['page']])) ?>">Add
                                    Stock</a>
                                <a
                                    href="<?= e(url('admin', product_context() + ['section' => 'inventory', 'edit' => $variant['id'], 'list_page' => $variantPaging['page'], 'product_id' => $productId])) ?>">Edit</a>
                                <?php delete_form('admin_variant_delete', 'inventory', (int) $variant['id']); ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php admin_page_links($variantPaging); ?>
    </section>
</div>
<section class="admin-card inventory-images">
    <details class="admin-gallery-editor"
        <?= ($galleryEditing || in_array($old['action'] ?? '', ['admin_gallery_add', 'admin_gallery_save'], true)) ? 'open' : '' ?>>
        <summary>Product gallery · model / detail photos</summary>
        <div class="admin-editor-content">
            <div class="gallery-admin">
                <?php foreach (all('SELECT * FROM product_images WHERE product_id=?', [$productId]) as $image): ?>
                    <article <?= ($galleryEditing && (int) $image['id'] === $galleryId) ? 'class="admin-gallery-current"' : '' ?>>
                        <img src="<?= e(safe_image($image['image'])) ?>" alt="<?= e($image['color']) ?>">
                        <p><?= e($image['color']) ?></p>
                        <div class="gallery-photo-actions"><a class="text-link"
                                href="<?= e(url('admin', product_context() + ['section' => 'inventory', 'product_id' => $productId, 'gallery_edit' => $image['id'], 'list_page' => $variantPaging['page']])) ?>">Edit
                                photo</a><?php delete_form('admin_gallery_delete', 'inventory', (int) $image['id']); ?></div>
                    </article>
                <?php endforeach; ?>
            </div>
            <form data-guard-edits method="post" enctype="multipart/form-data" class="form-grid">
                <?php if ($galleryId && !$galleryEditing): ?>
                    <p class="notice error">Photo not found for this product.</p><?php endif; ?>
                <h3><?= $galleryEditing ? 'Edit detail photo' : 'Add detail photo' ?></h3>
                <?php admin_hidden($galleryEditing ? 'admin_gallery_save' : 'admin_gallery_add', 'inventory', (int) ($galleryEditing['id'] ?? 0)); ?>
                <input type="hidden" name="product_id" value="<?= $productId ?>">
                <?php
                afield('color', 'Exact colour name', $galleryEditing['color'] ?? '');
                afield('image', $galleryEditing ? 'Replace photo (optional)' : 'Additional image', '', 'file', !$galleryEditing);
                ?>
                <?php if ($galleryEditing): ?><img class="gallery-current-photo"
                        src="<?= e(safe_image($galleryEditing['image'])) ?>" alt="Current product detail photo"><small>Leave
                        the file field empty to keep this photo.</small><?php endif; ?>
                <button class="btn"><?= $galleryEditing ? 'Save photo' : 'Add gallery photo' ?></button>
                <?php if ($galleryEditing): ?><a class="text-link" href="<?= e($inventoryUrl) ?>">Cancel editing / add
                        another photo</a><?php endif; ?>
            </form>
        </div>
    </details>
    <?php require __DIR__ . '/admin-model-image.php'; ?>
</section>
<?php if (!$workspaceProduct['active'] && one('SELECT id FROM variants WHERE product_id=? AND active=1 AND size IN (' . implode(',', array_fill(0, count($sizes), '?')) . ') LIMIT 1', [$productId, ...$sizes])): ?>
    <footer class="admin-product-save"><a class="btn"
            href="<?= e(url('admin', product_details_params($productId))) ?>#publish-product">Review &amp; publish</a></footer>
<?php endif; ?>