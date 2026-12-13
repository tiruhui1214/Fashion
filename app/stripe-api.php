<?php
declare(strict_types=1);

class StripeApiException extends RuntimeException
{
    public bool $ambiguous;
    public function __construct(string $message, bool $ambiguous = false)
    {
        parent::__construct($message);
        $this->ambiguous = $ambiguous;
    }
}

function stripe_validate_settings(array $settings): array
{
    $settings += ['enabled' => false, 'api_key' => '', 'webhook_secret' => '', 'public_url' => ''];
    if (!is_bool($settings['enabled']))
        throw new InvalidArgumentException('Invalid payment configuration.');
    if (!$settings['enabled'])
        return $settings;
    if (
        !is_string($settings['api_key']) || !preg_match('/\A(?:rk|sk)_test_[A-Za-z0-9]+\z/D', $settings['api_key']) ||
        !is_string($settings['webhook_secret']) || !preg_match('/\Awhsec_[A-Za-z0-9]+\z/D', $settings['webhook_secret'])
    ) {
        throw new InvalidArgumentException('Test payment credentials are required.');
    }
    $url = $settings['public_url'];
    $parts = is_string($url) ? parse_url($url) : false;
    if (
        !$parts || preg_match('/[\x00-\x20\x7f\\\\]/', $url) || isset($parts['user']) || isset($parts['pass']) || isset($parts['query']) || isset($parts['fragment']) ||
        empty($parts['host']) || !in_array($parts['scheme'] ?? '', ['https', 'http'], true) ||
        ($parts['scheme'] === 'http' && !in_array(strtolower($parts['host']), ['localhost', '127.0.0.1', '[::1]'], true)) ||
        preg_match('~(?:^|/)(?:\.|\.\.)(?:/|$)~', rawurldecode($parts['path'] ?? '')) ||
        !filter_var($url, FILTER_VALIDATE_URL)
    ) {
        throw new InvalidArgumentException('A valid HTTPS payment URL is required.');
    }
    $settings['public_url'] = rtrim($url, '/');
    return $settings;
}

function stripe_settings(): array
{
    if (getenv('HIFIVE_LOCAL_ID_PREVIEW') === '1')
        return stripe_validate_settings(['enabled' => false]);
    $root = defined('ROOT') ? ROOT : dirname(__DIR__);
    $path = $root . '/payment.local.php';
    if (!is_file($path))
        return stripe_validate_settings(['enabled' => false]);
    $settings = require $path;
    if (!is_array($settings))
        throw new InvalidArgumentException('Invalid payment configuration.');
    return stripe_validate_settings($settings);
}

function stripe_api_request(string $method, string $path, array $params = [], string $idempotencyKey = ''): array
{
    if (
        !(($method === 'POST' && $path === '/checkout/sessions') ||
            ($method === 'GET' && preg_match('~\A/checkout/sessions/cs_test_[A-Za-z0-9]+\z~D', $path)) ||
            ($method === 'POST' && preg_match('~\A/checkout/sessions/cs_test_[A-Za-z0-9]+/expire\z~D', $path)))
    ) {
        throw new InvalidArgumentException('Unsupported payment request.');
    }
    if (($idempotencyKey !== '' && !preg_match('/\A[A-Za-z0-9_.:-]{1,255}\z/D', $idempotencyKey)) || ($method === 'GET' && $params)) {
        throw new InvalidArgumentException('Invalid payment request parameters.');
    }
    $settings = stripe_settings();
    if (!$settings['enabled'])
        throw new StripeApiException('Test payments are disabled.');
    if (!function_exists('curl_init'))
        throw new StripeApiException('Payment transport is unavailable.');
    $body = '';
    $tooLarge = false;
    $curl = curl_init('https://api.stripe.com/v1' . $path);
    if ($curl === false)
        throw new StripeApiException('Payment transport is unavailable.');
    $headers = ['Authorization: Bearer ' . $settings['api_key'], 'Stripe-Version: 2026-11-18.endive', 'Content-Type: application/x-www-form-urlencoded'];
    if ($idempotencyKey !== '')
        $headers[] = 'Idempotency-Key: ' . $idempotencyKey;
    curl_setopt_array($curl, [
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT => 20,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
        CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
        CURLOPT_WRITEFUNCTION => static function ($handle, string $chunk) use (&$body, &$tooLarge): int {
            if (strlen($body) + strlen($chunk) > 1048576) {
                $tooLarge = true;
                return 0;
            }
            $body .= $chunk;
            return strlen($chunk);
        }
    ]);
    if ($method === 'POST')
        curl_setopt($curl, CURLOPT_POSTFIELDS, http_build_query($params, '', '&', PHP_QUERY_RFC3986));
    $ok = curl_exec($curl);
    $status = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
    curl_close($curl);
    if ($ok === false || $tooLarge)
        throw new StripeApiException('Payment request outcome is unknown; reconciliation is required.', true);
    return stripe_api_decode_response($status, $body);
}

/** Pure response validation; never include provider bodies in exceptions. */
function stripe_api_decode_response(int $status, string $body): array
{
    // A concurrent request using the same idempotency key can return 409 while
    // the first request is still creating a session; retain its reservation.
    if ($status < 200 || $status >= 300)
        throw new StripeApiException('Payment provider rejected the request.', $status === 409 || $status === 429 || $status >= 500 || $status < 400);
    try {
        $result = json_decode($body, true, 64, JSON_THROW_ON_ERROR);
    } catch (JsonException $e) {
        throw new StripeApiException('Payment response could not be verified.', true);
    }
    if (!is_array($result) || ($result['livemode'] ?? null) !== false || ($result['object'] ?? null) !== 'checkout.session') {
        throw new StripeApiException('Payment response could not be verified.', true);
    }
    return $result;
}

function stripe_verify_webhook(string $raw, string $signature, string $secret, ?int $now = null): array
{
    $invalid = static function (): void {
        throw new InvalidArgumentException('Invalid payment notification.'); };
    if (strlen($raw) > 1048576 || strlen($signature) > 8192 || !preg_match('/\Awhsec_[A-Za-z0-9]+\z/D', $secret))
        $invalid();
    $timestamp = null;
    $signatures = [];
    foreach (explode(',', $signature) as $component) {
        $pair = explode('=', trim($component), 2);
        if (count($pair) !== 2)
            $invalid();
        if ($pair[0] === 't') {
            if ($timestamp !== null || !preg_match('/\A[0-9]{1,11}\z/D', $pair[1]))
                $invalid();
            $timestamp = $pair[1];
        } elseif ($pair[0] === 'v1' && preg_match('/\A[0-9a-f]{64}\z/D', $pair[1]))
            $signatures[] = $pair[1];
    }
    if ($timestamp === null || abs(($now ?? time()) - (int) $timestamp) > 300 || !$signatures)
        $invalid();
    $expected = hash_hmac('sha256', $timestamp . '.' . $raw, $secret);
    $matched = false;
    foreach ($signatures as $candidate)
        $matched = hash_equals($expected, $candidate) || $matched;
    if (!$matched)
        $invalid();
    try {
        $event = json_decode($raw, true, 64, JSON_THROW_ON_ERROR);
    } catch (JsonException $e) {
        $invalid();
    }
    if (
        !is_array($event) || ($event['object'] ?? '') !== 'event' || ($event['livemode'] ?? null) !== false ||
        !is_string($event['id'] ?? null) || !preg_match('/\Aevt_[A-Za-z0-9]+\z/D', $event['id']) ||
        !is_string($event['type'] ?? null) || $event['type'] === '' ||
        !is_array($event['data']['object'] ?? null) || !is_string($event['data']['object']['object'] ?? null) ||
        $event['data']['object']['object'] === '' || !is_string($event['data']['object']['id'] ?? null) ||
        $event['data']['object']['id'] === ''
    )
        $invalid();
    return $event;
}
