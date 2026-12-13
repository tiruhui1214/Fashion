<?php
require dirname(__DIR__) . '/app/validation.php';
// Test pure validators without bootstrapping a live connection or moving uploads.
$code = file_get_contents(dirname(__DIR__) . '/app/bootstrap.php');
$start = strpos($code, 'function text_input(');
$end = strpos($code, 'function cart_rows(', $start);
eval (substr($code, $start, $end - $start));
$checks = 0;
function expectField(callable $operation, string $field): void
{
    global $checks;
    try {
        $operation();
        throw new RuntimeException('Expected field failure: ' . $field);
    } catch (FormValidationException $e) {
        if (!isset($e->errors[$field]))
            throw new RuntimeException('Missing field: ' . $field);
        $checks++;
    }
}
$_POST = ['name' => '', 'stock' => '-1', 'hex' => 'bad'];
expectField(fn() => text_input('name', 150), 'name');
expectField(fn() => integer_input('stock', 0, 100000), 'stock');
expectField(fn() => color_input('hex'), 'hex');
$_FILES = [];
expectField(fn() => upload('image', '', true), 'image');
$_FILES = ['image' => ['error' => UPLOAD_ERR_INI_SIZE]];
expectField(fn() => upload('image'), 'image');
$_FILES = ['image' => ['error' => UPLOAD_ERR_OK, 'size' => 5 * 1024 * 1024 + 1]];
expectField(fn() => upload('image'), 'image');
$_FILES = [];
if (upload('image', 'uploads/abc.png', false) !== 'uploads/abc.png')
    throw new RuntimeException('Existing image lost');
$checks++;
require dirname(__DIR__) . '/app/promotions.php';
$base = ['promo_code' => 'HIFIVE10', 'discount_rate' => '10', 'minimum_purchase_amount' => '100', 'start_date' => '2026-12-01T10:00', 'end_date' => '2026-12-02T10:00', 'active' => '1'];
foreach (['promo_code' => 'bad code', 'discount_rate' => '101', 'minimum_purchase_amount' => 'bad', 'start_date' => 'bad', 'end_date' => '2026-11-01T10:00'] as $field => $value)
    expectField(fn() => promotion_values(array_replace($base, [$field => $value])), $field);
echo "$checks admin field validation checks passed.\n";
