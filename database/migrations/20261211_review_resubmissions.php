<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }

try {
    $root = dirname(__DIR__, 2);
    $config = require is_file($root.'/config.local.php') ? $root.'/config.local.php' : $root.'/config.example.php';
    $pdo = new PDO("mysql:host={$config['host']};port={$config['port']};dbname={$config['database']};charset=utf8mb4",
        $config['username'], $config['password'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 15]);
    $indexes = $pdo->query("SELECT INDEX_NAME, GROUP_CONCAT(COLUMN_NAME ORDER BY SEQ_IN_INDEX) columns_in_index
        FROM information_schema.STATISTICS
        WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='reviews' AND NON_UNIQUE=0
        GROUP BY INDEX_NAME")->fetchAll(PDO::FETCH_KEY_PAIR);
    if (($indexes['reviews_one_active'] ?? '') !== 'user_id,product_id,active_review') {
        $pdo->exec('ALTER TABLE reviews
            ADD COLUMN active_review TINYINT GENERATED ALWAYS AS (IF(customer_deleted=0,1,NULL)) STORED,
            ADD UNIQUE KEY reviews_one_active (user_id,product_id,active_review)');
    }
    foreach ($indexes as $name => $columns) {
        if ($columns === 'user_id,product_id') {
            $pdo->exec('ALTER TABLE reviews DROP INDEX `'.str_replace('`','``',$name).'`');
        }
    }
    echo "Review resubmissions ready. Existing reviews preserved.\n";
} catch (Throwable $error) {
    fwrite(STDERR, "Review resubmissions migration failed. Check the database connection and ALTER permission.\n");
    exit(1);
}
