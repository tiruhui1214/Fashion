<?php
declare(strict_types=1);
function admin_stock_alerts(): array
{
    $where = 'v.active=1 AND p.active=1 AND v.stock<=v.minimum_stock_level';
    $count = (int) (one('SELECT COUNT(*) n FROM variants v JOIN products p ON p.id=v.product_id WHERE ' . $where)['n'] ?? 0);
    $items = $count ? all('SELECT v.id,v.product_id,v.color,v.size,v.stock,v.minimum_stock_level,p.name FROM variants v JOIN products p ON p.id=v.product_id WHERE ' . $where . ' ORDER BY v.stock,v.id LIMIT 10') : [];
    return ['count' => $count, 'items' => $items];
}
function render_stock_alert_items(array $alerts): void
{
    if (!$alerts['count']) {
        echo '<p class="stock-alert-empty">No low-stock items.</p>';
        return;
    }
    echo '<ul>';
    foreach ($alerts['items'] as $item) {
        $stock = (int) $item['stock'];
        echo '<li><div><strong>' . e($item['name']) . '</strong><span>' . e($item['color'] . ' / ' . $item['size']) . '</span><span class="stock-warning ' . ($stock === 0 ? 'stock-empty' : '') . '">' . e($stock === 0 ? 'Out of stock' : $stock . ' left') . '</span></div><a class="text-link" href="' . e(url('admin', ['section' => 'inventory', 'source' => 'dashboard', 'range' => in_array($_GET['range'] ?? null, ['7', 'year'], true) ? $_GET['range'] : '30', 'product_id' => $item['product_id'], 'restock' => $item['id']])) . '">Add stock ↗</a></li>';
    }
    echo '</ul>';
    if ($alerts['count'] > 10)
        echo '<p class="stock-alert-empty">Showing the 10 lowest-stock variants.</p>';
}
