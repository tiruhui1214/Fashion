<?php
// Shared context links use existing routes; no duplicate product/image storage.
function admin_product_navigation(array $product, string $active): void
{
    $id = (int) $product['id'];
    $details = url('admin', product_details_params($id));
    $inventory = url('admin', inventory_params($id, ['list_page' => max(1, (int) scalar_value($_GET, $active === 'inventory' ? 'list_page' : 'variant_page', '1'))]));
    $standalone = $active === 'inventory' && product_context()['source'] === 'inventory';
    $pickerRoot = $standalone && !isset($_GET['edit']) && !isset($_GET['restock']) && !isset($_GET['gallery_edit']);
    $back = $standalone ? $inventory : url('admin', product_back_params($id));
    ?>
    <section class="admin-workspace-context" aria-label="Product workspace">
        <?php if (!$pickerRoot): ?><a class="text-link admin-back-link" href="<?= e($back) ?>" aria-label="Back">←
                Back</a><?php endif; ?>
        <p class="admin-workspace-title"><?= e($product['name']) ?></p>
        <nav class="admin-workspace-tabs" aria-label="Product management">
            <a href="<?= e($details) ?>" <?= $active === 'details' ? 'aria-current="page"' : '' ?>>Details</a>
            <a href="<?= e($inventory) ?>" <?= $active === 'inventory' ? 'aria-current="page"' : '' ?>>Colours, images & stock</a>
        </nav>
    </section>
    <?php
}
function admin_website_navigation(string $section): void
{
    $tabs = ['content' => 'Homepage', 'catalog' => 'Category banners', 'signin-image' => 'Sign-in image', 'settings' => 'Brand & contact'];
    if (!isset($tabs[$section]))
        return;
    ?>
    <nav class="admin-workspace-tabs admin-website-tabs" aria-label="Website content">
        <?php foreach ($tabs as $key => $label): ?><a href="<?= e(url('admin', ['section' => $key])) ?>"
                <?= $section === $key ? 'aria-current="page"' : '' ?>><?= e($label) ?></a><?php endforeach; ?>
    </nav>
    <?php
}
