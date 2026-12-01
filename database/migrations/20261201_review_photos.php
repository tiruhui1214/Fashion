<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }

try {
    $root = dirname(__DIR__, 2);
    $config = require is_file($root.'/config.local.php') ? $root.'/config.local.php' : $root.'/config.example.php';
    $pdo = new PDO("mysql:host={$config['host']};port={$config['port']};dbname={$config['database']};charset=utf8mb4",
        $config['username'], $config['password'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 15]);
    $pdo->exec(file_get_contents(dirname(__DIR__).'/review-photos.sql'));
    echo "Review photos table ready. Existing reviews preserved.\n";
} catch (Throwable $error) {
    fwrite(STDERR, "Review photos migration failed. Check the database connection, reviews table and CREATE permission.\n");
    exit(1);
}
