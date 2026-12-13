<?php
declare(strict_types=1);
const ROOT = __DIR__ . '/..';
require ROOT . '/app/google-auth.php';
$options = ['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA];
if (PHP_OS_FAMILY === 'Windows')
    $options['config'] = dirname(PHP_BINARY) . '/extras/ssl/openssl.cnf';
$key = openssl_pkey_new($options);
if (!$key)
    throw new RuntimeException('OpenSSL test key could not be generated.');
$public = openssl_pkey_get_details($key)['key'];
$encode = fn(string $value): string => rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
$claims = ['iss' => 'https://accounts.google.com', 'aud' => 'fixture-client', 'exp' => 2000, 'iat' => 900, 'nonce' => 'fixture-nonce', 'sub' => '123456789', 'email' => 'customer@example.test', 'email_verified' => true, 'name' => 'Fixture customer'];
$make = function (array $payload, array $header = ['alg' => 'RS256', 'kid' => 'fixture']) use ($key, $encode): string {
    $input = $encode(json_encode($header)) . '.' . $encode(json_encode($payload));
    openssl_sign($input, $signature, $key, OPENSSL_ALGO_SHA256);
    return $input . '.' . $encode($signature);
};
$checks = 0;
$accept = function (array $payload) use ($make, $public, &$checks): void {
    google_verified_claims($make($payload), ['fixture' => $public], 'fixture-client', 'fixture-nonce', 1000);
    $checks++; };
$reject = function (string $token, array $certs = null) use ($public, &$checks): void {
    try {
        google_verified_claims($token, $certs ?? ['fixture' => $public], 'fixture-client', 'fixture-nonce', 1000);
    } catch (RuntimeException $e) {
        $checks++;
        return;
    }
    throw new RuntimeException('Unsafe Google token accepted.');
};
$accept($claims);
$accept(array_replace($claims, ['iss' => 'accounts.google.com', 'azp' => 'fixture-client']));
foreach (['iss' => 'https://evil.test', 'aud' => 'wrong-client', 'azp' => 'wrong-client', 'exp' => 1000, 'iat' => 1061, 'nonce' => 'wrong', 'sub' => '', 'email_verified' => false, 'email' => 'not-an-email'] as $field => $value)
    $reject($make(array_replace($claims, [$field => $value])));
$reject($make($claims, ['alg' => 'none', 'kid' => 'fixture']));
$reject($make($claims, ['alg' => 'HS256', 'kid' => 'fixture']));
$reject($make($claims), []);
$token = $make($claims);
$parts = explode('.', $token);
$parts[1] = $encode(json_encode(array_replace($claims, ['sub' => 'attacker'])));
$reject(implode('.', $parts));
$reject('not-a-jwt');
$reject(str_repeat('a', 17000));
if (google_callback_uri(['base_url' => 'https://shop.example.test/Fashion/']) !== 'https://shop.example.test/Fashion/index.php?page=google_callback')
    throw new RuntimeException('Wrong redirect path.');
$checks++;
if (google_callback_uri(['base_url' => 'http://localhost/Fashion']) !== 'http://localhost/Fashion/index.php?page=google_callback')
    throw new RuntimeException('Local callback failed.');
$checks++;
foreach (['http://shop.example.test', 'https://user:password@shop.example.test', 'https://shop.example.test?next=evil', 'https://shop.example.test/#fragment', '//shop.example.test', ''] as $url) {
    try {
        google_callback_uri(['base_url' => $url]);
    } catch (RuntimeException $e) {
        $checks++;
        continue;
    }
    throw new RuntimeException('Unsafe callback base accepted.');
}
$pending = ['state' => 'fixture-state', 'created' => 1000];
if (!google_valid_pending($pending, 'fixture-state', 1600))
    throw new RuntimeException('Valid state rejected.');
$checks++;
foreach ([[$pending, 'wrong', 1000], [$pending, ['fixture-state'], 1000], [$pending, 'fixture-state', 1601], [$pending, 'fixture-state', 999], [null, 'fixture-state', 1000]] as [$value, $state, $now]) {
    if (google_valid_pending($value, $state, $now))
        throw new RuntimeException('Invalid callback state accepted.');
    $checks++;
}
echo "$checks Google signature, claims and callback checks passed.\n";
