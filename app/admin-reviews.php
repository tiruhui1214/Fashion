<?php
$showReviewReport=scalar_value($_GET,'view')==='report';
?>
<nav class="admin-review-tabs" aria-label="Reviews and ratings views">
    <a href="<?=e(url('admin',['section'=>'reviews']))?>" <?=$showReviewReport?'':'aria-current="page"'?>>Review moderation</a>
    <a href="<?=e(url('admin',['section'=>'reviews','view'=>'report']))?>" <?=$showReviewReport?'aria-current="page"':''?>>Review report</a>
</nav>
<?php
if($showReviewReport){
    require __DIR__.'/admin-review-report.php';
    return;
}

require_once __DIR__.'/review-photos.php';
require_once __DIR__.'/review-replies.php';
$search=scalar_value($_GET,'search');$visibility=scalar_value($_GET,'visibility');$where=[];$params=[];
if($search!==''){$where[]='(p.name LIKE ? OR u.name LIKE ? OR r.comment LIKE ?)';$params=array_fill(0,3,'%'.$search.'%');}
if(in_array($visibility,['visible','hidden'],true)){$where[]='r.is_hidden=?';$params[]=$visibility==='hidden'?1:0;}
if($visibility==='visible')$where[]='r.customer_deleted=0';
$reviewWhere=$where?' WHERE '.implode(' AND ',$where):'';$reviewPaging=admin_page_window((int)(one('SELECT COUNT(*) n FROM reviews r JOIN products p ON p.id=r.product_id JOIN users u ON u.id=r.user_id'.$reviewWhere,$params)['n']??0),$_GET['list_page']??1);
$reviews=all('SELECT r.*,p.name product_name,u.name customer_name,a.name moderator_name FROM reviews r JOIN products p ON p.id=r.product_id JOIN users u ON u.id=r.user_id LEFT JOIN users a ON a.id=r.moderated_by_admin_id'.$reviewWhere.' ORDER BY r.id DESC LIMIT '.$reviewPaging['size'].' OFFSET '.$reviewPaging['offset'],$params);
$reviewPhotos=review_photo_tokens($reviews);
$repliesAvailable=review_replies_available();
$reviewReplies=review_replies_for($reviews);
?>
<form method="get" class="inline-form"><input type="hidden" name="page" value="admin"><input type="hidden" name="section" value="reviews"><label>Product, customer or review<input name="search" value="<?=e($search)?>" maxlength="100"></label><label>Visibility<select name="visibility"><option value="">All</option><option value="visible" <?=$visibility==='visible'?'selected':''?>>Visible</option><option value="hidden" <?=$visibility==='hidden'?'selected':''?>>Hidden</option></select></label><button class="btn btn-outline">Search</button></form>
<section class="admin-card">
    <h2>Review moderation</h2>
    <?php if(!$reviews):?><p>No reviews found.</p><?php endif;?>
    <?php foreach($reviews as $r):?>
    <article class="address-card admin-review-card">
        <h3><?=e($r['product_name'])?> · <?=$r['rating']?> / 5</h3>
        <p class="admin-review-meta"><?=e($r['customer_name'])?> · <span class="badge"><?=$r['customer_deleted']?'Removed by customer':($r['is_hidden']?'Hidden':'Visible')?></span></p>
        <p class="admin-review-comment"><?=e($r['comment'])?></p>
        <div class="admin-review-moderation">
        <?php if(isset($reviewPhotos[$r['id']])):$photoUrl=review_photo_url($reviewPhotos[$r['id']]);?>
        <a class="admin-review-photo" href="<?=e($photoUrl)?>" data-review-photo-open aria-label="Enlarge review photo by <?=e($r['customer_name'])?>"><img src="<?=e($photoUrl)?>" alt="Review photo by <?=e($r['customer_name'])?>" width="96" height="96" loading="lazy"></a>
        <?php endif;?>
        <?php if($r['moderated_at']):?>
        <small>Last moderation: <?=e($r['moderator_name']??'Former administrator')?> · <?=e($r['moderated_at'])?></small>
        <?php endif;?>
        <form method="post">
            <?php admin_hidden('admin_review_moderate','reviews',(int)$r['id']);?>
            <input type="hidden" name="hidden" value="<?=$r['is_hidden']?0:1?>">
            <button class="btn btn-outline"><?=$r['is_hidden']?'Restore review':'Hide review'?></button>
        </form>
        </div>
        <?php if($repliesAvailable && !$r['customer_deleted']):
            $reply=$reviewReplies[$r['id']]??null;
            $restoreReply=($old['action']??'')==='admin_review_reply_save' && (int)($old['id']??0)===(int)$r['id'];
        ?>
            <?php if($reply!==null):?><p><strong>HIFIVE reply</strong><br><?=nl2br(e($reply))?></p><?php endif;?>
            <?php if(!$r['is_hidden']):?>
            <details <?=$restoreReply?'open':''?>>
                <summary class="admin-review-reply-link"><?=$reply===null?'Reply':'Edit reply'?></summary>
                <form method="post" class="form-grid">
                    <?php admin_hidden('admin_review_reply_save','reviews',(int)$r['id']);?>
                    <label>Public reply<textarea name="reply" rows="3" maxlength="1500" required><?=e($restoreReply?($old['reply']??''):($reply??''))?></textarea></label>
                    <button class="btn"><?=$reply===null?'Post reply':'Save reply'?></button>
                </form>
            </details>
            <?php endif;?>
            <?php if($reply!==null):?>
            <form method="post" data-confirm="Remove this public reply?" data-confirm-title="Remove reply?" data-confirm-label="Remove reply">
                <?php admin_hidden('admin_review_reply_delete','reviews',(int)$r['id']);?>
                <button class="text-button danger">Remove reply</button>
            </form>
            <?php endif;?>
        <?php endif;?>
    </article>
    <?php endforeach;admin_page_links($reviewPaging);?>
</section>
<?php if($reviewPhotos):?>
<dialog class="review-photo-dialog" data-review-photo-dialog aria-label="Review photo">
    <form method="dialog"><button type="submit" aria-label="Close review photo" autofocus>&times;</button></form>
    <img alt="">
</dialog>
<?php endif;?>
