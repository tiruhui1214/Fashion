<?php
require_once __DIR__ . '/feature-rules.php';
foreach ($allRows as $r):
  $itemLocked = isset($lockedCartItems[$r['id']]);
  $available = (bool) $r['active'] && (int) $r['stock'] > 0;
  $itemUnavailable = !$available || (int) $r['quantity'] > (int) $r['stock']; ?>
  <article class="bag-item <?= $itemLocked ? 'bag-item-locked' : '' ?>" data-cart-item="<?= (int) $r['id'] ?>">
    <?php if (!$itemLocked): ?><label class="bag-item-check"><input type="checkbox" name="selected[]"
          form="<?= e($cartSelectionId) ?>" value="<?= (int) $r['id'] ?>" <?= $r['is_selected'] ? 'checked' : '' ?>
          <?= $isDrawer ? 'data-drawer-selected' : 'data-cart-selected' ?>
          aria-label="<?= e('Select ' . $r['name'] . ' / ' . $r['color'] . ' / ' . $r['size']) ?>"><span class="sr-only">Select
          item</span></label><?php endif; ?>
    <a class="bag-item-photo" href="<?= e(url('product', ['id' => $r['product_id']])) ?>"><img
        src="<?= e(safe_image($r['image'])) ?>" alt="<?= e($r['name']) ?>" width="80" height="108"></a>
    <div class="bag-item-info">
      <div class="bag-item-heading"><a
          href="<?= e(url('product', ['id' => $r['product_id']])) ?>"><?= e($r['name']) ?></a><strong><?= money((float) $r['price'] * (int) $r['quantity']) ?></strong>
      </div>
      <p><?= e($r['color'] . ' / ' . $r['size']) ?></p>
      <p><?= money($r['price']) ?> each</p>
      <?php if ($itemLocked): ?>
        <p>Pending payment · Quantity: <?= (int) $r['quantity'] ?></p><?php else: ?>
        <?php if ($itemUnavailable): ?>
          <p class="error-text">
            <?= $r['size'] === 'Size unavailable' ? 'Choose an available size or remove this item.' : ($available ? 'Only ' . (int) $r['stock'] . ' available. Reduce the quantity or unselect this item.' : 'Out of stock. Remove or unselect this item to continue.') ?>
          </p><?php else: ?><?php if ((int) $r['stock'] <= max(0, (int) ($r['minimum_stock_level'] ?? 0))): ?>
            <p class="stock-warning">Only <?= (int) $r['stock'] ?> left</p><?php else: ?>
            <p class="bag-stock">In stock</p><?php endif; ?><?php endif; ?>
        <details class="bag-edit">
          <summary>Edit colour / size</summary>
          <form method="post" action="<?= e(url('cart')) ?>" class="bag-edit-form"><?= token() ?><input type="hidden"
              name="action" value="cart_variant_edit"><input type="hidden" name="id" value="<?= (int) $r['id'] ?>"><input
              type="hidden" name="original_variant_id" value="<?= (int) $r['variant_id'] ?>"><input type="hidden"
              name="original_quantity"
              value="<?= (int) $r['quantity'] ?>"><?php $editVariants = $variantOptions[(int) $r['product_id']] ?? [];
              $editColours = [];
              $editSizes = [];
              foreach ($editVariants as $v) {
                $colour = (string) $v['color'];
                $size = (string) $v['size'];
                $buyable = (bool) $v['active'] && (int) $v['stock'] > 0;
                $editColours[$colour] = ($editColours[$colour] ?? false) || $buyable;
                $editSizes[$size] ??= [];
                if ($buyable)
                  $editSizes[$size][] = $colour;
              } ?>
            <label>Colour<select name="color" data-bag-colour required>
                <option value="">Choose colour</option><?php foreach ($editColours as $colour => $buyable): ?>
                  <option value="<?= e($colour) ?>" <?= $colour === $r['color'] ? 'selected' : '' ?>       <?= $buyable ? '' : 'disabled' ?>>
                    <?= e($colour . ($buyable ? '' : ' · Unavailable')) ?></option><?php endforeach; ?>
              </select></label>
            <?php $editSizes = array_replace(array_fill_keys(ordered_size_values(array_keys($editSizes)), []), $editSizes); ?><label>Size<select
                name="size" data-bag-size required>
                <option value="">Choose size</option><?php foreach ($editSizes as $size => $colours): ?>
                  <option value="<?= e($size) ?>" data-colours="<?= e(json_encode($colours, JSON_THROW_ON_ERROR)) ?>"
                    <?= $size === $r['size'] ? 'selected' : '' ?>       <?= count($colours) ? '' : 'disabled' ?>><?= e($size) ?></option>
                <?php endforeach; ?>
              </select></label>
            <label>Quantity<input type="number" name="quantity" min="1" max="99" value="<?= (int) $r['quantity'] ?>"
                required></label><button class="bag-update">Save changes</button>
          </form>
        </details>
        <div class="bag-item-actions">
          <form method="post" action="<?= e(url('cart')) ?>" class="bag-quantity" data-auto-quantity><?= token() ?><input
              type="hidden" name="action" value="cart_update"><input type="hidden" name="id"
              value="<?= (int) $r['id'] ?>"><label><span>Quantity</span><input type="number" name="quantity" min="1"
                max="<?= max(1, min(99, (int) $r['stock'])) ?>" value="<?= (int) $r['quantity'] ?>"
                data-saved-quantity="<?= (int) $r['quantity'] ?>" required
                aria-label="<?= e('Quantity for ' . $r['name']) ?>"></label><button type="submit"
              class="bag-update">Update</button></form>
          <form method="post" action="<?= e(url('cart')) ?>" class="bag-remove-form"
            data-confirm="Remove this item from your bag?"><?= token() ?><input type="hidden" name="action"
              value="cart_delete"><input type="hidden" name="id" value="<?= (int) $r['id'] ?>"><button
              class="bag-remove danger">Remove</button></form>
        </div>
      <?php endif; ?>
    </div>
  </article>
<?php endforeach; ?>