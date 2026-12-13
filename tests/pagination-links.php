<?php
require dirname(__DIR__) . '/app/admin-pagination.php';
require dirname(__DIR__) . '/app/feature-rules.php';
function e($v)
{
    return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
}
function url($page, $params = [])
{
    return 'index.php?' . http_build_query(['page' => $page] + $params);
}
$checks = 0;
function pcheck($condition, $message)
{
    global $checks;
    if (!$condition)
        throw new RuntimeException($message);
    $checks++;
}
$_GET = ['section' => 'orders', 'search' => 'A & B', 'status' => 'Processing', 'visibility' => 'hidden', 'edit' => '42', 'list_page' => '2'];
ob_start();
admin_page_links(admin_page_window(125, 2));
$html = ob_get_clean();
pcheck(str_contains($html, 'status=Processing'), 'status retained');
pcheck(str_contains($html, 'search=A+%26+B'), 'search encoded');
pcheck(!str_contains($html, 'edit='), 'editor not carried to other pages');
pcheck(str_contains($html, 'aria-current="page"'), 'current page');
pcheck(str_contains($html, 'Page 4') && str_contains($html, 'Page 5'), 'five-page window');
$_GET = ['department' => 'Women', 'color' => 'Clay', 'size' => 'M', 'sort' => 'price_asc', 'max_price' => '150', 'bad' => 'x'];
ob_start();
page_number_links(admin_page_window(65, 2, 12), 'catalog', ['department', 'color', 'size', 'sort', 'max_price']);
$html = ob_get_clean();
pcheck(str_contains($html, 'color=Clay') && str_contains($html, 'size=M'), 'variant filters retained');
pcheck(str_contains($html, 'sort=price_asc') && str_contains($html, 'max_price=150'), 'sort/budget retained');
pcheck(!str_contains($html, 'bad='), 'unknown values removed');
pcheck(str_contains($html, '13–24 of 65'), 'range and total');
$_POST = ['list_page' => '4', 'list_search' => 'shirt', 'list_status' => 'Confirmed'];
$params = admin_list_return('orders');
pcheck($params['list_page'] === 4 && $params['status'] === 'Confirmed' && $params['search'] === 'shirt', 'post return context');
pcheck(admin_page_window(60, 4)['page'] === 3, 'deleted final page clamps');
pcheck(admin_page_window(0, 100)['offset'] === 0, 'empty offset');
$_GET = ['section' => 'products', 'search' => 'Blue & grey', 'list_page' => 3];
$_GET = inventory_params(17, ['list_page' => 2]);
pcheck($_GET['products_page'] === 3 && $_GET['list_page'] === 2, 'independent pages');
$_GET = product_details_params(17);
pcheck($_GET['edit'] === 17 && $_GET['variant_page'] === 2, 'details retains inventory page');
pcheck(product_back_params(17) === ['section' => 'products', 'search' => 'Blue & grey', 'list_page' => 3], 'catalogue search and page');
$_GET = ['section' => 'inventory'];
pcheck(product_context()['source'] === 'inventory', 'sidebar picker');
$_GET = inventory_params(8, ['list_page' => 2]);
$_POST = ['list_page' => '2'];
pcheck(admin_list_return('inventory', ['product_id' => 8])['source'] === 'inventory', 'save retains picker');
$_GET = product_details_params(8);
pcheck(product_back_params(8) === ['section' => 'inventory', 'product_id' => 8, 'list_page' => 2, 'source' => 'inventory'], 'details back to picker');
$_GET = ['section' => 'inventory', 'source' => 'dashboard', 'range' => 'year', 'product_id' => 8];
pcheck(product_back_params(8) === ['section' => 'dashboard', 'range' => 'year'], 'dashboard period');
echo "$checks pagination link checks passed.\n";
