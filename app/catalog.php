<?php if ($page === 'catalog'):
    $department = (is_string($_GET['department'] ?? null) ? $_GET['department'] : '');
    if (!in_array($department, ['Women', 'Men', 'Kids'], true))
        $department = '';
    require_once __DIR__ . '/search-service.php';
    require_once __DIR__ . '/admin-pagination.php';
    $filterValues = static function ($value): array {
        return array_slice(array_values(array_unique(array_filter(
            array_map(static fn($item) => is_scalar($item) ? trim((string) $item) : '', (array) $value),
            static fn($item) => $item !== '' && strlen($item) <= 100
        ))), 0, 50);
    };
    $chosen = [];
    foreach (['category', 'color', 'size', 'kids_audience'] as $key)
        $chosen[$key] = $filterValues($_GET[$key] ?? []);
    $chosen['category'] = array_values(array_filter($chosen['category'], static fn($id) => ctype_digit($id) && (int) $id > 0));
    $chosen['kids_audience'] = array_values(array_intersect($chosen['kids_audience'], ['Boys', 'Girls']));
    $categoryRow = count($chosen['category']) === 1 ? one('SELECT * FROM categories WHERE id=?', [(int) $chosen['category'][0]]) : null;
    if ($categoryRow && $department && $categoryRow['department'] !== $department)
        $categoryRow = null;
    if ($categoryRow)
        $department = $categoryRow['department'];
    $scope = $categoryRow ? 'category_' . $categoryRow['id'] : ($department ? 'department_' . strtolower($department) : 'all');
    $chosen['size'] = array_values(array_intersect($chosen['size'], department_size_options($department)));
    $kidsAudienceAvailable = $department === 'Kids' && one("SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='products' AND COLUMN_NAME='kids_audience'") !== null;
    if (!$kidsAudienceAvailable)
        $chosen['kids_audience'] = [];
    $addFilter = static function (&$conditions, &$parameters, $column, $values): void {
        if (!$values)
            return;
        $conditions[] = $column . ' IN (' . implode(',', array_fill(0, count($values), '?')) . ')';
        array_push($parameters, ...$values);
    };
    $search = search_term($_GET['search'] ?? '');
    $where = ['p.active=1', 'EXISTS (SELECT 1 FROM variants available_variant WHERE available_variant.product_id=p.id AND available_variant.active=1)'];
    $params = [];
    if ($department !== '') {
        $where[] = 'c.department=?';
        $params[] = $department;
    }
    if ($search !== '') {
        $where[] = search_predicate();
        $params = array_merge($params, search_parameters($search));
    }
    $addFilter($where, $params, 'c.id', $chosen['category']);
    $addFilter($where, $params, 'p.kids_audience', $chosen['kids_audience']);
    // Match each size to the department of the result, including in Shop all.
    $adultSizes = "'" . implode("','", department_size_options('Women')) . "'";
    $kidsSizes = "'" . implode("','", department_size_options('Kids')) . "'";
    if ($chosen['color'] || $chosen['size']) {
        $variantWhere = ['v.product_id=p.id', 'v.active=1', 'v.stock>0', "((c.department='Kids' AND v.size IN ($kidsSizes)) OR (c.department IN ('Men','Women') AND v.size IN ($adultSizes)))"];
        $addFilter($variantWhere, $params, 'v.color', $chosen['color']);
        $addFilter($variantWhere, $params, 'v.size', $chosen['size']);
        $where[] = 'EXISTS(SELECT 1 FROM variants v WHERE ' . implode(' AND ', $variantWhere) . ')';
    }
    $minPrice = is_numeric($_GET['min_price'] ?? null) ? max(0, (int) floor((float) $_GET['min_price'])) : null;
    $maxPrice = is_numeric($_GET['max_price'] ?? null) ? max(0, (int) ceil((float) $_GET['max_price'])) : null;
    if ($minPrice !== null && $maxPrice !== null && $minPrice > $maxPrice)
        [$minPrice, $maxPrice] = [$maxPrice, $minPrice];
    if ($minPrice !== null) {
        $where[] = 'p.price>=?';
        $params[] = $minPrice;
    }
    if ($maxPrice !== null) {
        $where[] = 'p.price<=?';
        $params[] = $maxPrice;
    }
    $count = (int) (one('SELECT COUNT(*) n FROM products p JOIN categories c ON c.id=p.category_id WHERE ' . implode(' AND ', $where), $params)['n'] ?? 0);
    if (!empty($catalogCountOnly)) {
        echo json_encode(['count' => $count]);
        return;
    }
    $catalogBanner = catalog_banner($scope);
    $sorts = ['new' => 'p.id DESC', 'price_asc' => 'p.price ASC,p.id', 'price_desc' => 'p.price DESC,p.id', 'name' => 'p.name ASC,p.id'];
    $sort = (is_string($_GET['sort'] ?? null) ? $_GET['sort'] : 'new');
    $catalogPaging = admin_page_window($count, $_GET['list_page'] ?? 1, 12);
    $products = all('SELECT p.*,c.department FROM products p JOIN categories c ON c.id=p.category_id WHERE ' . implode(' AND ', $where) . ' ORDER BY ' . ($sorts[$sort] ?? $sorts['new']) . ' LIMIT ' . $catalogPaging['size'] . ' OFFSET ' . $catalogPaging['offset'], $params);
    ?>
    <section class="catalog-banner container" style="--banner-text:<?= e($catalogBanner['text_color']) ?>"
        aria-label="<?= e($catalogBanner['heading']) ?> collection banner">
        <picture><?php if ($catalogBanner['mobile_image']): ?>
                <source media="(max-width:640px)" srcset="<?= e(safe_image($catalogBanner['mobile_image'])) ?>"><?php endif; ?><img
                src="<?= e(safe_image($catalogBanner['image'])) ?>" alt="" fetchpriority="high">
        </picture>
        <div class="catalog-banner-shade"></div>
        <div class="catalog-banner-copy">
            <h1><?= e($search !== '' ? 'Search: ' . $search : $catalogBanner['heading']) ?></h1>
            <?php if ($search === '' && trim((string) $catalogBanner['subtitle']) !== ''): ?>
                <p><?= e($catalogBanner['subtitle']) ?></p><?php endif; ?>
        </div>
    </section>
    <section class="container">
        <?php
        $categories = [];
        foreach (all('SELECT id,department,name FROM categories ORDER BY department,name') as $row) {
            if (!$department || $row['department'] === $department)
                $categories[$row['id']] = $department ? $row['name'] : $row['department'] . ' / ' . $row['name'];
        }
        $colours = array_column(all('SELECT DISTINCT v.color FROM variants v JOIN products p ON p.id=v.product_id JOIN categories c ON c.id=p.category_id WHERE v.active=1 AND p.active=1' . ($department ? ' AND c.department=?' : '') . ' ORDER BY v.color', $department ? [$department] : []), 'color');
        $groups = ['category' => ['Product type', $categories], 'size' => ['Size', array_combine(department_size_options($department), department_size_options($department))], 'color' => ['Colour', array_combine($colours, $colours)]];
        if ($kidsAudienceAvailable)
            $groups['kids_audience'] = ['Kids collection', ['Boys' => 'Boys', 'Girls' => 'Girls']];
        $activeFilters = array_sum(array_map('count', $chosen)) + ((int) ($minPrice !== null || $maxPrice !== null));
        $filterQuery = ['department' => $department, 'search' => $search, 'sort' => $sort];
        foreach ($chosen as $key => $values)
            if ($values)
                $filterQuery[$key] = $values;
        if ($minPrice !== null)
            $filterQuery['min_price'] = $minPrice;
        if ($maxPrice !== null)
            $filterQuery['max_price'] = $maxPrice;
        $priceCeiling = max(1, (int) ceil((float) (one('SELECT MAX(p.price) ceiling FROM products p JOIN categories c ON c.id=p.category_id WHERE p.active=1' . ($department ? ' AND c.department=?' : ''), $department ? [$department] : [])['ceiling'] ?? 0)), (int) ceil($maxPrice ?? 0), (int) ceil($minPrice ?? 0));
        ?>
        <div class="catalog-toolbar catalog-refined-toolbar">
            <div class="catalog-inline-search"><label class="sr-only" for="catalog-search">Search products</label><input
                    id="catalog-search" type="search" name="search" form="catalog-filter-form" placeholder="Search products"
                    value="<?= e($search) ?>"><button class="btn btn-outline" type="submit"
                    form="catalog-filter-form">Search</button></div>
            <div class="catalog-toolbar-actions">
                <?php $sortLabels = ['new' => 'Newest first', 'price_asc' => 'Price: low to high', 'price_desc' => 'Price: high to low', 'name' => 'Name']; ?>
                <details class="catalog-sort-menu">
                    <summary>Sort by</summary>
                    <div><?php foreach ($sortLabels as $key => $label): ?><a data-sort-option="<?= e($key) ?>"
                                data-sort-label="<?= e($label) ?>"
                                href="<?= e(url('catalog', array_replace($filterQuery, ['sort' => $key, 'list_page' => 1]))) ?>"
                                <?= ($sort === $key || ($key === 'new' && !isset($sortLabels[$sort]))) ? 'aria-current="true"' : '' ?>><?= e($label) ?><span
                                    class="sort-check" aria-hidden="true">✓</span></a><?php endforeach; ?></div>
                </details>
                <button type="button" class="btn btn-outline" data-filter-open
                    hidden>Filter<?= $activeFilters ? ' (' . $activeFilters . ')' : '' ?></button>
            </div>
        </div>
        <section class="filter-panel catalog-check-filters" data-filter-surface>
            <header class="shop-drawer-header">
                <h2 id="filter-drawer-title">Filter</h2><button type="button" data-drawer-close aria-label="Close filters"
                    hidden>&times;</button>
            </header>
            <form class="filters" id="catalog-filter-form" method="get" action="index.php">
                <input type="hidden" name="page" value="catalog"><input type="hidden" name="department"
                    value="<?= e($department) ?>"><input type="hidden" name="sort" value="<?= e($sort) ?>">
                <div class="catalog-filter-fields">
                    <div class="catalog-draft-chips filter-chips" data-filter-chips hidden></div>
                    <?php foreach ($groups as $key => [$label, $options]): ?>
                        <details <?= $key === 'category' || $chosen[$key] ? 'open' : '' ?>>
                            <summary><?= e($label) ?></summary>
                            <div role="group" aria-label="<?= e($label) ?>"><?php foreach ($options as $value => $option): ?>
                                    <label><input type="checkbox" name="<?= e($key) ?>[]" value="<?= e($value) ?>"
                                            <?= in_array((string) $value, $chosen[$key], true) ? 'checked' : '' ?>><?= e($option) ?></label>
                                <?php endforeach; ?>
                            </div>
                        </details>
                    <?php endforeach; ?>
                    <details <?= ($minPrice !== null || $maxPrice !== null) ? 'open' : '' ?>>
                        <summary>Price · RM</summary>
                        <div class="catalog-price-range">
                            <label><span>Minimum</span><output data-price-label="min"></output><input type="range" data-price="min"
                                    min="0" max="<?= $priceCeiling ?>" step="1" value="<?= e($minPrice ?? 0) ?>"></label>
                            <label><span>Maximum</span><output data-price-label="max"></output><input type="range" data-price="max"
                                    min="0" max="<?= $priceCeiling ?>" step="1"
                                    value="<?= e($maxPrice ?? $priceCeiling) ?>"></label>
                        </div>
                        <input type="hidden" name="min_price" value="<?= e($minPrice ?? '') ?>"
                            <?= $minPrice === null ? 'disabled' : '' ?>>
                        <input type="hidden" name="max_price" value="<?= e($maxPrice ?? '') ?>"
                            <?= $maxPrice === null ? 'disabled' : '' ?>>
                    </details>
                </div>
                <div class="filter-actions"><a class="text-link" data-filter-clear
                        href="<?= e(url('catalog', ['department' => $department, 'search' => $search, 'sort' => $sort])) ?>">Clear
                        filters</a><button class="btn"><span>View items (<span data-filter-count
                                aria-live="polite"><?= $count ?></span>)</span></button></div>
            </form>
        </section>
        <div class="filter-chips" aria-label="Active filters">
            <?php foreach ($groups as $key => [$label, $options]):
                foreach ($chosen[$key] as $value):
                    $remaining = $filterQuery;
                    $remaining[$key] = array_values(array_diff($chosen[$key], [$value])); ?>
                    <a href="<?= e(url('catalog', $remaining)) ?>"
                        aria-label="<?= e('Remove ' . ($options[$value] ?? $value)) ?>"><?= e($options[$value] ?? $value) ?> &times;</a>
                <?php endforeach; endforeach; ?>
            <?php foreach (['search' => 'Search', 'min_price' => 'Min RM', 'max_price' => 'Max RM'] as $key => $label):
                if (($filterQuery[$key] ?? '') === '')
                    continue;
                $remaining = $filterQuery;
                unset($remaining[$key]); ?>
                <a href="<?= e(url('catalog', $remaining)) ?>"><?= e($label . ': ' . $filterQuery[$key]) ?> &times;</a>
            <?php endforeach; ?>
        </div>
        <p class="sr-only" data-catalog-status role="status"></p>
        <div data-catalog-results data-catalog-count="<?= $count ?>"><?php if ($products): ?>
                <div class="product-grid catalog-grid"><?php foreach ($products as $p)
                    product_card($p); ?></div><?php else: ?>
                <div class="empty-state">
                    <h2>No pieces found.</h2>
                    <p>Try another search or clear your filters.</p>
                </div>
            <?php endif;
        page_number_links($catalogPaging, 'catalog', ['department', 'search', 'category', 'color', 'size', 'min_price', 'max_price', 'sort', 'kids_audience']); ?>
        </div>
    </section>
<?php else:
    require __DIR__ . '/product-detail.php'; endif; ?>