<?php
declare(strict_types=1);
// Never execute this upgrade from a web request.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
try {
    $root = dirname(__DIR__, 2);
    $c = require is_file($root . '/config.local.php') ? $root . '/config.local.php' : $root . '/config.example.php';
    $pdo = new PDO("mysql:host={$c['host']};port={$c['port']};dbname={$c['database']};charset=utf8mb4", $c['username'], $c['password'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES => false]);
    $one = static function (string $sql, array $params = []) use ($pdo): ?array {
        $statement = $pdo->prepare($sql);
        $statement->execute($params);
        return $statement->fetch() ?: null;
    };
    // Prerequisites only: never invoke feature migrations, which backfill payments.
    foreach (['orders', 'payments', 'settings', 'cart_items', 'variants', 'order_status_history', 'promotions'] as $table) {
        if (!$one('SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=?', [$table])) {
            throw new RuntimeException('Required feature schema is missing.');
        }
    }
    if (($one("SELECT setting_value FROM settings WHERE setting_key='features_version'")['setting_value'] ?? '') !== '20261120') {
        throw new RuntimeException('Required feature schema version is missing.');
    }
    // MySQL DDL commits implicitly; every operation is safe to rerun after interruption.
    foreach (require dirname(__DIR__) . '/payment-schema.php' as $column => $definition) {
        if (!$one("SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='orders' AND COLUMN_NAME=?", [$column])) {
            $pdo->exec("ALTER TABLE orders ADD COLUMN `$column` $definition");
        }
    }
    $pdo->exec("ALTER TABLE orders MODIFY COLUMN status VARCHAR(40) NOT NULL DEFAULT 'Confirmed', MODIFY COLUMN payment_status VARCHAR(40) NOT NULL DEFAULT 'Simulated paid'");
    $pdo->exec('ALTER TABLE payments MODIFY COLUMN payment_reference VARCHAR(255) NOT NULL, MODIFY COLUMN paid_at DATETIME DEFAULT NULL');
    // Check a single-column unique index, independent of its existing name.
    if (!$one("SELECT INDEX_NAME FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='orders' AND NON_UNIQUE=0 GROUP BY INDEX_NAME HAVING COUNT(*)=1 AND MAX(COLUMN_NAME)='stripe_session_id'")) {
        $pdo->exec('ALTER TABLE orders ADD UNIQUE KEY orders_stripe_session_unique (stripe_session_id)');
    }
    foreach (explode(';', file_get_contents(dirname(__DIR__) . '/payment-tables.sql')) as $sql) {
        if (trim($sql) !== '') {
            $pdo->exec($sql);
        }
    }
    // Publish readiness only after every schema operation succeeds.
    $pdo->exec("INSERT INTO settings(setting_key,setting_value) VALUES('payments_version','20261201') ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)");
    echo "Payment schema upgrade complete.\n";
} catch (Throwable $error) {
    fwrite(STDERR, "Payment schema upgrade failed. Check the prerequisite feature schema and database configuration, then rerun.\n");
    exit(1);
}
