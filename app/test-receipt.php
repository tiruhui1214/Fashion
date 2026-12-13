<?php
require_once __DIR__ . '/test-receipt-rules.php';
header('Cache-Control: private, no-store');
$id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$order = $id ? one('SELECT * FROM orders WHERE id=? AND user_id=?', [$id, $currentUser['id']]) : null;
if (!$order || !test_receipt_available($order)) {
  http_response_code(404);
  echo 'Receipt unavailable.';
  return;
}
$items = all('SELECT name, color, size, quantity, unit_price FROM order_items WHERE order_id=? ORDER BY id', [$order['id']]);
?>
<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>HIFIVE Test Receipt - <?= e($order['reference']) ?></title>
  <link rel="stylesheet" href="assets/style.css">
  <link rel="stylesheet" href="assets/dashboard-report.css">
  <script src="assets/dashboard-report.js" defer></script>
</head>

<body class="dashboard-report">
  <main class="report-sheet">
    <header class="report-heading">
      <p class="report-brand">HIFIVE</p>
      <h1>Test Receipt</h1>
      <p class="receipt-reference">Order #<?= e($order['reference']) ?></p>
      <p>Order date <?= e(date('d M Y', strtotime($order['created_at']))) ?> · MYR</p>
      <p class="report-test">Test payment · No real money collected</p>
    </header>
    <section aria-labelledby="receipt-items" class="receipt-items-section">
      <h2 id="receipt-items">Items</h2>
      <table class="receipt-items">
        <thead>
          <tr>
            <th scope="col">Item</th>
            <th scope="col">Qty</th>
            <th scope="col">Unit price</th>
            <th scope="col">Amount</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($items as $item): ?>
            <tr>
              <th scope="row"><?= e($item['name']) ?><small><?= e($item['color'] . ' / ' . $item['size']) ?></small></th>
              <td><?= (int) $item['quantity'] ?></td>
              <td><?= money($item['unit_price']) ?></td>
              <td><?= money(to_cents($item['unit_price']) * (int) $item['quantity'] / 100) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </section>
    <section aria-label="Payment summary">
      <dl class="receipt-totals">
        <div>
          <dt>Subtotal</dt>
          <dd><?= money($order['subtotal']) ?></dd>
        </div>
        <div>
          <dt>Discount <?= e($order['promo_code_used'] ?? '') ?></dt>
          <dd><?= money(-(float) $order['discount_amount']) ?></dd>
        </div>
        <div>
          <dt>Delivery</dt>
          <dd><?= money($order['shipping']) ?></dd>
        </div>
        <div class="receipt-total">
          <dt>Total paid (test)</dt>
          <dd><?= money($order['total']) ?></dd>
        </div>
      </dl>
    </section>
    <button class="btn report-print" type="button" data-report-print>Print / Save as PDF</button>
  </main>
</body>

</html>