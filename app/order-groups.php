<?php
function customer_order_groups(): array
{
    return ['all' => ['All', []], 'pending' => ['To pay', ['PendingPayment']], 'progress' => ['In progress', ['Confirmed', 'Processing', 'Shipped']], 'completed' => ['Completed', ['Completed']], 'cancelled' => ['Cancelled', ['Cancelled', 'Expired', 'PaymentFailed']]];
}
function customer_order_group(mixed $value): string
{
    return is_string($value) && array_key_exists($value, customer_order_groups()) ? $value : 'all';
}

function customer_order_labels(array $orders): array
{
    if (!$orders)
        return [];

    $orderIds = array_column($orders, 'id');
    $placeholders = implode(',', array_fill(0, count($orderIds), '?'));
    $items = all(
        "SELECT first_item.order_id, first_item.name, counts.item_count
         FROM (
             SELECT order_id, MIN(id) first_id, COUNT(*) item_count
             FROM order_items WHERE order_id IN ($placeholders) GROUP BY order_id
         ) counts JOIN order_items first_item ON first_item.id=counts.first_id",
        $orderIds
    );
    $labels = [];
    foreach ($items as $item) {
        $more = (int) $item['item_count'] - 1;
        $labels[$item['order_id']] = $item['name'] . ($more > 0 ? ' + ' . $more . ($more === 1 ? ' more item' : ' more items') : '');
    }
    return $labels;
}
