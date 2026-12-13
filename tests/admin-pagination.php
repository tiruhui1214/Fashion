<?php
require dirname(__DIR__) . '/app/admin-pagination.php';
$checks = 0;
foreach ([[0, 1, 1, 0], [45, 1, 1, 0], [45, 2, 2, 20], [45, 3, 3, 40], [45, 99, 3, 40], [45, -1, 1, 0], [45, 'bad', 1, 0], [45, [], 1, 0], [45, '2', 2, 20]] as [$total, $request, $page, $offset]) {
    $r = admin_page_window($total, $request);
    if ($r['page'] !== $page || $r['offset'] !== $offset || $r['size'] !== 20)
        throw new RuntimeException('Page window failed');
    $checks++;
}
if (admin_page_window(1000000, 50000)['offset'] !== 999980)
    throw new RuntimeException('Large catalogue page failed');
$checks++;
echo "$checks pagination checks passed.\n";
