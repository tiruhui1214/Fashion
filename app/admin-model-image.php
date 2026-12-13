<?php
require_once __DIR__ . '/new-in-models.php';
require_once __DIR__ . '/new-in-selection.php';
$notFeatured = new_in_selection_available() && !one('SELECT id FROM products WHERE id=? AND new_in_at IS NOT NULL', [$productId]);
$modelReady = new_in_models_ready();
$modelColours = $modelReady ? all('SELECT DISTINCT v.color,m.image FROM variants v LEFT JOIN new_in_model_images m ON m.product_id=v.product_id AND m.color=v.color WHERE v.product_id=? ORDER BY v.color', [$productId]) : [];
$selectedColour = $old['model_color'] ?? $_GET['model_color'] ?? '';
?>
<details class="admin-gallery-editor model-editor" <?= $selectedColour !== '' ? 'open' : '' ?>>
    <summary>New In model image<?php if ($notFeatured): ?> <span class="badge">Not featured</span><?php endif; ?>
    </summary>
    <?php if ($notFeatured): ?>
        <p>Enable “Show in New In” in <a class="text-link"
                href="<?= e(url('admin', product_details_params($productId))) ?>">Details</a> to feature this model.</p>
    <?php endif; ?>
    <?php if (!$modelReady): ?>
        <p>Import 20261211_new_in_model_images.sql to enable model uploads.</p>
    <?php elseif (!$modelColours): ?>
        <p>Add a colour in Variants first.</p>
    <?php else: ?>
        <div class="admin-editor-content model-layout" data-model-editor>
            <div class="model-preview"><img hidden alt="New In model preview"><span>No image</span></div>
            <div class="model-fields">
                <form data-guard-edits method="post" enctype="multipart/form-data" class="form-grid">
                    <?php admin_hidden('admin_model_save', 'inventory', $productId); ?>
                    <label>Colour
                        <select name="model_color" required>
                            <?php foreach ($modelColours as $row): ?>
                                <option value="<?= e($row['color']) ?>"
                                    data-photo="<?= e($row['image'] ? safe_image($row['image']) : '') ?>"
                                    <?= $selectedColour === $row['color'] ? 'selected' : '' ?>><?= e($row['color']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label><span data-model-label>Upload image</span>
                        <input type="file" name="model_image" accept="image/png,image/webp" required
                            data-image-preview-ready="1">
                    </label>
                    <small>Transparent PNG or WebP · Up to 5 MB · Recommended 1200 × 1800 px</small>
                    <small role="status" data-model-status hidden></small>
                    <button class="btn" type="submit">Save image</button>
                </form>
                <form method="post" data-confirm="Remove the saved New In image for this colour?" hidden>
                    <?php admin_hidden('admin_model_remove', 'inventory', $productId); ?>
                    <input type="hidden" name="model_color">
                    <button type="submit" class="text-button danger">Remove</button>
                </form>
            </div>
        </div>
    <?php endif; ?>
</details>