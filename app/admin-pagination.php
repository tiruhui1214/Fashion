<?php
/** Page arithmetic is shared and independent of the database. */
function admin_page_window(int $total, mixed $requested, int $size = 20): array
{
    $size = max(1, min(100, $size));
    $pages = max(1, (int) ceil(max(0, $total) / $size));
    $value = is_scalar($requested) ? filter_var($requested, FILTER_VALIDATE_INT) : false;
    $page = max(1, min($pages, $value === false ? 1 : (int) $value));
    return ['total' => max(0, $total), 'size' => $size, 'pages' => $pages, 'page' => $page, 'offset' => ($page - 1) * $size];
}
function page_number_links(array $paging, string $route, array $keys, string $class = 'page-pagination'): void
{
    $params = array_filter(array_intersect_key($_GET, array_flip($keys)), static fn($value, $key) => is_scalar($value) || ($route === 'catalog' && in_array($key, ['category', 'color', 'size', 'kids_audience'], true) && is_array($value)), ARRAY_FILTER_USE_BOTH);
    $link = static fn(int $page) => url($route, array_merge($params, ['list_page' => $page]));
    $from = $paging['total'] ? $paging['offset'] + 1 : 0;
    $to = min($paging['total'], $paging['offset'] + $paging['size']);
    echo '<nav class="' . e($class) . '" aria-label="List pages"><p>' . e($from . '–' . $to . ' of ' . $paging['total']) . '</p>';
    if ($paging['pages'] > 1) {
        echo '<div>';
        if ($paging['page'] > 1)
            echo '<a href="' . e($link($paging['page'] - 1)) . '" aria-label="Previous page">← Previous</a>';
        $start = max(1, min($paging['page'] - 2, $paging['pages'] - 4));
        $end = min($paging['pages'], $start + 4);
        $nearStart = max(1, min($paging['page'] - 1, $paging['pages'] - 2));
        $nearEnd = min($paging['pages'], $nearStart + 2);
        $numbers = array_unique(array_merge([1], range($start, $end), [$paging['pages']]));
        sort($numbers);
        $previous = 0;
        foreach ($numbers as $number) {
            if ($previous && $number > $previous + 1)
                echo '<span aria-hidden="true">…</span>';
            echo '<a href="' . e($link($number)) . '" data-page-number="' . $number . '" ' . ($number >= $start && $number <= $end ? 'data-page-window ' : '') . ($number >= $nearStart && $number <= $nearEnd ? 'data-page-near ' : '') . ($number === $paging['page'] ? 'aria-current="page"' : '') . ' aria-label="Page ' . $number . '">' . $number . '</a>';
            $previous = $number;
        }
        if ($paging['page'] < $paging['pages'])
            echo '<a href="' . e($link($paging['page'] + 1)) . '" aria-label="Next page">Next →</a>';
        echo '</div>';
    }
    echo '</nav>';
}
function admin_page_links(array $paging): void
{
    if (($_GET['section'] ?? '') === 'inventory') {
        page_number_links($paging, 'admin', ['section', 'search', 'product_id', 'source', 'products_page', 'range'], 'admin-pagination');
        return;
    }
    page_number_links($paging, 'admin', ['section', 'search', 'product_id', 'status', 'visibility'], 'admin-pagination');
}

function admin_list_return(string $section, array $extra = []): array
{
    $params = ['section' => $section, 'list_page' => max(1, (int) scalar_value($_POST, 'list_page', '1'))];
    foreach (['search' => 'list_search', 'status' => 'list_status', 'visibility' => 'list_visibility'] as $key => $field) {
        $value = mb_substr(scalar_value($_POST, $field), 0, 100);
        if ($value !== '')
            $params[$key] = $value;
    }
    if ($section === 'inventory')
        $params += product_context();
    return array_merge($params, $extra);
}

// Keep the catalogue page separate from the current variant page.
function product_context(): array
{
    $origin = scalar_value($_GET, 'source');
    if ($origin === 'dashboard')
        return ['source' => 'dashboard', 'range' => scalar_value($_GET, 'range', '30')];
    if ($origin === 'inventory' || (($_GET['section'] ?? '') === 'inventory' && !isset($_GET['product_id']) && !isset($_GET['edit']) && !isset($_GET['restock'])))
        return ['source' => 'inventory'];
    return [
        'source' => 'products',
        'search' => mb_substr(scalar_value($_GET, 'search'), 0, 100),
        'products_page' => max(1, (int) scalar_value($_GET, 'products_page', ($_GET['section'] ?? '') === 'products' ? scalar_value($_GET, 'list_page', '1') : '1'))
    ];
}
function inventory_params(int $id, array $extra = []): array
{
    return ['section' => 'inventory', 'product_id' => $id] + $extra + product_context();
}
function product_details_params(int $id): array
{
    $ctx = product_context();
    return [
        'section' => 'products',
        'edit' => $id,
        'list_page' => $ctx['products_page'] ?? 1,
        'variant_page' => max(1, (int) scalar_value($_GET, ($_GET['section'] ?? '') === 'inventory' ? 'list_page' : 'variant_page', '1'))
    ] + $ctx;
}
function product_back_params(int $id): array
{
    $ctx = product_context();
    return match ($ctx['source']) {
        'dashboard' => ['section' => 'dashboard', 'range' => $ctx['range']],
        'inventory' => inventory_params($id, ['list_page' => max(1, (int) scalar_value($_GET, 'variant_page', '1'))]),
        default => ['section' => 'products', 'search' => $ctx['search'], 'list_page' => $ctx['products_page']]
    };
}
