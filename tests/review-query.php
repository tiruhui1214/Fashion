<?php
// Removing either publication predicate, parameter binding, or a sort whitelist must fail this suite.
$source = __DIR__ . '/../app/review-query.php';
if (!is_file($source)) {
    fwrite(STDERR, "FAIL: review query helpers are missing\n");
    exit(1);
}
require $source;
function check($condition, $label)
{
    if (!$condition) {
        throw new RuntimeException($label);
    }
}
check(review_filters([]) === ['stars' => null, 'sort' => 'newest'], 'defaults');
foreach ([null, [], ['5'], '0', '6', '1 OR 1=1', '01', '2.0', true] as $invalid) {
    check(review_filters(['stars' => $invalid])['stars'] === null, 'invalid stars canonicalized');
}
foreach (['newest', 'highest', 'lowest'] as $sort) {
    check(review_filters(['sort' => $sort])['sort'] === $sort, 'valid sort');
}
foreach ([[], null, 'rating DESC; DROP TABLE reviews', 'oldest'] as $invalid) {
    check(review_filters(['sort' => $invalid])['sort'] === 'newest', 'invalid sort canonicalized');
}
$db = new PDO('sqlite::memory:');
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$db->exec('CREATE TABLE users(id INTEGER PRIMARY KEY,name TEXT); CREATE TABLE reviews(id INTEGER PRIMARY KEY,product_id INTEGER,user_id INTEGER,rating INTEGER,is_hidden INTEGER,customer_deleted INTEGER,created_at TEXT,comment TEXT)');
$db->exec("INSERT INTO users VALUES(1,'Reviewer')");
$insert = $db->prepare('INSERT INTO reviews VALUES(?,?,1,?,?,?, ?,?)');
foreach ([[1, 8, 1, 0, 0, '2026-02-01'], [2, 8, 2, 0, 0, '2026-02-02'], [3, 8, 3, 0, 0, '2026-02-03'], [4, 8, 4, 0, 0, '2026-02-04'], [5, 8, 5, 0, 0, '2026-02-05'], [6, 8, 5, 0, 0, '2026-01-01'], [7, 8, 5, 1, 0, '2026-03-01'], [8, 8, 5, 0, 1, '2026-03-01'], [9, 9, 5, 0, 0, '2026-03-01'], [10, 8, 3, 0, 0, '2026-02-03']] as $r) {
    $insert->execute([...$r, 'Review']);
}
function ids($db, $filters)
{
    $q = review_public_query(8, review_filters($filters));
    $s = $db->prepare($q['sql']);
    $s->execute($q['params']);
    return array_map('intval', array_column($s->fetchAll(PDO::FETCH_ASSOC), 'id'));
}
check(ids($db, []) === [5, 4, 10, 3, 2, 1, 6], 'newest timestamps and stable tie');
check(ids($db, ['sort' => 'highest']) === [6, 5, 4, 10, 3, 2, 1], 'highest stable tie');
check(ids($db, ['sort' => 'lowest']) === [1, 2, 10, 3, 4, 6, 5], 'lowest stable tie');
foreach (range(1, 5) as $rating) {
    $expected = [1 => [1], 2 => [2], 3 => [10, 3], 4 => [4], 5 => [5, 6]][$rating];
    check(ids($db, ['stars' => (string) $rating]) === $expected, 'exact rating ' . $rating);
}
check(ids($db, ['stars' => ['5'], 'sort' => ['highest']]) === ids($db, []), 'malformed arrays safe');
check(ids($db, ['stars' => '5 OR 1=1']) === ids($db, []), 'SQL input is canonicalized');
echo "PASS: review whitelist, publication exclusion, five ratings and stable sorts\n";
// Render the real component against the same isolated database, including malformed GET values.
function all($sql, $params = [])
{
    global $db;
    $s = $db->prepare($sql);
    $s->execute($params);
    return $s->fetchAll(PDO::FETCH_ASSOC);
}
function one($sql, $params = [])
{
    if (str_contains($sql, 'information_schema.TABLES')) {
        $params = [str_contains($sql, 'review_replies') ? 'review_replies' : 'review_photos'];
        $sql = "SELECT 1 FROM sqlite_master WHERE type='table' AND name=?";
    }
    return all($sql, $params)[0] ?? null;
}
function e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
function url($page, $params = [])
{
    return 'index.php?' . http_build_query(['page' => $page] + $params);
}
function render_reviews($query, $count = 7, $currentUser = null, $old = [])
{
    $_GET = $query;
    $p = ['id' => 8];
    $productRating = ['average_rating' => 3.4, 'review_count' => $count];
    $variants = [['id' => 12, 'color' => 'Sage']];
    ob_start();
    require __DIR__ . '/../app/product-reviews.php';
    return preg_replace('/\s+/', ' ', ob_get_clean());
}
$db->exec("CREATE TABLE review_photos(review_id INTEGER PRIMARY KEY, photo_key TEXT); INSERT INTO review_photos VALUES(5,'visible-photo'),(7,'hidden-photo'),(8,'deleted-photo')");
$db->exec("CREATE TABLE review_replies(review_id INTEGER PRIMARY KEY, reply TEXT); INSERT INTO review_replies VALUES(5,'Thanks <3'),(7,'Hidden reply'),(8,'Deleted reply')");
$html = render_reviews(['stars' => '5', 'sort' => 'highest', 'variant_id' => '12', 'color' => 'Sage']);
check(str_contains($html, 'HIFIVE reply') && str_contains($html, 'Thanks &lt;3'), 'published replies render as escaped text');
check(!str_contains($html, 'Hidden reply') && !str_contains($html, 'Deleted reply'), 'replies respect review visibility');
check(str_contains($html, 'key=visible-photo') && !str_contains($html, 'key=hidden-photo') && !str_contains($html, 'key=deleted-photo'), 'only published review photos appear');
check(str_contains($html, 'data-review-photo-open') && str_contains($html, 'data-review-photo-dialog'), 'published photo has an enlargement link and dialog');
check(str_contains($html, 'action="index.php#reviews"'), 'GET form anchored');
check(preg_match('/name="variant_id"\s+value="12"/', $html) && preg_match('/name="color"\s+value="Sage"/', $html), 'valid variant context retained');
check(str_contains($html, '7 reviews') && str_contains($html, '2 reviews shown'), 'summary remains full count');
check(str_contains($html, 'Clear review filters') && str_contains($html, '#reviews'), 'clear filter');
$html = render_reviews(['stars' => ['5'], 'sort' => ['highest'], 'variant_id' => ['12'], 'color' => ['Sage']]);
check(str_contains($html, '7 reviews shown'), 'malformed controls render defaults');
check(!str_contains($html, 'name="variant_id"'), 'malformed context omitted');
$db->exec('UPDATE reviews SET is_hidden=1 WHERE product_id=8 AND rating=1');
$html = render_reviews(['stars' => '1'], 6);
check(str_contains($html, 'No reviews match this rating.'), 'filtered empty distinguishes published reviews');
$db->exec('UPDATE reviews SET is_hidden=1 WHERE product_id=8');
$html = render_reviews([], 0);
check(str_contains($html, 'No published reviews yet.'), 'empty publication message');
check(!str_contains($html, 'data-review-photo-dialog'), 'no enlargement dialog without published photos');
echo "PASS: real review component GET, context, summary and empty-state rendering\n";

function token()
{
    return '<input name="csrf">';
}
function old($key, $default = '')
{
    return e($default);
}
$db->exec("INSERT INTO users VALUES(2,'Owner'); UPDATE reviews SET user_id=2,is_hidden=0 WHERE id=5;
    CREATE TABLE orders(id INTEGER,user_id INTEGER,status TEXT); INSERT INTO orders VALUES(1,2,'Completed');
    CREATE TABLE order_items(order_id INTEGER,product_id INTEGER); INSERT INTO order_items VALUES(1,8);");
$html = render_reviews([], 1, ['id' => 2]);
check(substr_count($html, 'data-review-editor') === 1 && str_contains($html, '<details class="review-editor" data-review-editor >'), 'posted review shows one collapsed editor');
check(strpos($html, 'data-review-editor') < strpos($html, '</article>'), 'editor sits within the posted review');
$html = render_reviews(['stars' => '1'], 1, ['id' => 2]);
check(str_contains($html, 'Your review</h3>') && str_contains($html, 'Edit review</summary>'), 'filtered owner can still edit from summary');
$db->exec("ALTER TABLE reviews ADD moderated_at TEXT; UPDATE reviews SET is_hidden=1,moderated_at='2026-12-11 10:00:00' WHERE id=5");
$html = render_reviews([], 0, ['id' => 2], ['action' => 'review', 'product_id' => 8]);
check(str_contains($html, 'Hidden by admin') && str_contains($html, 'until the review is restored') && !str_contains($html, 'Edit review'), 'hidden review explains why the edit control is unavailable');
check(str_contains($html, 'Current review photo') || str_contains($html, 'Your review photo'), 'owner can still see the hidden review photo');
check(!str_contains($html, 'data-review-editor') && !str_contains($html, 'name="review_photo"'), 'hidden review exposes no edit form');
$db->exec('UPDATE reviews SET is_hidden=0 WHERE id=5');
$html = render_reviews([], 1, ['id' => 2], ['action' => 'review', 'product_id' => 8]);
check(str_contains($html, 'data-review-editor open'), 'restoring the review enables editing again and failed submissions reopen the editor');
echo "PASS: owner review editor placement and fallback visibility\n";
$db->exec('UPDATE reviews SET is_hidden=1,customer_deleted=1 WHERE id=5');
$html = render_reviews([], 0, ['id' => 2]);
check(str_contains($html, 'Save review') && str_contains($html, 'name="review_id" value="0"') && !str_contains($html, 'Hidden by admin'), 'removed hidden review allows a fresh review');
$db->exec("INSERT INTO reviews(id,product_id,user_id,rating,is_hidden,customer_deleted,created_at,comment) VALUES(20,8,2,4,1,0,'2026-12-11','Replacement')");
$html = render_reviews([], 0, ['id' => 2]);
check(str_contains($html, 'Pending moderation') && str_contains($html, 'Replacement') && !str_contains($html, 'Edit review'), 'replacement awaiting moderation is visible to its author with editing locked');
