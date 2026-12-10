<?php
require_once __DIR__.'/order-groups.php';require_once __DIR__.'/admin-pagination.php';
$groups=customer_order_groups();$filter=customer_order_group($_GET['status']??'all');$counts=array_fill_keys(array_keys($groups),0);
foreach(all('SELECT status, COUNT(*) AS total FROM orders WHERE user_id=? GROUP BY status',[$uid]) as $record){$counts['all']+=(int)$record['total'];foreach($groups as $key=>$group){if(in_array($record['status'],$group[1],true))$counts[$key]+=(int)$record['total'];}}
$where='user_id=?';$params=[$uid];$statuses=$groups[$filter][1];if($statuses){$where.=' AND status IN ('.implode(',',array_fill(0,count($statuses),'?')).')';$params=array_merge($params,$statuses);}
$paging=admin_page_window($counts[$filter],$_GET['list_page']??1,10);
$orders=all('SELECT * FROM orders WHERE '.$where.' ORDER BY id DESC LIMIT '.$paging['size'].' OFFSET '.$paging['offset'],$params);
$orderLabels = [];
if ($orders) {
    $orderIds = array_column($orders, 'id');
    $placeholders = implode(',', array_fill(0, count($orderIds), '?'));
    $items = all(
        "SELECT first_item.order_id, first_item.name, counts.item_count
         FROM (
             SELECT order_id, MIN(id) first_id, COUNT(*) item_count
             FROM order_items WHERE order_id IN ($placeholders) GROUP BY order_id
         ) counts JOIN order_items first_item ON first_item.id=counts.first_id",
        $orderIds
    );
    foreach ($items as $item) {
        $more = (int)$item['item_count'] - 1;
        $orderLabels[$item['order_id']] = $item['name'].($more > 0 ? ' + '.$more.($more === 1 ? ' more item' : ' more items') : '');
    }
}
?>
<h1>Your orders.</h1>
<nav class="customer-order-tabs" aria-label="Order status"><?php foreach($groups as $key=>$group):?><a href="<?=e(url('orders',['status'=>$key]))?>" <?=$key===$filter?'aria-current="page"':''?>><?=e($group[0])?> <span><?=(int)$counts[$key]?></span></a><?php endforeach;?></nav>
<?php if(!$orders):?><div class="empty-state"><p><?=$filter==='all'?'No orders yet.':'No orders in this category.'?></p><a class="btn" href="<?=e(url('catalog'))?>">Shop all ↗</a></div><?php else:?>
<div class="table-wrap">
<table class="account-orders-table account-orders-summary">
  <thead><tr><th scope="col">Order</th><th scope="col">Status</th><th scope="col">Total</th><th scope="col">Action</th></tr></thead>
  <tbody>
  <?php foreach ($orders as $o):
    $pending = $o['status'] === 'PendingPayment';
    $destination = $pending ? url('payment', ['order'=>$o['id']]) : url('order', ['id'=>$o['id']]);
    $statusLabel = ['PendingPayment'=>'To pay', 'PaymentFailed'=>'Payment failed'][$o['status']] ?? $o['status'];
  ?>
    <tr>
      <td data-label="Order">
        <div class="account-order-summary">
          <strong><?=e($orderLabels[$o['id']] ?? 'Order items unavailable')?></strong>
          <div class="account-order-meta">
            <span>Order #<?=e($o['reference'])?></span>
            <time datetime="<?=e(str_replace(' ', 'T', $o['created_at']))?>"><?=e(date('d M Y', strtotime($o['created_at'])))?></time>
          </div>
        </div>
      </td>
      <td data-label="Status"><span class="badge"><?=e($statusLabel)?></span></td>
      <td data-label="Total"><?=money($o['total'])?></td>
      <td data-label="Action"><a class="text-link" href="<?=e($destination)?>"><?=$pending ? 'Continue payment ↗' : 'View order →'?></a></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
</div>
<?php page_number_links($paging,'orders',['status']);endif;?>
