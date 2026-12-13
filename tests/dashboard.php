<?php
require dirname(__DIR__) . '/app/dashboard-rules.php';
$checks = 0;
function dcheck(bool $ok, string $message): void
{
    global $checks;
    if (!$ok)
        throw new RuntimeException($message);
    $checks++;
}
$now = new DateTimeImmutable('2026-12-01 10:00:00', new DateTimeZone('Asia/Kuala_Lumpur'));
$p = dashboard_period('7', $now);
dcheck(count($p['buckets']) === 7, '7 dates');
dcheck($p['start'] === '2026-11-25 00:00:00' && $p['end'] === '2026-12-02 00:00:00', 'inclusive today, exclusive tomorrow');
$p = dashboard_period('30', $now);
dcheck(count($p['buckets']) === 30, '30 dates');
dcheck($p['start'] === '2026-11-02 00:00:00', 'month boundary');
$p = dashboard_period('year', $now);
dcheck(count($p['buckets']) === 12 && $p['buckets'][11]['key'] === '2026-12', 'year buckets');
dcheck(count(dashboard_period('year', $now->setDate(2026, 1, 1))['buckets']) === 1, 'no future months');
dcheck(dashboard_period(['bad'], $now)['range'] === '30', 'invalid range');
$p = dashboard_period('7', new DateTimeImmutable('2024-03-01 10:00:00', new DateTimeZone('Asia/Kuala_Lumpur')));
dcheck(in_array('2024-02-29', array_column($p['buckets'], 'key'), true), 'leap day');
$series = dashboard_series($p['buckets'], [['bucket' => '2024-02-29', 'amount' => '129.90']]);
dcheck(array_sum(array_column($series, 'cents')) === 12990, 'money precision');
dcheck(count(array_filter($series, fn($r) => $r['cents'] === 0)) === 6, 'missing dates zero');
$plot = dashboard_plot($series);
dcheck(count($plot['points']) === 7, 'plotted points');
dcheck($plot['ceiling'] >= 12990, 'scale contains max');
dcheck(min(array_column($plot['points'], 'y')) >= 44 && max(array_column($plot['points'], 'y')) <= 228, 'points within chart');
$empty = dashboard_plot([]);
dcheck($empty['line'] === '' && $empty['ceiling'] > 0, 'empty plot');
$source = file_get_contents(dirname(__DIR__) . '/app/admin-dashboard.php');
dcheck(str_contains($source, "payment_status IN ('Paid','Simulated paid')") && str_contains($source, "status NOT IN ('Cancelled','Expired','PaymentFailed')"), 'test payment inclusion and exclusions');
dcheck(str_contains($source, 'data-dash-slider') && str_contains($source, 'View sales data'), 'accessible chart alternatives');
echo "$checks dashboard checks passed.\n";
