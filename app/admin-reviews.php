<?php
$showReviewReport = scalar_value($_GET, 'view') === 'report';
?>
<nav class="admin-review-tabs" aria-label="Reviews and ratings views">
    <a href="<?= e(url('admin', ['section' => 'reviews'])) ?>" <?= $showReviewReport ? '' : 'aria-current="page"' ?>>Review
        moderation</a>
    <a href="<?= e(url('admin', ['section' => 'reviews', 'view' => 'report'])) ?>"
        <?= $showReviewReport ? 'aria-current="page"' : '' ?>>Review report</a>
</nav>
<?php
if ($showReviewReport) {
    require __DIR__ . '/admin-review-report.php';
    return;
}

require_once __DIR__ . '/review-photos.php';
require_once __DIR__ . '/review-replies.php';
$search = scalar_value($_GET, 'search');
$visibility = scalar_value($_GET, 'visibility');
$where = [];
$params = [];
if ($search !== '') {
    $where[] = '(p.name LIKE ? OR u.name LIKE ? OR r.comment LIKE ?)';
    $params = array_fill(0, 3, '%' . $search . '%');
}
if (in_array($visibility, ['visible', 'hidden'], true)) {
    $where[] = 'r.is_hidden=? AND r.customer_deleted=0';
    $params[] = $visibility === 'hidden' ? 1 : 0;
}
if ($visibility === 'removed')
    $where[] = 'r.customer_deleted=1';
$rating = filter_var($_GET['rating'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 5]]);
if ($rating) {
    $where[] = 'r.rating=?';
    $params[] = $rating;
}
$reviewWhere = $where ? ' WHERE ' . implode(' AND ', $where) : '';
$reviewPaging = admin_page_window((int) (one('SELECT COUNT(*) n FROM reviews r JOIN products p ON p.id=r.product_id JOIN users u ON u.id=r.user_id' . $reviewWhere, $params)['n'] ?? 0), $_GET['list_page'] ?? 1);
$reviews = all('SELECT r.*,p.name product_name,p.active product_active,u.name customer_name,a.name moderator_name FROM reviews r JOIN products p ON p.id=r.product_id JOIN users u ON u.id=r.user_id LEFT JOIN users a ON a.id=r.moderated_by_admin_id' . $reviewWhere . ' ORDER BY r.id DESC LIMIT ' . $reviewPaging['size'] . ' OFFSET ' . $reviewPaging['offset'], $params);
$reviewPhotos = review_photo_tokens($reviews);
$repliesAvailable = review_replies_available();
$reviewReplies = review_replies_for($reviews);
?>
<div class="admin-filter-bar">
    <form method="get" class="inline-form">
        <input type="hidden" name="page" value="admin"><input type="hidden" name="section" value="reviews">
        <label>Product, customer or review<input name="search" value="<?= e($search) ?>" maxlength="100"></label>
        <label>Visibility<select name="visibility">
                <option value="">All</option>
                <?php foreach (['visible' => 'Visible', 'hidden' => 'Hidden', 'removed' => 'Removed by customer'] as $key => $label): ?>
                    <option value="<?= e($key) ?>" <?= $visibility === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select></label>
        <label>Rating<select name="rating">
                <option value="">All ratings</option>
                <?php foreach (range(5, 1) as $stars): ?>
                    <option value="<?= $stars ?>" <?= $rating === $stars ? 'selected' : '' ?>><?= $stars ?> / 5</option>
                <?php endforeach; ?>
            </select></label>
        <button class="btn">Search</button><a class="text-link"
            href="<?= e(url('admin', ['section' => 'reviews'])) ?>">Clear</a>
    </form>
</div>
<section class="admin-card admin-review-register" aria-label="Review moderation">
    <?php if (!$reviews): ?>
        <p>No reviews found.</p><?php endif; ?>
    <?php foreach ($reviews as $r):
        $removed = (bool) $r['customer_deleted'];
        $visible = !$removed && !$r['is_hidden'];
        $reply = $repliesAvailable && !$removed ? ($reviewReplies[$r['id']] ?? null) : null;
        $restoreReply = ($old['action'] ?? '') === 'admin_review_reply_save' && (int) ($old['id'] ?? 0) === (int) $r['id'];
        ?>
        <article class="admin-review-card">
            <header class="review-admin-header">
                <h3><?= e($r['product_name']) ?></h3>
                <strong class="review-admin-rating"><span aria-hidden="true">★</span> <?= (int) $r['rating'] ?> / 5</strong>
                <span><?= e($r['customer_name']) ?> · <time><?= e(date('d M Y', strtotime($r['created_at']))) ?></time></span>
                <span
                    class="badge admin-review-visibility <?= $visible ? 'is-visible' : '' ?>"><?= $removed ? 'Removed by customer' : ($visible ? 'Visible' : 'Hidden') ?></span>
            </header>
            <div class="review-admin-body">
                <?php if (isset($reviewPhotos[$r['id']])):
                    $photoUrl = review_photo_url($reviewPhotos[$r['id']]); ?>
                    <a class="admin-review-photo" href="<?= e($photoUrl) ?>" data-review-photo-open
                        aria-label="Enlarge review photo by <?= e($r['customer_name']) ?>"><img src="<?= e($photoUrl) ?>"
                            alt="Review photo" width="96" height="96" loading="lazy"></a>
                <?php endif; ?>
                <div>
                    <p class="admin-review-comment"><?= e($r['comment']) ?></p>
                    <?php if ($reply !== null): ?>
                        <div class="review-admin-reply"><strong>HIFIVE reply</strong>
                            <p><?= nl2br(e($reply)) ?></p>
                        </div><?php endif; ?>
                </div>
            </div>
            <footer class="review-admin-footer">
                <?php if ($r['moderated_at']): ?><small>Last moderation: <?= e($r['moderator_name'] ?? 'Former administrator') ?>
                        · <?= e($r['moderated_at']) ?></small><?php endif; ?>
                <div class="review-admin-actions">
                    <?php if ($visible && $r['product_active']): ?><a class="text-link"
                            href="<?= e(url('product', ['id' => $r['product_id']])) ?>#reviews">View on product ↗</a><?php endif; ?>
                    <?php if (!$removed): ?>
                        <form method="post"><?php admin_hidden('admin_review_moderate', 'reviews', (int) $r['id']); ?>
                            <input type="hidden" name="hidden" value="<?= $visible ? 1 : 0 ?>">
                            <button class="btn btn-outline"><?= $visible ? 'Hide review' : 'Restore review' ?></button>
                        </form>
                    <?php endif; ?>
                </div>
            </footer>
            <?php if ($repliesAvailable && $visible): ?>
                <details class="review-admin-reply-editor" <?= $restoreReply ? 'open' : '' ?>>
                    <summary class="admin-review-reply-link"><?= $reply === null ? 'Reply' : 'Edit reply' ?></summary>
                    <form method="post" class="form-grid">
                        <?php admin_hidden('admin_review_reply_save', 'reviews', (int) $r['id']); ?>
                        <label>Public reply<textarea name="reply" rows="3" maxlength="1500"
                                required><?= e($restoreReply ? ($old['reply'] ?? '') : ($reply ?? '')) ?></textarea></label>
                        <button class="btn"><?= $reply === null ? 'Post reply' : 'Save reply' ?></button>
                    </form>
                </details><?php endif; ?>
            <?php if ($reply !== null): ?>
                <form method="post" data-confirm="Remove this public reply?" data-confirm-title="Remove reply?"
                    data-confirm-label="Remove reply">
                    <?php admin_hidden('admin_review_reply_delete', 'reviews', (int) $r['id']); ?>
                    <button class="text-button danger">Remove reply</button>
                </form>
            <?php endif; ?>
        </article>
    <?php endforeach;
    page_number_links($reviewPaging, 'admin', ['section', 'search', 'visibility', 'rating'], 'admin-pagination'); ?>
</section>
<?php if ($reviewPhotos): ?>
    <dialog class="review-photo-dialog" data-review-photo-dialog aria-label="Review photo">
        <form method="dialog"><button type="submit" aria-label="Close review photo" autofocus>&times;</button></form>
        <img alt="">
    </dialog>
<?php endif; ?>