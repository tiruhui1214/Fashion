<?php
require_once __DIR__.'/order-groups.php';require_once __DIR__.'/admin-pagination.php';
$groups=customer_order_groups();$filter=customer_order_group($_GET['status']??'all');$counts=array_fill_keys(array_keys($groups),0);
foreach(all('SELECT status, COUNT(*) AS total FROM orders WHERE user_id=? GROUP BY status',[$uid]) as $record){$counts['all']+=(int)$record['total'];foreach($groups as $key=>$group){if(in_array($record['status'],$group[1],true))$counts[$key]+=(int)$record['total'];}}
$where='user_id=?';$params=[$uid];$statuses=$groups[$filter][1];if($statuses){$where.=' AND status IN ('.implode(',',array_fill(0,count($statuses),'?')).')';$params=array_merge($params,$statuses);}
$paging=admin_page_window($counts[$filter],$_GET['list_page']??1,10);
$orders=all('SELECT * FROM orders WHERE '.$where.' ORDER BY id DESC LIMIT '.$paging['size'].' OFFSET '.$paging['offset'],$params);
$orderLabels = customer_order_labels($orders);
?>
<h1>Your orders.</h1>
<nav class="customer-order-tabs" aria-label="Order status"><?php foreach($groups as $key=>$group):?><a href="<?=e(url('orders',['status'=>$key]))?>" <?=$key===$filter?'aria-current="page"':''?>><?=e($group[0])?> <span><?=(int)$counts[$key]?></span></a><?php endforeach;?></nav>
<?php if(!$orders):?><div class="empty-state"><p><?=$filter==='all'?'No orders yet.':'No orders in this category.'?></p><a class="btn" href="<?=e(url('catalog'))?>">Shop all ↗</a></div><?php else:?>
<div class="table-wrap"><table class="account-orders-table"><thead><tr><th>Order</th><th>Placed</th><th>Total</th><th>Status</th><th>Action</th></tr></thead><tbody><?php foreach($orders as $o):?><tr><td data-label="Order"><?=e($orderLabels[$o['id']]??'Order items unavailable')?></td><td data-label="Placed"><time datetime="<?=e(str_replace(' ', 'T', $o['created_at']))?>"><?=e(date('d M Y, H:i', strtotime($o['created_at'])))?></time></td><td data-label="Total"><?=money($o['total'])?></td><td data-label="Status"><span class="badge"><?=e(['PendingPayment'=>'To pay','PaymentFailed'=>'Payment failed'][$o['status']]??$o['status'])?></span></td><td data-label="Action"><a class="text-link" href="<?=e($o['status']==='PendingPayment'?url('payment',['order'=>$o['id']]):url('order',['id'=>$o['id']]))?>"><?=$o['status']==='PendingPayment'?'Continue payment ↗':'View order →'?></a></td></tr><?php endforeach;?></tbody></table></div>
<?php page_number_links($paging,'orders',['status']);endif;?>
