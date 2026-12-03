<?php if(in_array($page,['cart','checkout'],true)){require __DIR__.'/shop-checkout.php';return;} $uid=(int)$currentUser['id']; ?>
<?php if($page==='wishlist'):?><section class="container section wishlist-space"><?php else:require __DIR__.'/account-shell-start.php';endif;?>
<section class="shop-page account-shop-content <?=$page==='order'?'order-detail-page':''?>">
<?php if($page==='wishlist'):?><p class="eyebrow">YOUR PERSONAL EDIT</p><h1>Saved for later.</h1><?php $products=all('SELECT p.*,c.department FROM wishlist w JOIN products p ON p.id=w.product_id JOIN categories c ON c.id=p.category_id WHERE w.user_id=? AND p.active=1',[$uid]);?><p class="wishlist-count" data-wishlist-count aria-live="polite"><?=count($products)?> saved <?=count($products)===1?'piece':'pieces'?></p><div class="product-grid" data-wishlist-grid <?=$products?'':'hidden'?>><?php foreach($products as $p):$p['is_saved']=true;product_card($p);endforeach;?></div><div class="empty-state wishlist-empty" data-wishlist-empty <?=$products?'hidden':''?>><h2>Your wishlist is waiting.</h2><p>Save pieces you love with the heart button.</p><a class="btn" href="<?=e(url('catalog'))?>">Explore the collection</a></div>
<?php elseif($page==='orders'):
    $orderFilters = [
        '' => ['All orders', []],
        'awaiting-payment' => ['Awaiting payment', ['PendingPayment']],
        'in-progress' => ['In progress', ['Confirmed', 'Processing', 'Shipped']],
        'completed' => ['Completed', ['Completed']],
        'closed' => ['Closed', ['Cancelled', 'Expired', 'PaymentFailed']],
    ];
    $orderFilter = scalar_value($_GET, 'status');
    if (!isset($orderFilters[$orderFilter])) $orderFilter = '';
    $orderStatuses = $orderFilters[$orderFilter][1];
    $statusClause = $orderStatuses ? ' AND status IN ('.implode(',', array_fill(0, count($orderStatuses), '?')).')' : '';
    $orders = all('SELECT * FROM orders WHERE user_id=?'.$statusClause.' ORDER BY id DESC', [$uid, ...$orderStatuses]);
?>
<p class="eyebrow">YOUR HIFIVE</p><h1>Your orders.</h1>
<form method="get" action="index.php" class="order-status-filter" data-auto-filter>
    <input type="hidden" name="page" value="orders">
    <label>Status
        <select name="status">
            <?php foreach($orderFilters as $value => [$label]):?>
            <option value="<?=e($value)?>" <?=$value===$orderFilter?'selected':''?>><?=e($label)?></option>
            <?php endforeach;?>
        </select>
    </label>
    <noscript><button type="submit" class="btn btn-outline">Apply</button></noscript>
</form>
<?php if(!$orders):?>
<div class="empty-state">
    <?php if($orderFilter!==''):?>
    <p>No orders match this status.</p><a class="text-link" href="<?=e(url('orders'))?>">View all orders</a>
    <?php else:?>
    <p>No orders yet.</p><a class="btn" href="<?=e(url('catalog'))?>">Explore the collection</a>
    <?php endif;?>
</div>
<?php else:?>
<div class="table-wrap"><table class="account-orders-table">
    <thead><tr><th>Order</th><th>Placed</th><th>Total</th><th>Status</th><th>Action</th></tr></thead>
    <tbody><?php foreach($orders as $o):?>
        <tr><td data-label="Order"><?=e($o['reference'])?></td><td data-label="Placed"><?=e($o['created_at'])?></td><td data-label="Total"><?=money($o['total'])?></td><td data-label="Status"><span class="badge"><?=e($o['status']==='PendingPayment'?'Pending payment':$o['status'])?></span></td><td data-label="Action"><a href="<?=e(url('order',['id'=>$o['id']]))?>">View order →</a></td></tr>
    <?php endforeach;?></tbody>
</table></div>
<?php endif;?>
<?php elseif($page==='order'):require __DIR__.'/order-detail.php';?>
<?php endif;?>
</section>
<?php if($page==='wishlist'):?></section><?php else:require __DIR__.'/account-shell-end.php';endif;?>
