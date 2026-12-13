<?php
require dirname(__DIR__) . '/app/navigation.php';
$_SERVER['SCRIPT_NAME'] = '/Fashion/index.php';
function url($page, $params = [])
{
    return 'index.php?' . http_build_query(['page' => $page] + $params);
}
$checks = 0;
function ncheck($condition, $message)
{
    global $checks;
    if (!$condition)
        throw new RuntimeException($message);
    $checks++;
}
foreach (['https://evil.test/', '//evil.test/index.php?page=home', 'javascript:alert(1)', 'setup.php', 'index.php?page=login', 'index.php?page=register', 'index.php?page=payment_status', 'index.php?page=admin', '/other/index.php?page=product&id=1', 'index.php?page[]=product', "index.php?page=home\r\nX:1", ['bad']] as $target)
    ncheck(navigation_target($target) === null, 'unsafe target');
ncheck(navigation_target('/Fashion/index.php?page=product&id=1') === 'index.php?page=product&id=1', 'same app path');
ncheck(navigation_target('index.php?page=product&id=1&action=cart_add') === 'index.php?page=product&id=1', 'write action removed');
ncheck(navigation_target('index.php?page=product&id=1#reviews') === 'index.php?page=product&id=1#reviews', 'safe fragment');
ncheck(navigation_target('index.php?page=admin&section=inventory&edit=10', 'admin') === 'index.php?page=admin&section=inventory&edit=10', 'admin destination');
$_GET = ['page' => 'catalog', 'color' => 'Clay', 'size' => 'M', 'list_page' => '3'];
parse_str(parse_url(navigation_login_url(), PHP_URL_QUERY), $params);
ncheck(str_contains($params['return_to'], 'list_page=3') && str_contains($params['return_to'], 'color=Clay'), 'filter/page return');
$_GET = ['page' => 'checkout'];
ncheck(str_contains(navigation_login_url(), 'return_to='), 'checkout return');
$_GET = ['page' => 'admin', 'section' => 'orders', 'status' => 'Processing'];
ncheck(str_contains(navigation_login_url('admin'), 'page=adminlogin'), 'admin auth route');
ncheck(navigation_target('index.php?page=order&id=1&token=secret') === 'index.php?page=order&id=1', 'unknown sensitive params removed');
echo "$checks navigation checks passed.\n";
