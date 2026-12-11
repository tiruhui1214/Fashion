<?php
declare(strict_types=1);
// Pure schema contract checks: no bootstrap, configuration, or database access.
$root = dirname(__DIR__);
$schema = file_get_contents($root.'/database/schema.sql');
$tables = file_get_contents($root.'/database/payment-tables.sql');
$schema = str_replace(["\r\n", "\r"], "\n", $schema);
$tables = str_replace(["\r\n", "\r"], "\n", $tables);
$migration = file_get_contents($root.'/database/migrations/20261201_payments.php');
$columns = require $root.'/database/payment-schema.php';
$count = 0;
$check = static function (bool $condition, string $message) use (&$count): void {
    if (!$condition) {
        throw new RuntimeException($message);
    }
    ++$count;
};
$check(array_keys($columns) === ['payment_provider', 'stripe_session_id', 'stripe_payment_intent', 'reserved_until', 'stock_reserved', 'paid_at'], 'Order column contract changed');
preg_match('/CREATE TABLE IF NOT EXISTS orders \((.*?)\) ENGINE=InnoDB;/s', $schema, $match);
$orders = $match[1] ?? '';
foreach ($columns as $column => $definition) {
    $check(str_contains($orders, $column.' '.$definition.','), 'Fresh schema missing metadata column '.$column);
}
$check(str_contains($schema, $tables), 'Fresh schema differs from shared Stripe tables');
$check(str_contains($orders, "status VARCHAR(40) NOT NULL DEFAULT 'Confirmed'"), 'Legacy order status default changed');
$check(str_contains($orders, "payment_status VARCHAR(40) NOT NULL DEFAULT 'Simulated paid'"), 'Legacy payment default changed');
$check(str_contains($orders, 'UNIQUE KEY orders_stripe_session_unique (stripe_session_id)'), 'Session uniqueness missing');
preg_match('/CREATE TABLE IF NOT EXISTS payments \((.*?)\) ENGINE=InnoDB;/s', $schema, $match);
$check(str_contains($match[1] ?? '', 'payment_reference VARCHAR(255) NOT NULL UNIQUE'), 'Payment reference compatibility missing');
$check(str_contains($match[1] ?? '', 'paid_at DATETIME DEFAULT NULL'), 'Unpaid payment rows unsupported');
$check(!preg_match('/FOREIGN KEY\s*\((cart_item_id|variant_id)\)/i', $tables), 'Snapshot must survive cart and variant deletion');
$check(str_contains($tables, 'PRIMARY KEY(order_id,cart_item_id)'), 'Snapshot key changed');
$check(str_contains($tables, 'ON DELETE SET NULL'), 'Event order retention missing');
$check(str_contains($migration, "PHP_SAPI !== 'cli'") && strpos($migration, "PHP_SAPI !== 'cli'") < strpos($migration, 'config.local.php'), 'CLI guard must precede configuration');
$check(!preg_match('/require[^;]*20261120_|INSERT INTO payments|DELETE FROM|DROP TABLE|TRUNCATE|getMessage\(/i', $migration), 'Migration contains destructive/backfill operations or sensitive diagnostics');
$check(str_contains($migration, 'NON_UNIQUE=0 GROUP BY INDEX_NAME HAVING COUNT(*)=1'), 'Unique index detection must reject composite indexes');
$check(strpos($migration, "VALUES('payments_version','20261201')") > strpos($migration, '/payment-tables.sql'), 'Readiness marker published before tables');
$check(str_contains($schema, "VALUES('payments_version','20261201')"), 'Fresh readiness marker missing');
echo "Payment schema: $count checks passed (no database access).\n";
