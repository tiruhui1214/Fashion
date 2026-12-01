<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require dirname(__DIR__) . '/bootstrap.php';
session_write_close();
try {
    if (!stripe_enabled() || !stripe_schema_ready())
        throw new RuntimeException('configuration');
    $lock = fopen(sys_get_temp_dir() . '/hifive-payments-' . hash('sha256', ROOT) . '.lock', 'c');
    if (!$lock || !flock($lock, LOCK_EX | LOCK_NB)) {
        echo "Another reconciliation is running.\n";
        exit;
    }
    $pending = all("SELECT id FROM orders WHERE payment_provider='stripe' AND status='PendingPayment' AND (reserved_until<=? OR stripe_session_id IS NULL) ORDER BY reserved_until,id LIMIT 50", [date('Y-m-d H:i:s')]);
    $failed = 0;
    foreach ($pending as $order) {
        try {
            stripe_reconcile_order((int) $order['id']);
        } catch (Throwable $e) {
            $failed++;
            fwrite(STDERR, 'Order ' . (int) $order['id'] . " needs another reconciliation attempt.\n");
        }
    }
    echo count($pending) . ' pending order(s) checked; ' . $failed . " unresolved.\n";
    exit($failed ? 1 : 0);
} catch (Throwable $e) {
    fwrite(STDERR, "Test payment reconciliation unavailable. Check the payment migration and private configuration.\n");
    exit(1);
}
