<?php
require_once __DIR__ . '/inventory-restock.php';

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
$productId = (int)($restocking['product_id'] ?? $requestedProductId ?? $editing['product_id'] ?? array_key_first($products) ?? 0);
$inventoryUrl = url('admin', ['section' => 'inventory', 'product_id' => $productId]);
?>
<p class="admin-description">Each row is one colour + size combination. Upload a photo for that colour. Add extra model/detail photos below using exactly the same colour name.</p>
<form method="get" class="inline-form">
    <input type="hidden" name="page" value="admin">
    <input type="hidden" name="section" value="inventory">
    <?php aselect('product_id', 'Show product', $products, $productId); ?>
    <button class="btn btn-outline">Show variants</button>
</form>

<?php if ($restocking):
    $sameAttempt = ($old['action'] ?? '') === 'admin_variant_restock' && ($old['id'] ?? '') === (string)$restocking['id'];
    $requestId = $sameAttempt && is_string($old['restock_request_id'] ?? null) ? $old['restock_request_id'] : '';
    if (!preg_match('/\A[a-f0-9]{32}\z/', $requestId)) {
        $requestId = bin2hex(random_bytes(16));
    }
    $quantity = $sameAttempt && is_string($old['quantity'] ?? null) ? $old['quantity'] : '';
?>
    <section class="admin-card">
        <h2>Restock</h2>
        <p><strong><?=e($restocking['product_name'])?></strong> · <?=e($restocking['color'] . ' / ' . $restocking['size'])?></p>
        <p>Current stock: <strong><?=(int)$restocking['stock']?></strong></p>
        <form method="post" class="inline-form" id="inventory-restock">
            <?php admin_hidden('admin_variant_restock', 'inventory', (int)$restocking['id']); ?>
            <input type="hidden" name="restock_request_id" value="<?=e($requestId)?>">
            <label>Quantity to Add
                <input type="number" name="quantity" min="1" max="<?=INVENTORY_STOCK_LIMIT?>" step="1"
                    value="<?=e($quantity)?>" aria-describedby="restock-limit" required>
            </label>
            <button type="submit" class="btn">Add Stock</button>
            <a href="<?=e($inventoryUrl)?>">Cancel</a>
        </form>
        <p id="restock-limit">Maximum total stock: <?=number_format(INVENTORY_STOCK_LIMIT)?>.</p>
    </section>
    <script>
    (() => {
        const form = document.getElementById('inventory-restock');
        const button = form.querySelector('button[type="submit"]');
        const label = button.textContent;
        let pending = false;

        form.addEventListener('submit', event => {
            if (pending) {
                event.preventDefault();
                return;
            }
            pending = true;
            button.disabled = true;
            button.textContent = 'Adding stock…';
        });
        window.addEventListener('pageshow', event => {
            if (event.persisted) {
                pending = false;
                button.disabled = false;
                button.textContent = label;
            }
        });
    })();
    </script>
<?php elseif ($restockId): ?>
    <p class="notice error">Variant not found.</p>
<?php endif; ?>

<div class="admin-split">
    <section class="admin-card">
        <h2>Colour / size inventory</h2>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Photo</th><th>Variant / SKU</th><th>Stock</th><th>Actions</th></tr></thead>
                <tbody>
                    <?php foreach (all('SELECT * FROM variants WHERE product_id=? ORDER BY color,id', [$productId]) as $variant): ?>
                        <tr>
                            <td><img class="table-thumb" src="<?=e(safe_image($variant['image']))?>" alt="<?=e($variant['color'])?>"></td>
                            <td><span class="color-dot" style="background:<?=e($variant['hex'])?>"></span>
                                <?=e($variant['color'] . ' / ' . $variant['size'])?><small><?=e($variant['sku'])?></small>
                            </td>
                            <td>
                                <?=(int)$variant['stock']?> / min <?=(int)$variant['minimum_stock_level']?>
                                <?=$variant['active'] ? '' : ' · Disabled'?>
                                <?=$variant['active'] && $variant['stock'] <= $variant['minimum_stock_level'] ? ' · Low' : ''?>
                            </td>
                            <td>
                                <a href="<?=e(url('admin', ['section' => 'inventory', 'product_id' => $productId, 'restock' => $variant['id']]))?>">Add Stock</a>
                                <a href="<?=e(url('admin', ['section' => 'inventory', 'edit' => $variant['id'], 'product_id' => $productId]))?>">Edit</a>
                                <?php delete_form('admin_variant_delete', 'inventory', (int)$variant['id']); ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <h2>Extra model &amp; detail photos</h2>
        <div class="gallery-admin">
            <?php foreach (all('SELECT * FROM product_images WHERE product_id=?', [$productId]) as $image): ?>
                <article>
                    <img src="<?=e(safe_image($image['image']))?>" alt="<?=e($image['color'])?>">
                    <p><?=e($image['color'])?></p>
                    <?php delete_form('admin_gallery_delete', 'inventory', (int)$image['id']); ?>
                </article>
            <?php endforeach; ?>
        </div>
        <form method="post" enctype="multipart/form-data" class="form-grid">
            <?php admin_hidden('admin_gallery_add', 'inventory'); ?>
            <input type="hidden" name="product_id" value="<?=$productId?>">
            <?php
            afield('color', 'Exact colour name');
            afield('image', 'Additional image', '', 'file');
            ?>
            <button class="btn btn-outline">Add gallery photo</button>
        </form>
    </section>
    <section class="admin-card">
        <h2><?=$editing ? 'Edit variant' : 'Add colour / size variant'?></h2>
        <form method="post" enctype="multipart/form-data" class="form-grid">
            <?php
            admin_hidden('admin_variant_save', 'inventory', (int)($editing['id'] ?? 0));
            aselect('product_id', 'Product', $products, $editing['product_id'] ?? $productId);
            afield('color', 'Colour name', $editing['color'] ?? '');
            afield('hex', 'Colour swatch', $editing['hex'] ?? '#89947E', 'color');
            $sizes = size_options();
            aselect('size', 'Size', array_combine($sizes, $sizes), $editing['size'] ?? 'M');
            afield('sku', 'Unique SKU', $editing['sku'] ?? '');
            if (!$editing):
                $initialStock = is_string($old['stock'] ?? null) ? $old['stock'] : '12';
            ?>
                <label>Initial Stock
                    <input type="number" name="stock" value="<?=e($initialStock)?>" min="0"
                        max="<?=INVENTORY_STOCK_LIMIT?>" step="1" required>
                </label>
            <?php
            endif;
            afield('minimum_stock_level', 'Minimum stock level', $editing['minimum_stock_level'] ?? 5, 'number');
            acheck('active', 'Variant active', (bool)($editing['active'] ?? true));
            afield('image', 'Colour-specific main photo', '', 'file', !$editing);
            ?>
            <button class="btn">Save variant</button>
        </form>
        <p>Use a consistent colour name and swatch for all sizes of the same colour. Photos are separate from homepage banners.</p>
    </section>
</div>
