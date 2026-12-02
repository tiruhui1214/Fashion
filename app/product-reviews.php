<?php

require_once __DIR__.'/review-query.php';
require_once __DIR__.'/review-photos.php';
require_once __DIR__.'/review-replies.php';
require_once __DIR__.'/navigation.php';

$reviewFilters=review_filters($_GET);

$pid=(int)$p['id'];$summary=$productRating??review_summary($pid);

$own=$currentUser?one('SELECT * FROM reviews WHERE product_id=? AND user_id=? AND customer_deleted=0',[$pid,$currentUser['id']]):null;

$eligible=$currentUser&&one("SELECT o.id FROM orders o JOIN order_items i ON i.order_id=o.id WHERE o.user_id=? AND i.product_id=? AND o.status='Completed' LIMIT 1",[$currentUser['id'],$pid]);

?>

<section class="container section reviews" id="reviews"><p class="eyebrow">YOUR EVERYDAY STORIES</p><h2>Reviews</h2>

<p><strong><?=number_format((float)$summary['average_rating'],1)?> / 5</strong> · <?=(int)$summary['review_count']?> reviews</p>

<?php

$reviewQuery=review_public_query($pid,$reviewFilters);

$reviews=all($reviewQuery['sql'],$reviewQuery['params']);
$replies=review_replies_for($reviews);
$reviewPhotos=review_photo_tokens($own?array_merge($reviews,[$own]):$reviews);
$ownPhoto=$reviewPhotos[$own['id']??0]??null;

$reviewContext=[];

// Preserve only actual variants/colours belonging to this product.

foreach(($variants??[]) as $reviewVariant){

    if(isset($_GET['variant_id'])&&is_scalar($_GET['variant_id'])&&(string)$_GET['variant_id']===(string)$reviewVariant['id'])$reviewContext['variant_id']=(int)$reviewVariant['id'];

    if(isset($_GET['color'])&&is_string($_GET['color'])&&$_GET['color']===$reviewVariant['color'])$reviewContext['color']=$reviewVariant['color'];

}

?>

<form method="get" action="index.php#reviews" class="review-controls" data-auto-filter aria-label="Filter and sort reviews">

<input type="hidden" name="page" value="product"><input type="hidden" name="id" value="<?=$pid?>">

<?php foreach($reviewContext as $key=>$value):?><input type="hidden" name="<?=e($key)?>" value="<?=e($value)?>"><?php endforeach;?>

<label>Rating<select name="stars"><option value="">All ratings</option><?php for($rating=5;$rating>=1;$rating--):?><option value="<?=$rating?>" <?=$reviewFilters['stars']===$rating?'selected':''?>><?=$rating?> <?=$rating===1?'star':'stars'?></option><?php endfor;?></select></label>

<label>Sort reviews<select name="sort"><?php foreach(['newest'=>'Newest first','highest'=>'Highest rating','lowest'=>'Lowest rating'] as $key=>$label):?><option value="<?=$key?>" <?=$reviewFilters['sort']===$key?'selected':''?>><?=$label?></option><?php endforeach;?></select></label>

<button class="btn btn-outline" type="submit">Apply</button>

</form>

<?php if($reviewFilters['stars']!==null||$reviewFilters['sort']!=='newest'):?><p class="review-active-filter"><?= $reviewFilters['stars']!==null?e($reviewFilters['stars'].'-star reviews').' · ':''?><?=e(['newest'=>'Newest first','highest'=>'Highest rating','lowest'=>'Lowest rating'][$reviewFilters['sort']])?> <a class="text-link" href="<?=e(url('product',['id'=>$pid]+$reviewContext).'#reviews')?>">Clear review filters</a></p><?php endif;?>

<p class="review-results-count" role="status"><?=count($reviews)?> <?=count($reviews)===1?'review':'reviews'?> shown</p>

<?php if(!$reviews):?><p><?=(int)$summary['review_count']===0?'No published reviews yet.':'No reviews match this rating. Choose another rating or clear the review filters.'?></p><?php endif;?>

<?php foreach($reviews as $r):?><article class="review"><strong><?=e($r['name'])?></strong><span><?=str_repeat('★',(int)$r['rating'])?></span><p><?=e($r['comment'])?></p>
<?php if(isset($reviewPhotos[$r['id']])):$photoUrl=review_photo_url($reviewPhotos[$r['id']]);?>
<a class="review-photo-link" href="<?=e($photoUrl)?>" data-review-photo-open aria-label="Enlarge review photo by <?=e($r['name'])?>">
    <img class="review-photo-thumb" src="<?=e($photoUrl)?>" alt="Review photo by <?=e($r['name'])?>" width="96" height="96" loading="lazy">
</a>
<?php endif;?>
<?php if(isset($replies[$r['id']])):?>
<div class="review-reply"><strong>HIFIVE reply</strong><p><?=e($replies[$r['id']])?></p></div>
<?php endif;?></article><?php endforeach;?>

<?php if(array_intersect_key($reviewPhotos,array_flip(array_column($reviews,'id')))):?>
<dialog class="review-photo-dialog" data-review-photo-dialog aria-label="Review photo">
    <form method="dialog"><button type="submit" aria-label="Close review photo" autofocus>&times;</button></form>
    <img alt="">
</dialog>
<?php endif;?>

<?php if($eligible):?>

<?php if($own&&$own['is_hidden']):?><p class="notice info">Your review is hidden by moderation. Editing it does not automatically publish it.</p><?php endif;?>

<form method="post" enctype="multipart/form-data" class="form-grid narrow"><?=token()?><input type="hidden" name="action" value="review"><input type="hidden" name="product_id" value="<?=$pid?>"><fieldset class="rating-field"><legend>Your rating</legend><div class="rating-stars"><?php for($i=5;$i>=1;$i--):?><label class="rating-choice"><input type="radio" name="rating" value="<?=$i?>" required <?=(int)($old['rating']??$own['rating']??5)===$i?'checked':''?>><span aria-hidden="true">★</span><span class="sr-only"><?=$i?> <?=$i===1?'star':'stars'?></span></label><?php endfor;?></div></fieldset><label>Your review<textarea name="comment" maxlength="1500" required><?=old('comment',$own['comment']??'')?></textarea></label>
<?php if($ownPhoto || review_photo_upload_enabled()):?>
<fieldset class="review-photo-field" data-review-photo>
<legend>Review photo (optional)</legend>
<?php if($ownPhoto):?>
<img class="review-photo-thumb" src="<?=e(review_photo_url($ownPhoto))?>" alt="Current review photo" width="96" height="96">
<label class="checkbox"><input type="checkbox" name="remove_review_photo" value="1"> Remove current photo</label>
<?php endif;?>
<?php if(review_photo_upload_enabled()):?>
<label><?=$ownPhoto?'Choose replacement photo':'Choose a photo'?><input type="file" name="review_photo" accept="image/jpeg,image/png,image/webp" aria-describedby="review-photo-limits"></label>
<small id="review-photo-limits">One JPG, PNG or WebP, up to 5 MB and 16 megapixels. Only upload a photo you’re comfortable sharing publicly.</small>
<img class="review-photo-thumb" alt="Selected review photo preview" width="96" height="96" data-review-photo-preview hidden>
<?php endif;?>
</fieldset>
<?php endif;?>
<button class="btn"><?=$own?'Update review':'Save review'?></button></form>

<?php elseif($currentUser):?><p>Reviews are available after a completed purchase of this product.</p><?php else:?><a href="<?=e(navigation_login_url('customer',url('product',array_merge(['id'=>$pid],array_filter(array_intersect_key($_GET,array_flip(['stars','sort','variant_id','color','from'])),fn($value)=>is_scalar($value)))).'#reviews'))?>">Sign in to review a completed purchase.</a><?php endif;?>

<?php if($own):?><form method="post" data-confirm="Delete your review?"><?=token()?><input type="hidden" name="action" value="review_delete"><input type="hidden" name="product_id" value="<?=$pid?>"><button class="text-button">Delete my review</button></form><?php endif;?></section>
