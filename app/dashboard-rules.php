<?php
declare(strict_types=1);
function dashboard_period(mixed $range, ?DateTimeImmutable $now = null): array
{
    $now = ($now ?? new DateTimeImmutable('now', new DateTimeZone('Asia/Kuala_Lumpur')))->setTimezone(new DateTimeZone('Asia/Kuala_Lumpur'));
    $range = is_string($range) && in_array($range, ['7', '30', 'year'], true) ? $range : '30';
    $today = $now->setTime(0, 0);
    $end = $today->modify('+1 day');
    $start = $range === 'year' ? $today->setDate((int) $today->format('Y'), 1, 1) : $today->modify('-' . ((int) $range - 1) . ' days');
    $buckets = [];
    for ($date = $start; $date < $end; $date = $date->modify($range === 'year' ? '+1 month' : '+1 day'))
        $buckets[] = ['key' => $date->format($range === 'year' ? 'Y-m' : 'Y-m-d'), 'label' => $date->format($range === 'year' ? 'M Y' : 'd M Y'), 'short' => $date->format($range === 'year' ? 'M' : 'd M'), 'cents' => 0];
    return ['range' => $range, 'start' => $start->format('Y-m-d H:i:s'), 'end' => $end->format('Y-m-d H:i:s'), 'label' => $range === 'year' ? 'Year to date' : ('Last ' . $range . ' days'), 'dates' => $start->format('d M') . ' – ' . $today->format('d M Y'), 'monthly' => $range === 'year', 'buckets' => $buckets];
}
function dashboard_series(array $buckets, array $rows): array
{
    $values = [];
    foreach ($rows as $row)
        $values[(string) $row['bucket']] = (int) round((float) $row['amount'] * 100);
    foreach ($buckets as &$bucket)
        $bucket['cents'] = $values[$bucket['key']] ?? 0;
    unset($bucket);
    return $buckets;
}
function dashboard_plot(array $series): array
{
    $maximum = max(array_merge([0], array_column($series, 'cents')));
    $ceiling = $maximum ? max(100, (int) (ceil($maximum / (10 ** floor(log10($maximum)))) * (10 ** floor(log10($maximum))))) : 100;
    $points = [];
    $last = max(1, count($series) - 1);
    foreach ($series as $i => $point)
        $points[] = ['x' => round(62 + ($i / $last) * 642, 2), 'y' => round(228 - ($point['cents'] / $ceiling) * 184, 2)];
    $line = implode(' ', array_map(fn($p) => $p['x'] . ',' . $p['y'], $points));
    return ['points' => $points, 'line' => $line, 'ceiling' => $ceiling, 'area' => $points ? '62,228 ' . $line . ' ' . $points[array_key_last($points)]['x'] . ',228' : ''];
}
