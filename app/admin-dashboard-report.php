<?php
header('Cache-Control: private, no-store');
$generated = new DateTimeImmutable('now', new DateTimeZone('Asia/Kuala_Lumpur'));
$periodMetrics = [
  'Paid test sales' => money($sales['amount']),
  'Paid orders' => number_format((int) $sales['paid_orders']),
  'New customers' => number_format((int) $customers['added']),
];
$operations = ['Orders to prepare' => $pending, 'Low-stock variants' => $lowCount];
$chartLabels = array_unique([0, intdiv(count($series) - 1, 2), count($series) - 1]);
?>
<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>HIFIVE Sales Summary</title>
  <link rel="stylesheet" href="assets/style.css">
  <link rel="stylesheet" href="assets/dashboard-report.css">
  <script src="assets/dashboard-report.js" defer></script>
</head>

<body class="dashboard-report">
  <main class="report-sheet">
    <header class="report-heading">
      <p class="report-brand">HIFIVE</p>
      <h1>Store Performance Summary</h1>
      <p><?= e($period['dates']) ?> · Malaysia time · MYR</p>
      <p class="report-test">Test sales · No real money collected</p>
    </header>
    <section aria-labelledby="report-period">
      <h2 id="report-period">Selected period</h2>
      <dl class="report-metrics">
        <?php foreach ($periodMetrics as $label => $value): ?>
          <div>
            <dt><?= e($label) ?></dt>
            <dd><?= e($value) ?></dd>
          </div>
        <?php endforeach; ?>
      </dl>
    </section>
    <section aria-labelledby="report-trend">
      <h2 id="report-trend">Sales over time</h2>
      <svg class="report-chart" viewBox="0 0 740 265" role="img" aria-label="Trend of paid test sales in MYR">
        <?php foreach ([0, .5, 1] as $fraction):
          $y = 228 - $fraction * 184; ?>
          <path d="M62 <?= $y ?>H704" stroke="var(--line)" />
          <text x="54" y="<?= $y + 4 ?>" text-anchor="end"><?= e(number_format($plot['ceiling'] * $fraction / 100, 2)) ?></text>
        <?php endforeach; ?>
        <polygon points="<?= e($plot['area']) ?>" fill="var(--accent-light)" />
        <polyline points="<?= e($plot['line']) ?>" fill="none" stroke="var(--purchase)" stroke-width="3" />
        <?php foreach ($chartLabels as $i): ?>
          <text x="<?= e((string) $plot['points'][$i]['x']) ?>" y="250"
            text-anchor="middle"><?= e($series[$i]['short']) ?></text>
        <?php endforeach; ?>
      </svg>
      <p class="report-note">Grouped by payment date, or order date for older records. Cancelled, expired and failed
        orders are excluded.</p>
    </section>
    <section aria-labelledby="report-current">
      <h2 id="report-current">Current operations</h2>
      <dl class="report-metrics report-operations">
        <?php foreach ($operations as $label => $value): ?>
          <div>
            <dt><?= e($label) ?></dt>
            <dd><?= number_format($value) ?></dd>
          </div>
        <?php endforeach; ?>
      </dl>
    </section>
    <footer class="report-footer">Generated <?= e($generated->format('d M Y, H:i')) ?> MYT</footer>
    <button class="btn report-print" type="button" data-report-print>Print / Save as PDF</button>
  </main>
</body>

</html>