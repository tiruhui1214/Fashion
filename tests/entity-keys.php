<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli')
    exit;
require dirname(__DIR__) . '/app/entity-keys.php';
foreach (ENTITY_KEYS as $table => [$pk, $prefix]) {
    foreach ([1, 9, 10, 999, 1000, 4294967295] as $n) {
        if (entity_number($table, entity_key($table, $n)) !== $n)
            throw new RuntimeException('Round-trip failed');
    }
}
foreach (['P1', 'P000', 'P0001', 'P001x', 'U001', 'P4294967296'] as $bad) {
    try {
        entity_number('products', $bad);
    } catch (InvalidArgumentException) {
        continue;
    }
    throw new RuntimeException('Invalid ID accepted');
}
echo "96 ID format checks passed.\n";
if (($argv[1] ?? '') !== '--local-preview')
    exit;
$db = new PDO('mysql:host=127.0.0.1;port=3306;dbname=hifive_id_preview', 'root', getenv('HIFIVE_LOCAL_DB_PASSWORD') ?: '');
$db->beginTransaction();
try {
    foreach (ENTITY_KEYS as $table => [$pk, $prefix]) {
        $key = allocate_entity_key($db, $table);
        if (entity_number($table, $key) + 1 !== entity_number($table, allocate_entity_key($db, $table)))
            throw new RuntimeException('Sequence mismatch');
        $s = $db->prepare("SELECT COUNT(*) FROM $table WHERE $pk=?");
        $s->execute([$key]);
        if ($s->fetchColumn())
            throw new RuntimeException('Duplicate ID');
    }
} finally {
    $db->rollBack();
}
echo "15 local sequences verified and rolled back.\n";
