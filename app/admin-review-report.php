<?php
$period = scalar_value($_GET, 'period') === 'all' ? 'all' : 'recent';
$productSearch = mb_substr(trim(scalar_value($_GET, 'report_search')), 0, 100);
$sortModes = [
    'count' => ['Most reviewed', 'review_count DESC, average_rating DESC'],
    'high' => ['Highest rated', 'average_rating DESC, review_count DESC'],
    'low' => ['Lowest rated', 'average_rating ASC, review_count DESC'],
];
$sort = scalar_value($_GET, 'report_sort', 'count');
if (!isset($sortModes[$sort]))
    $sort = 'count';

$where = 'WHERE r.is_hidden=0 AND r.customer_deleted=0';
$params = [];
if ($period === 'recent') {
    $where .= ' AND r.created_at>=?';
    $params[] = (new DateTimeImmutable('today'))->modify('-29 days')->format('Y-m-d H:i:s');
}

$distribution = array_fill(1, 5, 0);
$totalReviews = $totalStars = 0;
foreach (all("SELECT r.rating, COUNT(*) review_count FROM reviews r $where GROUP BY r.rating", $params) as $group) {
    $rating = (int) $group['rating'];
    $count = (int) $group['review_count'];
    $distribution[$rating] = $count;
    $totalReviews += $count;
    $totalStars += $rating * $count;
}

$productSource = "FROM reviews r JOIN products p ON p.id=r.product_id $where";
if ($productSearch !== '') {
    $productSource .= " AND p.name LIKE ? ESCAPE '!'";
    $params[] = '%' . strtr($productSearch, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
}
$productCount = (int) (one("SELECT COUNT(DISTINCT p.id) n $productSource", $params)['n'] ?? 0);
$paging = admin_page_window($productCount, $_GET['list_page'] ?? 1);
$ranking = $sortModes[$sort][1];
$products = all(
    "SELECT p.id, p.name, AVG(r.rating) average_rating, COUNT(*) review_count $productSource
     GROUP BY p.id, p.name ORDER BY $ranking, p.name ASC, p.id ASC
     LIMIT {$paging['size']} OFFSET {$paging['offset']}",
    $params
);
?>
<section class="admin-card admin-review-report" aria-labelledby="review-overview-title">
    <h2 id="review-overview-title">Rating overview</h2>
    <p class="admin-review-report-score">
        <strong><?= $totalReviews ? number_format($totalStars / $totalReviews, 1) . ' / 5' : 'No ratings yet' ?></strong>
        <span><?= $totalReviews ?> published <?= $totalReviews === 1 ? 'review' : 'reviews' ?></span>
    </p>
    <dl class="admin-review-distribution" aria-label="Published reviews by rating">
        <?php for ($stars = 5; $stars >= 1; $stars--): ?>
            <div>
                <dt><?= $stars ?>     <?= $stars === 1 ? 'star' : 'stars' ?></dt>
                <dd><?= $distribution[$stars] ?></dd>
            </div>
        <?php endfor; ?>
    </dl>
</section>
<section class="admin-card admin-review-report" aria-labelledby="product-ratings-title">
    <h2 id="product-ratings-title">Product ratings</h2>
    <form method="get" class="inline-form">
        <input type="hidden" name="page" value="admin">
        <input type="hidden" name="section" value="reviews">
        <input type="hidden" name="view" value="report">
        <label>Date range
            <select name="period">
                <option value="recent" <?= $period === 'recent' ? 'selected' : '' ?>>Last 30 days</option>
                <option value="all" <?= $period === 'all' ? 'selected' : '' ?>>All time</option>
            </select>
        </label>
        <label>Search products
            <input type="search" name="report_search" value="<?= e($productSearch) ?>" maxlength="100">
        </label>
        <label>Sort by
            <select name="report_sort">
                <?php foreach ($sortModes as $value => [$label]): ?>
                    <option value="<?= e($value) ?>" <?= $sort === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <button type="submit" class="btn btn-outline">Apply</button>
    </form>
    <?php if (!$products): ?>
        <p><?= $productSearch !== '' ? 'No products match your search.' : 'No published reviews in this date range.' ?></p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="admin-review-rankings">
                <thead>
                    <tr>
                        <th scope="col">Product</th>
                        <th scope="col">Average rating</th>
                        <th scope="col">Published reviews</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($products as $product): ?>
                        <tr>
                            <th scope="row"><?= e($product['name']) ?></th>
                            <td><?= number_format((float) $product['average_rating'], 1) ?> / 5</td>
                            <td><?= (int) $product['review_count'] ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php page_number_links($paging, 'admin', ['section', 'view', 'period', 'report_search', 'report_sort'], 'admin-pagination'); ?>
    <?php endif; ?>
</section>