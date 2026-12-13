<?php
declare(strict_types=1);
$path = __DIR__ . '/../app/search-service.php';
if (!is_file($path)) {
    fwrite(STDERR, "FAIL: search service missing\n");
    exit(1);
}
require $path;
function check($value, string $label): void
{
    if (!$value)
        throw new RuntimeException($label);
}
check(search_term(['bad']) === '', 'Reject non-scalar input');
check(search_term('  linen  ') === 'linen', 'Trim query');
check(strlen(search_term(str_repeat('a', 120))) === 100, 'Bound query length');
[$sql, $params] = search_query('x%_!', 99);
check(count($params) === 7, 'Search seven real catalog fields');
check($params[0] === '%x!%!_!!%', 'Treat wildcard characters literally');
check(strpos($sql, 'LIMIT 8') !== false, 'Bound suggestions');
check(strpos($sql, 'v.stock>0') !== false && strpos($sql, 'p.active=1') !== false, 'Only available products');
check(strpos($sql, 'x%_!') === false, 'Keep input outside SQL');
check(search_suggestions('a') === [], 'Short queries never access database');
echo "PASS search validation, parameterized query, stock constraints and limits\n";
