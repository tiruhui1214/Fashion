<?php
declare(strict_types=1);

function test_receipt_available(array $order): bool {
    if (!in_array($order['status'], ['Confirmed', 'Processing', 'Shipped', 'Completed'], true)) {
        return false;
    }
    $paidStatus = ($order['payment_provider'] ?? '') === 'stripe' ? 'Paid' : 'Simulated paid';
    return $order['payment_status'] === $paidStatus;
}
