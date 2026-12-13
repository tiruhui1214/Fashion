<?php
declare(strict_types=1);
const ROOT = __DIR__ . '/..';
require ROOT . '/app/email-auth.php';
$key = str_repeat('fixture-key-', 4);
$checks = 0;
function check(bool $ok, string $message): void
{
    global $checks;
    if (!$ok)
        throw new RuntimeException($message);
    $checks++;
}
$cipher = email_seal(['code' => '123456', 'name' => '测试'], $key);
check(!str_contains($cipher, '123456'), 'Plaintext code stored');
check(email_open($cipher, $key)['code'] === '123456', 'Encryption round trip');
try {
    email_open($cipher, str_repeat('wrong-', 8));
    throw new Exception('Wrong key accepted');
} catch (RuntimeException $e) {
    $checks++;
}
$changed = base64_decode($cipher);
$changed[15] = chr(ord($changed[15]) ^ 1);
try {
    email_open(base64_encode($changed), $key);
    throw new Exception('Tampering accepted');
} catch (RuntimeException $e) {
    $checks++;
}
$hash = email_code_hash('fixture', 'register', '123456', $key);
check(hash_equals($hash, email_code_hash('fixture', 'register', '123456', $key)), 'Code matching');
check(!hash_equals($hash, email_code_hash('fixture', 'reset', '123456', $key)), 'Code purpose isolation');
check(!hash_equals($hash, email_code_hash('other', 'register', '123456', $key)), 'Challenge binding');
$row = ['expires_at' => 1600, 'attempts' => 0, 'used_at' => null, 'revoked_at' => null];
check(email_challenge_valid($row, 1599), 'Valid code rejected');
foreach ([array_replace($row, ['attempts' => 5]), array_replace($row, ['used_at' => 1001]), array_replace($row, ['revoked_at' => 1001])] as $invalid)
    check(!email_challenge_valid($invalid, 1002), 'Used/locked code accepted');
check(!email_challenge_valid($row, 1600), 'Expired code accepted');
check(email_mask('customer@gmail.com') === 'c***@gmail.com', 'Email masking');
echo "$checks email cryptography and challenge rules checks passed.\n";
