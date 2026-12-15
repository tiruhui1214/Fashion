<?php
function admin_csv(string $name, array $headings, PDOStatement $rows, array $entityColumns = []): void
{
    header('Content-Type: text/csv; charset=UTF-8');
    header('Cache-Control: private, no-store');
    header('Content-Disposition: attachment; filename="hifive-' . $name . '.csv"');
    $output = fopen('php://output', 'w');
    fwrite($output, "\xEF\xBB\xBF");
    fputcsv($output, $headings, ',', '"', '');
    while ($row = $rows->fetch(PDO::FETCH_NUM)) {
        if (db() instanceof EntityStore) {
            foreach ($entityColumns as $column => $entity) {
                if ($row[$column] !== null)
                    $row[$column] = entity_key($entity, (int) $row[$column]);
            }
        }
        $safe = array_map(static fn($value) => is_string($value) && preg_match('/^[\x00-\x20]*[=+@-]|^[\t\r\n]/', $value) ? "'" . $value : $value, $row);
        fputcsv($output, $safe, ',', '"', '');
    }
    fclose($output);
}
