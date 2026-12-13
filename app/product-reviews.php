<?php

require_once __DIR__ . '/review-query.php';
require_once __DIR__ . '/review-photos.php';
require_once __DIR__ . '/review-replies.php';
require_once __DIR__ . '/navigation.php';

$reviewFilters = review_filters($_GET);

$pid = (int) $p['id'];
$summary = $productRating ?? review_summary($pid);

$own = $currentUser ? one('SELECT * FROM reviews WHERE product_id=? AND user_id=? AND customer_deleted=0', [$pid, $currentUser['id']]) : null;
$reviewLocked = !empty($own['is_hidden']);

$eligible = $currentUser && one("SELECT o.id FROM orders o JOIN order_items i ON i.order_id=o.id WHERE o.user_id=? AND i.product_id=? AND o.status='Completed' LIMIT 1", [$currentUser['id'], $pid]);

?>

<section class="container section reviews" id="reviews">
    <h2>Reviews</h2>

    <p><strong><?= number_format((float) $summary['average_rating'], 1) ?> / 5</strong> · <?= (int) $summary['review_count'] ?>
        reviews</p>

    <?php

    $reviewQuery = review_public_query($pid, $reviewFilters);

    $reviews = all($reviewQuery['sql'], $reviewQuery['params']);
    $replies = review_replies_for($reviews);
    $reviewPhotos = review_photo_tokens($own ? array_merge($reviews, [$own]) : $reviews);
    $ownPhoto = $reviewPhotos[$own['id'] ?? 0] ?? null;

    $reviewContext = [];

    // Preserve only actual variants/colours belonging to this product.
    
    foreach (($variants ?? []) as $reviewVariant) {

        if (isset($_GET['variant_id']) && is_scalar($_GET['variant_id']) && (string) $_GET['variant_id'] === (string) $reviewVariant['id'])
            $reviewContext['variant_id'] = (int) $reviewVariant['id'];

        if (isset($_GET['color']) && is_string($_GET['color']) && $_GET['color'] === $reviewVariant['color'])
            $reviewContext['color'] = $reviewVariant['color'];

    }

    ?>

    <form method="get" action="index.php#reviews" class="review-controls" data-auto-filter
        aria-label="Filter and sort reviews">

        <input type="hidden" name="page" value="product"><input type="hidden" name="id" value="<?= $pid ?>">

        <?php foreach ($reviewContext as $key => $value): ?><input type="hidden" name="<?= e($key) ?>"
                value="<?= e($value) ?>"><?php endforeach; ?>

        <label>Rating<select name="stars">
                <option value="">All ratings</option><?php for ($rating = 5; $rating >= 1; $rating--): ?>
                    <option value="<?= $rating ?>" <?= $reviewFilters['stars'] === $rating ? 'selected' : '' ?>><?= $rating ?>
                        <?= $rating === 1 ? 'star' : 'stars' ?></option><?php endfor; ?>
            </select></label>

        <label>Sort reviews<select
                name="sort"><?php foreach (['newest' => 'Newest first', 'highest' => 'Highest rating', 'lowest' => 'Lowest rating'] as $key => $label): ?>
                    <option value="<?= $key ?>" <?= $reviewFilters['sort'] === $key ? 'selected' : '' ?>><?= $label ?></option>
                <?php endforeach; ?>
            </select></label>

        <button class="btn btn-outline" type="submit">Apply</button>

    </form>

    <?php if ($reviewFilters['stars'] !== null || $reviewFilters['sort'] !== 'newest'): ?>
        <p class="review-active-filter">
            <?= $reviewFilters['stars'] !== null ? e($reviewFilters['stars'] . '-star reviews') . ' · ' : '' ?>    <?= e(['newest' => 'Newest first', 'highest' => 'Highest rating', 'lowest' => 'Lowest rating'][$reviewFilters['sort']]) ?>
            <a class="text-link" href="<?= e(url('product', ['id' => $pid] + $reviewContext) . '#reviews') ?>">Clear review
                filters</a></p><?php endif; ?>

    <p class="review-results-count" role="status"><?= count($reviews) ?> <?= count($reviews) === 1 ? 'review' : 'reviews' ?> shown
    </p>

    <?php if (!$reviews): ?>
        <p><?= (int) $summary['review_count'] === 0 ? 'No published reviews yet.' : 'No reviews match this rating. Choose another rating or clear the review filters.' ?>
        </p><?php endif; ?>

    <?php $ownShown = false;
    foreach ($reviews as $r): ?>
        <article class="review"><strong><?= e($r['name']) ?></strong><span><?= str_repeat('★', (int) $r['rating']) ?></span>
            <p><?= e($r['comment']) ?></p>
            <?php if (isset($reviewPhotos[$r['id']])):
                $photoUrl = review_photo_url($reviewPhotos[$r['id']]); ?>
                <a class="review-photo-link" href="<?= e($photoUrl) ?>" data-review-photo-open
                    aria-label="Enlarge review photo by <?= e($r['name']) ?>">
                    <img class="review-photo-thumb" src="<?= e($photoUrl) ?>" alt="Review photo by <?= e($r['name']) ?>" width="96"
                        height="96" loading="lazy">
                </a>
            <?php endif; ?>
            <?php if (isset($replies[$r['id']])): ?>
                <div class="review-reply"><strong>HIFIVE reply</strong>
                    <p><?= e($replies[$r['id']]) ?></p>
                </div>
            <?php endif; ?>
            <?php if ($own && (int) $own['id'] === (int) $r['id']):
                $ownShown = true;
                require __DIR__ . '/review-editor.php'; endif; ?>
        </article><?php endforeach; ?>

    <?php if (array_intersect_key($reviewPhotos, array_flip(array_column($reviews, 'id')))): ?>
        <dialog class="review-photo-dialog" data-review-photo-dialog aria-label="Review photo">
            <form method="dialog"><button type="submit" aria-label="Close review photo" autofocus>&times;</button></form>
            <img alt="">
        </dialog>
    <?php endif; ?>

    <?php if (!$ownShown): ?>
        <?php if ($own): ?>
            <div class="review review-own-summary">
                <h3>Your review</h3>
                <p><?= e((string) $own['rating']) ?> / 5 ·
                    <?= e($reviewLocked ? $own['comment'] : mb_strimwidth($own['comment'], 0, 120, '…')) ?>        <?php if ($ownPhoto && !$reviewLocked): ?>
                        · 1 photo<?php endif; ?></p>
                <?php if ($reviewLocked): ?>
                    <?php if ($ownPhoto): ?><img class="review-photo-thumb" src="<?= e(review_photo_url($ownPhoto)) ?>"
                            alt="Your review photo" width="96" height="96"><?php endif; ?>
                    <?php if (review_awaits_moderation($own)): ?>
                        <p class="notice info"><strong>Pending moderation</strong><br>Your new review will be visible to shoppers after
                            an administrator approves it.</p>
                    <?php else: ?>
                        <p class="notice info"><strong>Hidden by admin</strong><br>An administrator has hidden your review. Shoppers
                            can’t see it, and you can’t edit it until the review is restored.</p>
                    <?php endif; ?>
                <?php endif; ?>
                <?php require __DIR__ . '/review-editor.php'; ?>
            </div>
        <?php elseif ($eligible): require __DIR__ . '/review-editor.php'; ?>
        <?php elseif ($currentUser): ?>
            <p>Reviews are available after a completed purchase of this product.</p>
        <?php else: ?><a
                href="<?= e(navigation_login_url('customer', url('product', array_merge(['id' => $pid], array_filter(array_intersect_key($_GET, array_flip(['stars', 'sort', 'variant_id', 'color', 'from'])), fn($value) => is_scalar($value)))) . '#reviews')) ?>">Sign
                in to review a completed purchase.</a>
        <?php endif; ?>
    <?php endif; ?>
</section>