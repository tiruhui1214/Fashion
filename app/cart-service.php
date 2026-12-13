<?php
declare(strict_types=1);
require_once __DIR__ . '/validation.php';
require_once __DIR__ . '/feature-rules.php';
function cart_variant_options(array $rows): array
{
    $ids = array_values(array_unique(array_map('intval', array_column($rows, 'product_id'))));
    if (!$ids)
        return [];
    $departments = array_column($rows, 'department', 'product_id');
    $out = [];
    foreach (all('SELECT id,product_id,color,size,stock,active FROM variants WHERE product_id IN (' . implode(',', array_fill(0, count($ids), '?')) . ') ORDER BY product_id,color,id', $ids) as $v) {
        if (in_array($v['size'], department_size_options($departments[$v['product_id']] ?? ''), true))
            $out[(int) $v['product_id']][] = $v;
    }
    foreach ($out as $id => $variants)
        $out[$id] = sort_variants_by_colour_and_size($variants);
    return $out;
}
function cart_change_variant(int $uid, int $id, int $target, int $quantity, int $original, int $originalQuantity): array
{
    if (min($uid, $id, $target, $original, $originalQuantity, $quantity) < 1 || $quantity > 99)
        throw new FormValidationException('Choose a quantity from 1 to 99.', ['quantity' => 'Choose a quantity from 1 to 99.'], $id);
    db()->beginTransaction();
    try {
        $account = one('SELECT active FROM users WHERE id=? FOR UPDATE', [$uid]);
        if (!$account || !$account['active'])
            throw new RuntimeException('Account is inactive.');
        stripe_guard_cart($uid, $id, $target);
        $source = one('SELECT * FROM cart_items WHERE id=? AND user_id=?', [$id, $uid]);
        if (!$source)
            throw new RuntimeException('This bag item has changed. Reopen your bag to check it.');
        if ((int) $source['variant_id'] !== $original || (int) $source['quantity'] !== $originalQuantity) {
            if ((int) $source['variant_id'] === $target && (int) $source['quantity'] === $quantity) {
                db()->commit();
                return ['item_id' => $id, 'quantity' => $quantity, 'merged' => false];
            }
            throw new RuntimeException('This bag item was changed elsewhere. Reopen the editor before saving.');
        }
        $ids = [(int) $source['variant_id'], $target];
        sort($ids);
        $variants = [];
        foreach (all('SELECT v.*,p.active product_active,c.department FROM variants v JOIN products p ON p.id=v.product_id JOIN categories c ON c.id=p.category_id WHERE v.id IN (?,?) ORDER BY v.id FOR UPDATE', $ids) as $v)
            $variants[(int) $v['id']] = $v;
        $from = $variants[(int) $source['variant_id']] ?? null;
        $to = $variants[$target] ?? null;
        if (!$from || !$to || (int) $from['product_id'] !== (int) $to['product_id'])
            throw new FormValidationException('Choose a colour and size from this product.', ['size' => 'Choose a size from this product.'], $id);
        if (!$to['active'] || !$to['product_active'] || !in_array($to['size'], department_size_options($to['department'] ?? ''), true))
            throw new FormValidationException('This colour or size is unavailable.', ['size' => 'Choose an available colour and size.'], $id);
        $other = one('SELECT * FROM cart_items WHERE user_id=? AND variant_id=? AND id<>? FOR UPDATE', [$uid, $target, $id]);
        $total = $quantity + (int) ($other['quantity'] ?? 0);
        if ($total > 99 || $total > (int) $to['stock']) {
            $message = 'Only ' . min(99, (int) $to['stock']) . ' available for ' . $to['color'] . ' / ' . $to['size'] . '.' . ($other ? ' Your bag already contains ' . (int) $other['quantity'] . ' of this variant.' : '');
            throw new FormValidationException($message, ['quantity' => $message], $id);
        }
        if ($other) {
            query('UPDATE cart_items SET quantity=?,is_selected=? WHERE id=? AND user_id=?', [$total, (int) ($source['is_selected'] || $other['is_selected']), (int) $other['id'], $uid]);
            query('DELETE FROM cart_items WHERE id=? AND user_id=?', [$id, $uid]);
            $resultId = (int) $other['id'];
        } else {
            query('UPDATE cart_items SET variant_id=?,quantity=? WHERE id=? AND user_id=?', [$target, $quantity, $id, $uid]);
            $resultId = $id;
        }
        db()->commit();
        return ['item_id' => $resultId, 'quantity' => $total, 'merged' => (bool) $other];
    } catch (Throwable $e) {
        if (db()->inTransaction())
            db()->rollBack();
        throw $e;
    }
}

// Resolve the two visible choices within an owned cart product; mutation rechecks stock under locks.
function cart_variant_from_choices(int $uid, int $itemId, string $colour, string $size): int
{
    $v = one('SELECT v.id FROM cart_items c JOIN variants source ON source.id=c.variant_id JOIN variants v ON v.product_id=source.product_id WHERE c.id=? AND c.user_id=? AND v.color=? AND v.size=? AND v.active=1 AND v.stock>0', [$itemId, $uid, $colour, $size]);
    if (!$v)
        throw new FormValidationException('This colour and size combination is unavailable. Choose another size.', ['color' => 'Check the selected colour.', 'size' => 'Choose an available size for this colour.'], $itemId);
    return (int) $v['id'];
}
