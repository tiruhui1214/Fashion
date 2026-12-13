<?php
require_once __DIR__ . '/search-service.php';
$searchText = search_term($_GET['q'] ?? $_GET['search'] ?? '');
$searchItems = [];
$searchFailed = false;
try {
    $searchItems = search_suggestions($searchText);
} catch (Throwable $error) {
    $searchFailed = true;
}
?>
<section class="container section search-page">
    <h1><?= $searchText !== '' ? 'Results for “' . e($searchText) . '”' : 'Search the collection' ?></h1>
    <form method="get" action="index.php"><input type="hidden" name="page" value="search"><label
            for="search-page-input">Search by name, colour, style or occasion</label>
        <div class="search-input-row"><input id="search-page-input" type="search" name="q" maxlength="100"
                value="<?= e($searchText) ?>"><button class="btn">Search</button></div>
    </form>
    <?php if ($searchFailed): ?>
        <p role="status">Search is temporarily unavailable. Please try again.</p><?php elseif ($searchItems): ?>
        <ul class="search-suggestions"><?php foreach ($searchItems as $item): ?>
                <li><a href="<?= e($item['url']) ?>"><img src="<?= e($item['image']) ?>" alt=""
                            loading="lazy"><span><strong><?= e($item['name']) ?></strong><small><?= e($item['department'] . ' / ' . $item['category']) ?></small></span><span><?= e($item['price']) ?></span></a>
                </li><?php endforeach; ?>
        </ul><?php elseif ($searchText !== ''): ?>
        <p>No available pieces found. Try another colour, style or occasion.</p><?php endif; ?>
    <a class="text-link"
        href="<?= e(url('catalog', $searchText !== '' ? ['search' => $searchText] : [])) ?>"><?= $searchText !== '' ? 'View all catalog results' : 'Explore the collection' ?>
        ↗</a>
</section>