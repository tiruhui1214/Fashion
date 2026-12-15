<?php
require_once __DIR__ . '/dashboard-rules.php';
$period = dashboard_period($_GET['range'] ?? '30');
// Legacy demonstration payments and verified Stripe sandbox payments are both test sales.
$paid = "payment_status IN ('Paid','Simulated paid') AND status NOT IN ('Cancelled','Expired','PaymentFailed')";
$stamp = 'COALESCE(paid_at,created_at)';
$bounds = [$period['start'], $period['end']];
$sales = one("SELECT COALESCE(SUM(total),0) amount,COUNT(*) paid_orders FROM orders WHERE $paid AND $stamp>=? AND $stamp<?", $bounds) ?? ['amount' => 0, 'paid_orders' => 0];
// Compare the selected interval with the immediately preceding interval of equal length.
$startDate = new DateTimeImmutable($period['start']);
$endDate = new DateTimeImmutable($period['end']);
$previousStart = $startDate->sub($startDate->diff($endDate))->format('Y-m-d H:i:s');
$previousBounds = [$previousStart, $period['start']];
$previousSales = one("SELECT COALESCE(SUM(total),0) amount FROM orders WHERE $paid AND $stamp>=? AND $stamp<?", $previousBounds);
$previousCustomers = one("SELECT COUNT(*) total FROM users WHERE role='customer' AND created_at>=? AND created_at<?", $previousBounds);
$renderTrend = static function (float $current, float $previous): void {
    if ($previous <= 0 || $current === $previous) {
        return;
    }
    $change = ($current - $previous) / $previous * 100;
    $up = $change > 0;
    $label = ($up ? '+' : '−') . number_format(abs($change), 1) . '%';
    echo '<small class="dash-trend ' . ($up ? 'is-up' : 'is-down') . '"><span aria-hidden="true">' . ($up ? '↑' : '↓') . '</span> ' . e($label) . ' vs previous period</small>';
};
$format = $period['monthly'] ? "DATE_FORMAT($stamp,'%Y-%m')" : "DATE($stamp)";
$series = dashboard_series($period['buckets'], all("SELECT $format bucket,SUM(total) amount FROM orders WHERE $paid AND $stamp>=? AND $stamp<? GROUP BY bucket ORDER BY bucket", $bounds));
$plot = dashboard_plot($series);
$pipeline = one("SELECT COALESCE(SUM(CASE WHEN status='Confirmed' THEN 1 ELSE 0 END),0) confirmed,COALESCE(SUM(CASE WHEN status='Processing' THEN 1 ELSE 0 END),0) processing,COALESCE(SUM(CASE WHEN status='Shipped' THEN 1 ELSE 0 END),0) shipped FROM orders") ?? [];
$confirmed = (int) ($pipeline['confirmed'] ?? 0);
$processing = (int) ($pipeline['processing'] ?? 0);
$shipped = (int) ($pipeline['shipped'] ?? 0);
$pending = $confirmed + $processing;
$active = $pending + $shipped;
$lowCount = (int) (one('SELECT COUNT(*) n FROM variants v JOIN products p ON p.id=v.product_id WHERE v.active=1 AND p.active=1 AND v.stock<=v.minimum_stock_level')['n'] ?? 0);
$customers = one("SELECT COUNT(*) total,COALESCE(SUM(CASE WHEN created_at>=? AND created_at<? THEN 1 ELSE 0 END),0) added FROM users WHERE role='customer'", $bounds) ?? ['total' => 0, 'added' => 0];
if (($dashboardExport ?? '') === 'pdf') {
    require __DIR__ . '/admin-dashboard-report.php';
    return;
}
if (!empty($dashboardExport)) {
    header('Content-Type: text/csv; charset=UTF-8');
    header('Cache-Control: private, no-store');
    $rangeName = $period['range'] === 'year' ? 'year-to-date' : 'last-' . $period['range'] . '-days';
    header('Content-Disposition: attachment; filename="hifive-sales-summary-' . $rangeName . '-' . date('Y-m-d') . '.csv"');
    $csv = fopen('php://output', 'w');
    foreach ([
        ['HIFIVE dashboard summary', 'Test sales', 'MYR'],
        ['Selected period', $period['dates'], 'Malaysia time'],
        ['Metric', 'Value', 'Scope'],
        ['Paid test sales (MYR)', number_format((float) $sales['amount'], 2, '.', ''), 'Selected period'],
        ['Paid orders', (int) $sales['paid_orders'], 'Selected period'],
        ['New customers', (int) $customers['added'], 'Selected period'],
        ['Orders to prepare', $pending, 'Current'],
        ['Low-stock variants', $lowCount, 'Current'],
        [],
        ['Period', 'Paid test sales (MYR)'],
    ] as $row)
        fputcsv($csv, $row, ',', '"', '');
    foreach ($series as $point) {
        fputcsv($csv, [$point['label'], number_format($point['cents'] / 100, 2, '.', '')], ',', '"', '');
    }
    fclose($csv);
    return;
}
$recent = all('SELECT o.id,o.reference,o.total,o.status,o.created_at,u.name customer FROM orders o JOIN users u ON u.id=o.user_id ORDER BY o.created_at DESC,o.id DESC LIMIT 5');
$low = all('SELECT v.id,v.product_id,v.color,v.size,v.stock,v.minimum_stock_level,v.image,p.name FROM variants v JOIN products p ON p.id=v.product_id WHERE v.active=1 AND p.active=1 AND v.stock<=v.minimum_stock_level ORDER BY v.stock,v.id LIMIT 5');
?>
<section class="dashboard-overview" data-dashboard>
    <div class="dash-toolbar">
        <div>
            <h2>Store performance</h2>
            <p><?= e($period['dates']) ?> · Malaysia time</p>
        </div>
        <div class="dash-toolbar-controls">
            <nav class="dash-period-tabs" aria-label="Sales period">
                <?php foreach (['7' => 'Last 7 days', '30' => 'Last 30 days', 'year' => 'Year to date'] as $value => $label): ?><a
                        href="<?= e(url('admin', ['section' => 'dashboard', 'range' => $value])) ?>"
                        <?= $period['range'] === (string) $value ? 'aria-current="page"' : '' ?>><?= e($label) ?></a><?php endforeach; ?>
            </nav>
            <div class="dash-toolbar-actions">
                <details class="dash-export">
                    <summary class="btn admin-export-action"><?= icon('download') ?>Export</summary>
                    <div class="dash-export-options">
                        <a target="_blank" rel="noopener"
                            href="<?= e(url('admin', ['section' => 'dashboard', 'range' => $period['range'], 'export' => 'pdf'])) ?>">Summary
                            PDF</a>
                        <a download
                            href="<?= e(url('admin', ['section' => 'dashboard', 'range' => $period['range'], 'export' => 'csv'])) ?>">CSV</a>
                    </div>
                </details>
            </div>
        </div>
    </div>
    <div class="dash-metrics">
        <a class="dash-metric" href="<?= e(url('admin', ['section' => 'orders'])) ?>">
            <div><span>Paid test sales</span><span aria-hidden="true">↗</span></div><strong
                data-dash-count="<?= e($sales['amount']) ?>"
                data-dash-currency><?= money($sales['amount']) ?></strong><?php $renderTrend((float) $sales['amount'], (float) ($previousSales['amount'] ?? 0)); ?><small><?= (int) $sales['paid_orders'] ?>
                paid orders · <?= e(strtolower($period['label'])) ?></small>
        </a>
        <a class="dash-metric" href="<?= e(url('admin', ['section' => 'orders'])) ?>">
            <div><span>Orders to prepare</span><span aria-hidden="true">↗</span></div><strong
                data-dash-count="<?= $pending ?>"><?= $pending ?></strong><small><?= $confirmed ?> confirmed ·
                <?= $processing ?> processing</small>
        </a>
        <a class="dash-metric" href="#dashboard-low-stock">
            <div><span>Low-stock variants</span><span aria-hidden="true">↓</span></div><strong
                data-dash-count="<?= $lowCount ?>"><?= $lowCount ?></strong>
        </a>
        <a class="dash-metric" href="<?= e(url('admin', ['section' => 'customers'])) ?>">
            <div><span>New customers</span><span aria-hidden="true">↗</span></div><strong
                data-dash-count="<?= (int) $customers['added'] ?>"><?= (int) $customers['added'] ?></strong><?php $renderTrend((float) $customers['added'], (float) ($previousCustomers['total'] ?? 0)); ?><small><?= (int) $customers['total'] ?>
                total customer accounts</small>
        </a>
    </div>
    <div class="dash-grid">
        <section class="dash-card dash-sales">
            <header class="dash-card-heading">
                <div>
                    <h3>Sales overview</h3>
                    <p>Paid test orders · MYR</p>
                </div><span class="dash-legend"><i aria-hidden="true"></i>Sales</span>
            </header>
            <div class="dash-chart-readout" aria-live="polite" aria-atomic="true"><span
                    data-dash-date><?= e($period['label']) ?></span><strong
                    data-dash-value><?= money($sales['amount']) ?></strong></div>
            <?php if ((int) $sales['paid_orders'] === 0): ?>
                <div class="dash-empty-chart"><span aria-hidden="true">↗</span>
                    <p>No paid test sales in this period.</p><a href="<?= e(url('admin', ['section' => 'orders'])) ?>">View
                        orders →</a>
                </div><?php else: ?>
                <svg class="dash-chart" viewBox="0 0 740 275" role="group"
                    aria-labelledby="dash-chart-title dash-chart-description">
                    <title id="dash-chart-title">Paid test sales · <?= e($period['label']) ?></title>
                    <desc id="dash-chart-description">Use left and right arrow keys to explore sales points. A data table is
                        available below.</desc>
                    <?php for ($tick = 0; $tick <= 4; $tick++):
                        $y = 44 + $tick * 46; ?>
                        <line class="dash-gridline" x1="62" x2="704" y1="<?= $y ?>" y2="<?= $y ?>" /><text class="dash-axis" x="48"
                            y="<?= $y + 4 ?>"
                            text-anchor="end"><?= e(number_format(($plot['ceiling'] * (4 - $tick) / 4) / 100, 0)) ?></text><?php endfor; ?>
                    <polygon class="dash-chart-area" points="<?= e($plot['area']) ?>" />
                    <polyline class="dash-chart-line" pathLength="1" points="<?= e($plot['line']) ?>" />
                    <?php $stride = max(1, (int) ceil(count($series) / 6));
                    foreach ($series as $i => $point):
                        $xy = $plot['points'][$i]; ?>
                        <g class="dash-chart-point" role="button" tabindex="<?= $i === 0 ? '0' : '-1' ?>"
                            aria-label="<?= e($point['label'] . ', ' . money($point['cents'] / 100)) ?>" data-dash-point
                            data-label="<?= e($point['label']) ?>" data-value="<?= e(money($point['cents'] / 100)) ?>">
                            <title><?= e($point['label'] . ' · ' . money($point['cents'] / 100)) ?></title>
                            <circle class="dash-point-hit" cx="<?= $xy['x'] ?>" cy="<?= $xy['y'] ?>" r="12" />
                            <circle class="dash-point-dot" cx="<?= $xy['x'] ?>" cy="<?= $xy['y'] ?>" r="4" />
                        </g>
                        <?php if ($i % $stride === 0 || $i === count($series) - 1): ?><text
                                class="dash-axis dash-x-label <?= ($i === 0 || $i === count($series) - 1 || $i === $stride * (int) round((count($series) - 1) / (2 * $stride))) ? 'dash-x-key' : '' ?>"
                                x="<?= $xy['x'] ?>" y="258"
                                text-anchor="middle"><?= e($point['short']) ?></text><?php endif; endforeach; ?>
                </svg>
                <label class="dash-chart-control">Explore sales by date<input type="range" min="0"
                        max="<?= count($series) - 1 ?>" value="0" step="1" data-dash-slider
                        aria-valuetext="<?= e($series[0]['label'] . ', ' . money($series[0]['cents'] / 100)) ?>"></label>
                <details class="dash-data dashboard-disclosure">
                    <summary>View sales data</summary>
                    <div class="table-wrap">
                        <table>
                            <caption class="motion-sr-only">Sales values for the selected period</caption>
                            <thead>
                                <tr>
                                    <th scope="col">Period</th>
                                    <th scope="col">Paid test sales · RM</th>
                                </tr>
                            </thead>
                            <tbody><?php foreach ($series as $point): ?>
                                    <tr>
                                        <td><?= e($point['label']) ?></td>
                                        <td><?= money($point['cents'] / 100) ?></td>
                                    </tr><?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </details><?php endif; ?>
            <p class="dash-footnote">Grouped by payment date, or order date for older records. Excludes cancelled,
                expired and failed orders.</p>
        </section>
        <section class="dash-card dash-work">
            <header class="dash-card-heading">
                <h3>Fulfilment queue</h3>
            </header>
            <div class="dash-task-links">
                <?php foreach (['Confirmed' => $confirmed, 'Processing' => $processing, 'Shipped' => $shipped] as $label => $count): ?>
                    <a
                        href="<?= e(url('admin', ['section' => 'orders', 'status' => $label])) ?>"><span><?= e($label) ?></span><strong><?= $count ?></strong></a>
                <?php endforeach; ?>
            </div>
            <a class="text-link dash-work-view" href="<?= e(url('admin', ['section' => 'orders'])) ?>">View orders ↗</a>
        </section>
        <section class="dash-card dash-recent">
            <div class="dash-recent-heading">
                <h3>Recent orders</h3><a href="<?= e(url('admin', ['section' => 'orders'])) ?>">View all →</a>
            </div>
            <details class="dashboard-disclosure dash-recent-disclosure" data-dash-recent open>
                <summary>Order list</summary><?php if (!$recent): ?>
                    <p class="dash-empty">No orders yet.</p><?php else: ?>
                    <div class="table-wrap">
                        <table class="dash-order-table">
                            <thead>
                                <tr>
                                    <th>Order</th>
                                    <th>Date</th>
                                    <th>Total</th>
                                    <th>Status</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody><?php foreach ($recent as $order): ?>
                                    <tr>
                                        <td><?= e($order['reference']) ?></td>
                                        <td><?= e(substr($order['created_at'], 0, 16)) ?></td>
                                        <td><?= money($order['total']) ?></td>
                                        <td><span class="badge"><?= e($order['status']) ?></span></td>
                                        <td><a href="<?= e(url('admin', ['section' => 'orders', 'view' => $order['id']])) ?>">View ↗</a>
                                        </td>
                                    </tr><?php endforeach; ?>
                            </tbody>
                        </table>
                    </div><?php endif; ?>
            </details>
        </section>
        <section class="dash-card dash-stock" id="dashboard-low-stock">
            <header class="dash-card-heading">
                <h3>Stock to replenish</h3><span class="dash-stock-count"><?= $lowCount ?></span>
            </header><?php if (!$low): ?>
                <p class="dash-empty">No low-stock variants.</p><?php else: ?>
                <ul><?php foreach ($low as $variant): ?>
                        <li><img src="<?= e(safe_image($variant['image'])) ?>" width="44" height="56" alt="">
                            <div><strong><?= e($variant['name']) ?></strong>
                                <p><?= e($variant['color'] . ' / ' . $variant['size']) ?></p><small><?= (int) $variant['stock'] ?> left ·
                                    min <?= (int) $variant['minimum_stock_level'] ?></small>
                            </div><a
                                href="<?= e(url('admin', ['section' => 'inventory', 'source' => 'dashboard', 'range' => scalar_value($_GET, 'range', '30'), 'product_id' => $variant['product_id'], 'restock' => $variant['id']])) ?>"
                                aria-label="<?= e('Add stock: ' . $variant['name'] . ' ' . $variant['color'] . ' ' . $variant['size']) ?>">Add
                                Stock ↗</a>
                        </li><?php endforeach; ?>
                </ul><?php if ($lowCount > 5): ?>
                    <p class="dash-footnote">Showing the 5 lowest-stock variants.</p><?php endif; endif; ?>
        </section>
    </div>
</section>