<?php
declare(strict_types=1);

const ENTITY_KEYS = [
    'users' => ['user_id', 'U'],
    'addresses' => ['address_id', 'A'],
    'categories' => ['category_id', 'CAT'],
    'products' => ['product_id', 'P'],
    'variants' => ['variant_id', 'V'],
    'product_images' => ['product_image_id', 'IMG'],
    'banners' => ['banner_id', 'B'],
    'cart_items' => ['cart_item_id', 'CI'],
    'promotions' => ['promotion_id', 'PR'],
    'orders' => ['order_id', 'O'],
    'order_items' => ['order_item_id', 'OI'],
    'reviews' => ['review_id', 'R'],
    'payments' => ['payment_id', 'PAY'],
    'order_status_history' => ['status_history_id', 'SH'],
    'contact_enquiries' => ['enquiry_id', 'ENQ'],
];

function entity_key(string $table, int $number): string
{
    if (!isset(ENTITY_KEYS[$table]) || $number < 1 || $number > 4294967295) {
        throw new InvalidArgumentException('Invalid entity or ID range.');
    }
    return ENTITY_KEYS[$table][1] . str_pad((string) $number, 3, '0', STR_PAD_LEFT);
}

function entity_number(string $table, string $key): int
{
    $prefix = ENTITY_KEYS[$table][1] ?? throw new InvalidArgumentException('Unknown entity.');
    $number = (int) substr($key, strlen($prefix));
    if (entity_key($table, $number) !== $key)
        throw new InvalidArgumentException('Invalid entity key.');
    return $number;
}

// Allocate on the same connection and transaction as the insert.
function allocate_entity_key(PDO $db, string $table): string
{
    if (!$db->inTransaction() || !isset(ENTITY_KEYS[$table]))
        throw new LogicException('Missing transaction or invalid entity.');
    $stmt = $db->prepare('SELECT last_number FROM id_sequences WHERE entity=? FOR UPDATE');
    $stmt->execute([$table]);
    $last = $stmt->fetchColumn();
    if ($last === false)
        throw new LogicException('Missing entity sequence.');
    $key = entity_key($table, (int) $last + 1);
    $db->prepare('UPDATE id_sequences SET last_number=last_number+1 WHERE entity=?')->execute([$table]);
    return $key;
}
