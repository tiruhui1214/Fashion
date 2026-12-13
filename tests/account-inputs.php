<?php
require __DIR__ . '/../app/feature-rules.php';
$checks = 0;
function check($actual, $expected, string $message): void
{
    global $checks;
    if ($actual !== $expected)
        throw new RuntimeException($message);
    $checks++;
}
foreach (['60112345678', '0112345678', '112345678', '+60 11-2345678'] as $phone)
    check(validated_phone($phone), '+60112345678', 'Phone formats differ');
check(validated_phone('0123456789'), '+60123456789', 'Local mobile');
check(validated_phone('03-12345678'), '+60312345678', 'Landline');
check(validated_phone('', true), '', 'Optional phone');
check(phone_national('+60123456789'), '123456789', 'National display');
foreach (['abc', '+6512345678', '123', '00000123456789', str_repeat('1', 16)] as $phone) {
    try {
        validated_phone($phone);
    } catch (FormValidationException $e) {
        $checks++;
        continue;
    }
    throw new RuntimeException('Invalid phone accepted');
}
$password = 'CopperTwill!';
$hash = new_password_hash($password, $password);
check(password_verify($password, $hash), true, 'Password mismatch');
foreach ([['short', 'short'], [str_repeat('a', 73), str_repeat('a', 73)], [$password, 'different'], ['passwordpassword', 'passwordpassword']] as [$value, $confirm]) {
    try {
        new_password_hash($value, $confirm);
    } catch (FormValidationException $e) {
        $checks++;
        continue;
    }
    throw new RuntimeException('Invalid password accepted');
}
foreach (['Linen1234!', 'Linen7654!', 'Bark!!!!', 'Twillaaaa!', 'Dragon9!', 'Blue!me@example.test'] as $weak) {
    try {
        new_password_hash($weak, $weak, 'Me@example.test');
    } catch (FormValidationException $e) {
        $checks++;
        continue;
    }
    throw new RuntimeException('Weak password accepted');
}
echo "$checks account phone and password checks passed.\n";
