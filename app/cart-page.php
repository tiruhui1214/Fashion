<?php
require_once __DIR__.'/cart-service.php';
$uid=(int)$currentUser['id'];$pendingPayment=stripe_pending_order($uid);
$allRows=cart_rows($uid);$rows=array_values(array_filter($allRows,fn($r)=>(bool)$r['is_selected']));$quote=checkout_quote($rows);
$unavailable=(bool)array_filter($rows,fn($r)=>!$r['active']||(int)$r['quantity']>(int)$r['stock']);
$variantOptions=$pendingPayment?[]:cart_variant_options($allRows);
$isDrawer=false;$cartSelectionId='cart-selection';
?>
<section class="container section cart-page"><header class="commerce-heading"><p class="eyebrow">YOUR EVERYDAY, SELECTED</p><h1>Your shopping bag<span>.</span></h1><p>A few good things, chosen by you.</p></header>
<?php if($pendingPayment):?><div class="empty-state"><h2>Checkout in progress.</h2><p>Finish or cancel the unpaid checkout before changing your bag.</p><a class="btn" href="<?=e(url('payment',['order'=>$pendingPayment['id']]))?>">Continue payment ↗</a></div>
<?php elseif(!$allRows):?><div class="empty-state"><h2>Your bag is waiting.</h2><a class="btn" href="<?=e(url('catalog'))?>">Explore the collection ↗</a></div>
<?php else:?><div class="cart-page-shell"><div class="drawer-cart-body"><form method="post" action="<?=e(url('cart'))?>" id="<?=$cartSelectionId?>" class="drawer-selection"><?=token()?><input type="hidden" name="action" value="cart_select"><label class="checkbox"><input type="checkbox" data-select-all <?=count($rows)===count($allRows)?'checked':''?>>Select all</label><button class="bag-update">Update selection</button></form>
<?php require __DIR__.'/cart-items.php';?>
<?php if($rows):require_once __DIR__.'/recommendations.php';?><section class="cart-page-recommendations"><h2>Complete your selection.</h2><?php render_recommendations(recommendations([], '', [], $rows));?></section><?php endif;?>
<a class="text-link bag-continue" href="<?=e(url('catalog'))?>">Continue shopping ↗</a></div><?php require __DIR__.'/cart-summary.php';?></div><?php endif;?></section>
