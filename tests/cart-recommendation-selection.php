<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/feature-rules.php';
require dirname(__DIR__) . '/app/recommendations.php';
const ROOT = __DIR__;
$calls = 0;
$catalog = [];
$checks = 0;
function all($sql, $params = [])
{
    global $calls, $catalog;
    $calls++;
    return $catalog;
}
function verify_selection(bool $value, string $message): void
{
    global $checks;
    if (!$value)
        throw new RuntimeException($message);
    $checks++;
}
$empty = cart_recommendation_result([]);
verify_selection($empty['items'] === [] && $calls === 0, 'Empty selection must not read catalogue or invoke AI');
verify_selection(str_contains($empty['notice'], 'Select'), 'Empty selection explains the prerequisite');
function garment(int $id, string $category, string $department): array
{
    return ['id' => $id, 'variant_id' => $id, 'product_id' => $id, 'name' => $category, 'category' => $category, 'department' => $department, 'price' => '60.00', 'style' => '', 'occasion' => '', 'color' => 'Sand', 'size' => $department === 'Kids' ? '5-6Y' : 'M', 'image' => ''];
}
$catalog = [garment(1, 'Tops', 'Women'), garment(2, 'Trousers', 'Women'), garment(3, 'Tops', 'Men'), garment(4, 'Trousers', 'Men'), garment(5, 'Outerwear', 'Kids'), garment(6, 'Accessories', 'Kids'), garment(7, 'Tops', 'Kids'), garment(8, 'Shorts', 'Kids')];
$result = recommendations([], '', [], [garment(1, 'Tops', 'Women'), garment(4, 'Trousers', 'Men')]);
$ids = array_column($result['items'], 'id');
sort($ids);
verify_selection($ids === [2, 3], 'Mixed-department bags use separate outfit roles, avoiding cross-department suppression');
$catalog[] = array_replace(garment(11, 'Outerwear', 'Kids'), ['size' => 'M']);
$result = cart_recommendation_result([garment(10, 'Co-ord Set', 'Kids')]);
$ids = array_column($result['items'], 'id');
sort($ids);
verify_selection($ids === [5, 6], 'Set preset only suggests complementary outerwear/accessories');
verify_selection(complement_role('Set') === 'set' && complement_role('Sets') === 'set', 'Singular and plural set categories supported');
verify_selection(!complementary('set', 'top') && !complementary('set', 'bottom'), 'Set preset does not replace its own top or bottom');
verify_selection(complementary('top', 'bottom') && complementary('bottom', 'top') && complementary('dress', 'outer'), 'Existing outfit presets preserved');
ob_start();
render_recommendations(['items' => [], 'mode' => 'Catalogue rules', 'notice' => '', 'preferences' => []], true);
$html = ob_get_clean();
verify_selection(str_contains($html, 'No complementary pieces') && !str_contains($html, 'Catalogue rules') && !str_contains($html, 'budget'), 'Cart empty state is contextual and avoids implementation labels');
echo "$checks cart-selection recommendation checks passed.\n";
