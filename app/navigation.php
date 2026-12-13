<?php
/** Canonical application destinations only; never accept external or action endpoints. */
function navigation_target(mixed $raw, string $role = 'customer'): ?string
{
    if (!is_string($raw) || strlen($raw) > 2048 || preg_match('/[\x00-\x20\\\\]/', $raw))
        return null;
    $parts = parse_url($raw);
    if ($parts === false || isset($parts['scheme']) || isset($parts['host']) || isset($parts['user']) || isset($parts['port']))
        return null;
    $path = $parts['path'] ?? '';
    $script = $_SERVER['SCRIPT_NAME'] ?? '/index.php';
    if (!in_array($path, ['', 'index.php', $script], true))
        return null;
    parse_str($parts['query'] ?? '', $query);
    $page = $query['page'] ?? '';
    $routes = ['home' => ['chat'], 'catalog' => ['department', 'search', 'category', 'color', 'size', 'max_price', 'sort', 'list_page'], 'product' => ['id', 'from', 'stars', 'sort', 'variant_id', 'color'], 'newin' => [], 'search' => ['q', 'search'], 'wishlist' => ['list_page'], 'cart' => [], 'checkout' => [], 'orders' => ['list_page', 'status'], 'order' => ['id'], 'account' => ['tab', 'address', 'new_address'], 'about' => [], 'help' => ['topic'], 'payment' => ['order']];
    if ($role === 'admin')
        $routes['admin'] = ['section', 'search', 'status', 'visibility', 'product_id', 'edit', 'view', 'restock', 'list_page', 'range', 'add', 'gallery_edit'];
    if (!is_string($page) || !array_key_exists($page, $routes))
        return null;
    $safe = ['page' => $page];
    foreach ($routes[$page] as $key) {
        if (isset($query[$key]) && is_scalar($query[$key]) && strlen((string) $query[$key]) <= 1200)
            $safe[$key] = (string) $query[$key];
    }
    $fragment = $parts['fragment'] ?? '';
    $fragment = preg_match('/^[a-zA-Z0-9_-]{1,80}$/D', $fragment) ? '#' . $fragment : '';
    return 'index.php?' . http_build_query($safe) . $fragment;
}
function navigation_current(string $role = 'customer'): ?string
{
    $params = array_filter($_GET, fn($value) => is_scalar($value));
    $page = is_string($params['page'] ?? null) ? $params['page'] : 'home';
    unset($params['page']);
    return navigation_target(url($page, $params), $role);
}
function navigation_login_url(string $role = 'customer', ?string $destination = null): string
{
    $target = navigation_target($destination ?? navigation_current($role), $role);
    return url($role === 'admin' ? 'adminlogin' : 'login', $target ? ['return_to' => $target] : []);
}
