<?php
if (!$p) {
    echo '<section class="container empty-state"><h1>Product unavailable.</h1><a href="index.php?page=catalog">Explore the collection</a></section>';
    return;
}
$variants = sort_variants_by_colour_and_size(all('SELECT * FROM variants WHERE product_id=? AND active=1 ORDER BY id', [$p['id']]));
$variants = array_values(array_filter($variants, static fn($variant) => in_array($variant['size'], department_size_options($p['department']), true)));
$images = all('SELECT * FROM product_images WHERE product_id=? ORDER BY id', [$p['id']]);
$selected = null;
$colors = [];
foreach ($variants as $variant) {
    $colors[$variant['color']] ??= $variant;
    if ($selected === null && (int) $variant['stock'] > 0)
        $selected = $variant;
}
$selected ??= $variants[0] ?? null;
$requestedVariant = filter_input(INPUT_GET, 'variant', FILTER_VALIDATE_INT);
$requestedColour = is_string($_GET['colour'] ?? null) ? $_GET['colour'] : '';
$variantNotice = '';
if ($requestedVariant || $requestedColour !== '') {
    $matched = null;
    $colourMatch = null;
    foreach ($variants as $variant) {
        if ((int) $variant['stock'] < 1)
            continue;
        if ((int) $variant['id'] === $requestedVariant)
            $matched = $variant;
        if ($variant['color'] === $requestedColour)
            $colourMatch ??= $variant;
    }
    $selected = $matched ?? $colourMatch ?? $selected;
    if ($requestedVariant && !$matched)
        $variantNotice = 'The recommended size or colour is no longer available. Please check the selected options.';
}
$soldOut = $variants && !array_filter($variants, static fn($variant) => (int) $variant['stock'] > 0);
$color = $selected['color'] ?? '';
$sizeLabels = ordered_size_values(array_column($variants, 'size'));
$productRating = review_summary((int) $p['id']);
$saved = isset(wishlist_product_ids()[(int) $p['id']]);
?>
<?php $catalogReturn = navigation_target($_GET['from'] ?? null);
if ($catalogReturn) {
    parse_str(parse_url($catalogReturn, PHP_URL_QUERY) ?? '', $catalogReturnQuery);
    if (($catalogReturnQuery['page'] ?? '') !== 'catalog')
        $catalogReturn = null;
} ?>
<div class="container product-breadcrumb"><a
        href="<?= e($catalogReturn ?? url('catalog')) ?>"><?= $catalogReturn ? 'Back to results' : 'Shop all' ?></a> / <a
        href="<?= e(url('catalog', ['department' => $p['department']])) ?>"><?= e($p['department']) ?></a> / <?= e($p['name']) ?>
</div>
<section class="container product-detail product-editorial" data-product>
    <div class="product-gallery">
        <div class="product-stage <?= $soldOut ? 'is-sold-out' : '' ?>"><img
                src="<?= e(safe_image($selected['image'] ?? 'assets/product-sage.svg')) ?>"
                alt="<?= e($p['name'] . ($color ? ' — ' . $color : '')) ?>" data-main-product-image
                fetchpriority="high"><?php if ($soldOut): ?><span class="product-sold-out">Sold out</span><?php endif; ?>
        </div>
        <div class="product-thumbnails" aria-label="Product photographs">
            <?php foreach ($colors as $name => $variant): ?><button type="button"
                    class="product-thumb <?= $name === $color ? 'is-active' : '' ?>" data-detail-thumb
                    data-gallery-color="<?= e($name) ?>" data-image="<?= e(safe_image($variant['image'])) ?>"
                    data-alt="<?= e($p['name'] . ' — ' . $name) ?>" aria-label="Show <?= e($name) ?> main photograph"
                    aria-pressed="<?= $name === $color ? 'true' : 'false' ?>" <?= $name === $color ? '' : 'hidden' ?>><img
                        src="<?= e(safe_image($variant['image'])) ?>" alt="" loading="lazy"></button><?php endforeach; ?>
            <?php foreach ($images as $image): ?><button type="button" class="product-thumb" data-detail-thumb
                    data-gallery-color="<?= e($image['color']) ?>" data-image="<?= e(safe_image($image['image'])) ?>"
                    data-alt="<?= e($p['name'] . ' — ' . $image['color'] . ' detail') ?>"
                    aria-label="Show <?= e($image['color']) ?> detail photograph" aria-pressed="false"
                    <?= $image['color'] === $color ? '' : 'hidden' ?>><img src="<?= e(safe_image($image['image'])) ?>" alt=""
                        loading="lazy"></button><?php endforeach; ?>
        </div>
    </div>
    <div class="product-info">
        <p class="eyebrow"><?= e($p['department'] . ' / ' . (kids_collection_label($p) ?: $p['category'])) ?></p>
        <h1><?= e($p['name']) ?></h1>
        <div class="product-summary-line">
            <p class="detail-price"><?= money($p['price']) ?></p><a class="product-rating-link"
                href="#reviews"><?php if ((int) $productRating['review_count']): ?><?= number_format((float) $productRating['average_rating'], 1) ?>
                    / 5 · <?= (int) $productRating['review_count'] ?> reviews<?php else: ?>No reviews yet<?php endif; ?></a>
        </div>
        <?php if ($variantNotice): ?>
            <p class="notice info"><?= e($variantNotice) ?></p><?php endif; ?>
        <?php if ($selected): ?>
            <form method="post" class="purchase-form" id="product-purchase"><?= token() ?><input type="hidden" name="action"
                    value="cart_add">
                <fieldset class="product-option">
                    <legend>Colour · <strong data-color-name><?= e($color) ?></strong></legend>
                    <div class="swatches large"><?php foreach ($colors as $name => $variant): ?><button type="button"
                                class="swatch <?= $name === $color ? 'selected' : '' ?>" style="--swatch:<?= e($variant['hex']) ?>"
                                data-product-color="<?= e($name) ?>" aria-label="<?= e($name) ?>"
                                aria-pressed="<?= $name === $color ? 'true' : 'false' ?>"></button><?php endforeach; ?></div>
                </fieldset>
                <label class="product-native-size" data-native-size>Colour / size<select name="variant_id" required
                        data-variant-select><?php foreach ($variants as $variant): ?>
                            <option value="<?= (int) $variant['id'] ?>" data-color="<?= e($variant['color']) ?>"
                                data-size="<?= e($variant['size']) ?>" data-stock="<?= (int) $variant['stock'] ?>"
                                <?= (int) $variant['id'] === (int) $selected['id'] ? 'selected' : '' ?>
                                <?= $variant['stock'] > 0 ? '' : 'disabled' ?>>
                                <?= e($variant['size'] . ' · ' . $variant['color'] . ($variant['stock'] > 0 ? '' : ' · Sold out')) ?></option>
                        <?php endforeach; ?>
                    </select><a class="text-link" href="<?= e(url('help', ['topic' => 'size'])) ?>">Size guide ↗</a></label>
                <div class="product-size-enhancement" data-size-buttons hidden>
                    <div class="product-size-heading"><span>Size · <strong
                                data-size-name><?= e($selected['size']) ?></strong></span><a class="text-link"
                            href="<?= e(url('help', ['topic' => 'size'])) ?>">Size guide ↗</a></div>
                    <div class="product-size-buttons" role="group" aria-label="Choose a size">
                        <?php foreach ($sizeLabels as $size): ?><button type="button" data-product-size="<?= e($size) ?>"
                                aria-pressed="false"><?= e($size) ?></button><?php endforeach; ?></div>
                </div>
                <label class="product-quantity">Quantity<input name="quantity" type="number" value="1" min="1"
                        max="<?= max(1, min(99, (int) $selected['stock'])) ?>" required></label>
                <p class="stock-note" data-stock-note aria-live="polite">
                    <?= $selected['stock'] > 0 ? (int) $selected['stock'] . ' available in this size' : 'This colour / size is currently sold out.' ?>
                </p>
            </form>
        <?php else: ?>
            <p class="notice info">This product has no available variants yet.</p><?php endif; ?>
        <div class="product-actions"><?php if ($selected): ?><button form="product-purchase"
                    class="btn btn-purchase product-add" data-add-button
                    <?= $selected['stock'] > 0 ? '' : 'disabled' ?>><?= $soldOut ? 'Sold out' : 'Add to bag' ?> <span
                        aria-hidden="true">↗</span></button><?php endif; ?>
            <form method="post" class="product-wishlist-form"><?= token() ?><input type="hidden" name="action"
                    value="wishlist"><input type="hidden" name="id" value="<?= (int) $p['id'] ?>"><button
                    class="product-save <?= $saved ? 'is-saved' : '' ?>" data-wishlist-name="<?= e($p['name']) ?>"
                    aria-pressed="<?= $saved ? 'true' : 'false' ?>"
                    aria-label="<?= e(($saved ? 'Remove ' : 'Save ') . $p['name'] . ($saved ? ' from wishlist' : ' to wishlist')) ?>"><?= icon('heart') ?><span
                        class="sr-only"
                        data-wishlist-label><?= $saved ? 'Saved to wishlist' : 'Save to wishlist' ?></span></button></form>
        </div>
        <p class="delivery-note">Malaysia delivery · RM 8<br>Complimentary from RM 200</p>
        <div class="product-details-folds">
            <details>
                <summary>Description</summary>
                <p><?= e($p['description']) ?></p>
            </details>
            <details>
                <summary>Materials & care</summary>
                <p><?= e($p['material']) ?></p>
            </details>
            <details>
                <summary>Delivery & returns</summary>
                <p>Demonstration policy: standard delivery 3–5 working days. Unworn pieces may be returned within 14
                    days. No real dispatch or payment occurs.</p>
            </details>
        </div>
    </div>
</section>
<?php require __DIR__ . '/product-reviews.php'; ?>
<section class="container section">
    <div class="section-heading">
        <h2>A little more your style.</h2>
    </div>
    <div class="product-grid">
        <?php foreach (all('SELECT p.*,c.department FROM products p JOIN categories c ON c.id=p.category_id WHERE p.active=1 AND c.department=? AND p.id<>? ORDER BY (p.category_id=?) DESC,p.id DESC LIMIT 4', [$p['department'], $p['id'], $p['category_id']]) as $related)
            product_card($related); ?>
    </div>
</section>