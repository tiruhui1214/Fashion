<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/assistant-service.php';
$_SESSION = [];
$calls = 0;
function fake_recommender(array $preferences, string $message, array $history): array
{
    global $calls;
    $calls++;
    return ['items' => [['id' => 1, 'name' => 'Test Shirt']], 'preferences' => $preferences, 'mode' => 'Catalogue rules', 'notice' => ''];
}
function parse_preferences(string $message, array $previous): array
{
    return $previous + ['color' => 'black', 'department' => 'Women', 'product_type' => 'top'];
}
$first = assistant_send_message('Women black shirt', 'request-00001', 'fake_recommender');
if (count($first['messages']) !== 2 || $calls !== 1)
    throw new RuntimeException('Message did not produce a response.');
assistant_send_message('Women black shirt', 'request-00001', 'fake_recommender');
if ($calls !== 1)
    throw new RuntimeException('Duplicate request was sent twice.');
$caught = false;
try {
    assistant_send_message('new message', 'request-00002', 'fake_recommender');
} catch (RuntimeException $e) {
    $caught = true;
}
if (!$caught)
    throw new RuntimeException('Rate limit missing.');
assistant_reset_conversation();
if (isset($_SESSION['assistant']) || !isset($_SESSION['assistant_last']))
    throw new RuntimeException('Reset must clear conversation but preserve the rate timestamp.');
$caught = false;
try {
    assistant_send_message('after reset', 'request-00003', 'fake_recommender');
} catch (AssistantRateLimitException $e) {
    $caught = true;
}
if (!$caught)
    throw new RuntimeException('Reset bypassed the rate limit.');
foreach (['', str_repeat('a', 601)] as $bad) {
    $caught = false;
    try {
        assistant_send_message($bad, 'request-00003', 'fake_recommender');
    } catch (InvalidArgumentException $e) {
        $caught = true;
    }
    if (!$caught)
        throw new RuntimeException('Invalid message accepted.');
}
echo "7 floating assistant service checks passed.\n";

$_SESSION = [];
$sizeReply = assistant_send_message('My child is 6 years old. Which size?');
if (($sizeReply['preferences']['size'] ?? '') !== '5-6Y' || $sizeReply['show_results'])
    throw new RuntimeException('Age-based sizing should suggest 5-6Y without a provider call.');
unset($_SESSION['assistant_last']);
$followUp = assistant_send_message('Kids shirt', '', 'fake_recommender');
if (($followUp['preferences']['size'] ?? '') !== '5-6Y')
    throw new RuntimeException('Sizing preference was lost on the next turn.');
echo "PASS: age-based sizing and follow-up preference.\n";
