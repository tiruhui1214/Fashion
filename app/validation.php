<?php
declare(strict_types=1);
class FormValidationException extends InvalidArgumentException
{
    public array $errors;
    public ?int $itemId;
    public function __construct(string $message, array $errors = [], ?int $itemId = null)
    {
        parent::__construct($message);
        $this->errors = $errors;
        $this->itemId = $itemId;
    }
}

function string_password_field(string $field): string
{
    $value = $_POST[$field] ?? null;
    return is_string($value) ? $value : '';
}

// The browser consumes the same ordered checks. Patterns use the common JS/PCRE subset.
const PASSWORD_RULES = [
    ['raw', '[^!-~]', 'Use English letters, digits and symbols only. No spaces.'],
    ['raw', '^.{0,7}$|^.{73}', 'Use 8–72 characters.'],
    ['raw', '^[^A-Z]*$|^[^a-z]*$|^[A-Za-z0-9]*$', 'Add uppercase, lowercase and a symbol.'],
    ['raw', '(.)\1{3}', 'Avoid four identical characters in a row.'],
    ['raw', '0123|1234|2345|3456|4567|5678|6789|9876|8765|7654|6543|5432|4321|3210', 'Avoid four consecutive digits in order.'],
    ['lower', '^(.+)\1+$', 'Avoid repeated patterns.'],
    ['letters', '^(.+)\1+$', 'Avoid repeated patterns.'],
    ['letters', '^(password|qwerty|qwertyuiop|qwertyuiopasdfgh|letmein|welcome|admin|administrator|iloveyou|changeme|abc|abcdefgh|asdfgh|hifive|passwrd|passcode|secret|login|welcomehome|monkey|dragon|football|sunshine|princess|trustnoone|qwertyui|pssword|default|guest|abcde|abcdefg|abcd)$', 'Avoid common passwords.'],
];
function new_password_hash(string $password, string $confirm, string $email = ''): string
{
    $error = null;
    $lower = strtolower($password);
    $parts = ['raw' => $password, 'lower' => $lower, 'letters' => preg_replace('/[^a-z]/', '', $lower)];
    foreach (PASSWORD_RULES as [$part, $pattern, $message]) {
        if (preg_match('/' . $pattern . '/D', $parts[$part])) {
            $error = $message;
            break;
        }
    }
    if (!$error && $email !== '' && str_contains($lower, strtolower($email)))
        $error = 'Leave out your email address.';
    if ($error !== null)
        throw new FormValidationException($error, ['password' => $error]);
    if (!hash_equals($password, $confirm))
        throw new FormValidationException('Passwords do not match.', ['confirm_password' => 'Enter the same password again.']);
    return password_hash($password, PASSWORD_DEFAULT);
}
