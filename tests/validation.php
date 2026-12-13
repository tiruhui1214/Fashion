<?php
require dirname(__DIR__) . '/app/feature-rules.php';
require dirname(__DIR__) . '/app/promotions.php';
require_once dirname(__DIR__) . '/app/validation.php';
$checks = 0;
function vcheck($ok, string $label): void
{
    global $checks;
    $checks++;
    if (!$ok)
        throw new RuntimeException($label);
}
try {
    validated_phone('abc');
    throw new RuntimeException('Expected rejection');
} catch (InvalidArgumentException $e) {
    vcheck($e instanceof FormValidationException && isset($e->errors['phone']), 'phone error is field-specific');
}
$address = ['label' => 'Home', 'recipient' => 'Test', 'phone' => '0123456789', 'line1' => 'Street', 'line2' => '', 'city' => 'KL', 'state' => 'Kuala Lumpur', 'postcode' => 'abc', 'country' => 'Malaysia'];
try {
    address_values($address);
    throw new RuntimeException('Expected rejection');
} catch (InvalidArgumentException $e) {
    vcheck($e instanceof FormValidationException && isset($e->errors['postcode']), 'postcode error is field-specific');
}
$now = new DateTimeImmutable('2026-12-01 12:00:00', new DateTimeZone('Asia/Kuala_Lumpur'));
$p = ['active' => 1, 'start_date' => '2026-12-01 00:00:00', 'end_date' => '2026-12-02 00:00:00'];
vcheck(str_contains(promotion_rejection_reason(null, $now), 'not found'), 'missing promotion');
vcheck(promotion_rejection_reason($p, $now) === null, 'active promotion no error');
vcheck(str_contains(promotion_rejection_reason(array_replace($p, ['active' => 0]), $now), 'disabled'), 'disabled reason');
vcheck(str_contains(promotion_rejection_reason(array_replace($p, ['start_date' => '2026-12-02 00:00:00']), $now), 'not started'), 'scheduled reason');
vcheck(str_contains(promotion_rejection_reason(array_replace($p, ['end_date' => '2026-11-30 00:00:00']), $now), 'expired'), 'expired reason');
echo "$checks validation checks passed.\n";
