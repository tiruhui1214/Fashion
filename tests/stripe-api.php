<?php
declare(strict_types=1);
$module = dirname(__DIR__) . '/app/stripe-api.php';
if (!is_file($module)) {
    fwrite(STDERR, "FAIL: Stripe security module is missing\n");
    exit(1);
}
require $module;
$checks = 0;
function check(bool $value): void
{
    global $checks;
    ++$checks;
    if (!$value)
        throw new RuntimeException('Assertion ' . $checks . ' failed');
}
function rejects(callable $fn): void
{
    try {
        $fn();
    } catch (InvalidArgumentException $e) {
        check(!str_contains($e->getMessage(), 'secret'));
        return;
    }
    throw new RuntimeException('Expected rejection');
}
$valid = ['enabled' => true, 'api_key' => 'rk_test_abc123', 'webhook_secret' => 'whsec_abc123', 'public_url' => 'https://example.com/shop/'];
check(stripe_validate_settings($valid)['public_url'] === 'https://example.com/shop');
check(stripe_validate_settings(['enabled' => false])['enabled'] === false);
foreach (['sk_live_abc', 'pk_test_abc', 'rk_test_a\r\n'] as $key) {
    rejects(fn() => stripe_validate_settings(array_replace($valid, ['api_key' => $key])));
}
foreach (['http://example.com', 'https://u:p@example.com', 'https://example.com/?x=1', 'https://example.com/#x', 'file:///tmp/a', 'https://example.com/../x'] as $url) {
    rejects(fn() => stripe_validate_settings(array_replace($valid, ['public_url' => $url])));
}
check(stripe_validate_settings(array_replace($valid, ['public_url' => 'http://localhost:8080/']))['public_url'] === 'http://localhost:8080');
$now = 1800000000;
$secret = 'whsec_testing';
$event = ['id' => 'evt_abc123', 'object' => 'event', 'type' => 'checkout.session.completed', 'livemode' => false, 'data' => ['object' => ['id' => 'cs_test_abc', 'object' => 'checkout.session']]];
$raw = json_encode($event);
$sig = hash_hmac('sha256', "$now.$raw", $secret);
check(stripe_verify_webhook($raw, "t=$now,v1=" . str_repeat('0', 64) . ",v1=$sig", $secret, $now) === $event);
check(stripe_verify_webhook($raw, "t=$now,v1=$sig", $secret, $now + 300) === $event);
rejects(fn() => stripe_verify_webhook($raw, "t=$now,v1=$sig", $secret, $now + 301));
rejects(fn() => stripe_verify_webhook($raw . ' ', "t=$now,v1=$sig", $secret, $now));
rejects(fn() => stripe_verify_webhook($raw, "t=$now,t=$now,v1=$sig", $secret, $now));
foreach ([array_replace($event, ['livemode' => true]), array_replace($event, ['object' => 'v2.core.event']), array_replace($event, ['id' => 'bad']), array_replace($event, ['data' => []])] as $bad) {
    $body = json_encode($bad);
    $mac = hash_hmac('sha256', "$now.$body", $secret);
    rejects(fn() => stripe_verify_webhook($body, "t=$now,v1=$mac", $secret, $now));
}
$thin = array_replace($event, ['data' => ['object' => ['object' => 'checkout.session']]]);
$body = json_encode($thin);
$mac = hash_hmac('sha256', "$now.$body", $secret);
rejects(fn() => stripe_verify_webhook($body, "t=$now,v1=$mac", $secret, $now));
$body = '{broken';
$mac = hash_hmac('sha256', "$now.$body", $secret);
rejects(fn() => stripe_verify_webhook($body, "t=$now,v1=$mac", $secret, $now));
rejects(fn() => stripe_verify_webhook($raw, "t=$now,v1=$sig", 'whsec_wrong', $now));
rejects(fn() => stripe_api_request('GET', 'https://attacker.example/'));
rejects(fn() => stripe_api_request('DELETE', '/checkout/sessions/cs_test_a'));
check((new StripeApiException('Unavailable', true))->ambiguous);
foreach ([400 => false, 401 => false, 409 => true, 429 => true, 500 => true, 503 => true] as $status => $ambiguous) {
    try {
        stripe_api_decode_response($status, '{"error":{"message":"sk_test_sensitive marker credential"}}');
        throw new RuntimeException('Expected provider error');
    } catch (StripeApiException $e) {
        check($e->ambiguous === $ambiguous);
        check($e->getMessage() === 'Payment provider rejected the request.');
        check(!str_contains((string) $e, 'sk_test_sensitive'));
    }
}
echo "Stripe API: $checks checks passed\n";
