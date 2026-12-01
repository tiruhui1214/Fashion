<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
if (!in_array('--apply', $argv, true)) {
    echo "Adds 9 labelled [TEST] products and 54 variants to the configured database. Run with --apply. Existing products are never overwritten.\n";
    exit;
}
require dirname(__DIR__) . '/bootstrap.php';
session_write_close();
require dirname(__DIR__) . '/recommendation-demo.php';
try {
    $pdo = db();
    $lock = $pdo->query("SELECT GET_LOCK('hifive_recommendation_demo_seed',10)")->fetchColumn();
    if ((int) $lock !== 1)
        throw new RuntimeException('Another demo seed is running. Try again later.');
    try {
        $result = seed_recommendation_demo($pdo);
    } finally {
        $pdo->query("SELECT RELEASE_LOCK('hifive_recommendation_demo_seed')");
    }
    echo json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) . "\n";
} catch (Throwable $e) {
    fwrite(STDERR, "Demo products could not be added. No private configuration is displayed. Check database availability, permissions and schema.\n");
    exit(1);
}
