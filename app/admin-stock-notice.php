<?php require_once __DIR__ . '/stock-alerts.php';
$stockAlerts = admin_stock_alerts(); ?>
<div class="stock-alerts" data-stock-alerts data-endpoint="<?= e(url('stock_alerts')) ?>">
    <button class="stock-alert-trigger" type="button" aria-expanded="false" aria-controls="stock-alert-panel"
        aria-label="<?= e('Stock notifications, ' . $stockAlerts['count'] . ' low-stock variants') ?>"><svg
            viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.5"
            aria-hidden="true">
            <path d="M6 8a6 6 0 0 1 12 0c0 7 3 7 3 9H3c0-2 3-2 3-9M9 21h6" />
        </svg><span data-stock-count="<?= (int) $stockAlerts['count'] ?>" aria-hidden="true"
            <?= $stockAlerts['count'] ? '' : 'hidden' ?>><?= $stockAlerts['count'] > 99 ? '99+' : $stockAlerts['count'] ?></span></button>
    <section id="stock-alert-panel" class="stock-alert-panel" aria-label="Stock notifications" hidden>
        <h2>Stock to replenish</h2>
        <div data-stock-items><?php render_stock_alert_items($stockAlerts); ?></div>
    </section>
</div>