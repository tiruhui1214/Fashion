<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/feature-rules.php';
require dirname(__DIR__) . '/app/recommendation-rules.php';
require dirname(__DIR__) . '/app/assistant-service.php';
$_SESSION = [];
$calls = 0;
$checks = 0;
function intent_check(bool $v, string $label): void
{
    global $checks;
    $checks++;
    if (!$v)
        throw new RuntimeException($label);
}
function intent_fake(array $preferences, string $message, array $history): array
{
    global $calls;
    $calls++;
    return ['items' => [['id' => 1, 'variant_id' => 1, 'name' => 'Cotton Shirt']], 'preferences' => $preferences, 'mode' => 'Catalogue rules', 'notice' => ''];
}
function send_intent(string $m): array
{
    $_SESSION['assistant_last'] = 0;
    return assistant_send_message($m, '', 'intent_fake');
}
foreach (['hi', '你好', 'a', 'asdfgh', '今天天气怎样', 'write python code', 'what can you do?'] as $m) {
    $_SESSION = [];
    $r = send_intent($m);
    intent_check($calls === 0, 'non-shopping input must not request products: ' . $m);
    intent_check(empty($r['show_results']), 'non-shopping input hides product cards');
}
$_SESSION = [];
$r = send_intent('black');
intent_check($calls === 0 && !empty($r['pending_search']), 'cold colour asks for garment');
$_SESSION = [];
$r = send_intent('Recommend a shirt');
intent_check($calls === 0 && str_contains(end($r['messages'])['text'], 'Women'), 'ask missing department');
$r = send_intent('Women');
intent_check($calls === 1 && !empty($r['show_results']) && $r['preferences']['department'] === 'Women', 'department reply completes pending request');
$r = send_intent('change to black');
intent_check($calls === 2 && $r['preferences']['color'] === 'black', 'refine existing search');
$prefs = $r['preferences'];
$r = send_intent('hi');
intent_check($calls === 2 && $r['preferences'] === $prefs && empty($r['show_results']), 'greeting preserves preferences but hides cards');
$r = send_intent('a');
intent_check($calls === 2 && $r['preferences'] === $prefs, 'unknown preserves preferences');
$r = send_intent('没有喜欢的');
intent_check($calls === 2 && empty($r['show_results']), 'dislike asks what to change');
$r = send_intent('换成陶土色');
intent_check($calls === 3 && $r['preferences']['color'] === 'clay', 'Chinese refinement');
$_SESSION = [];
$r = send_intent('推荐女装上衣，预算RM100');
intent_check($calls === 4 && !empty($r['show_results']) && $r['preferences']['department'] === 'Women', 'Chinese complete request');
$_SESSION = [];
$r = send_intent('Help me style my bag');
intent_check($calls === 4 && empty($r['show_results']), 'empty selected bag asks to select items');
$_SESSION = [];
$r = send_intent('Work outfit under RM150');
intent_check($calls === 4 && !empty($r['pending_search']), 'preset asks department');
$r = send_intent('Men');
intent_check($calls === 5 && $r['preferences']['budget'] === 15000, 'preset answer retains budget');
$_SESSION = [];
$r = send_intent('Kids Clay shirt size M under RM100');
intent_check($calls === 5 && empty($r['show_results']) && str_contains(end($r['messages'])['text'], '5-6Y'), 'Kids requests with adult sizes ask for an age size');
$r = send_intent('Kids Clay shirt size 5-6Y under RM100');
intent_check($calls === 6 && !empty($r['show_results']), 'complete request directly recommends');
$_SESSION['assistant_last'] = 0;
$before = $calls;
$r = assistant_send_message('hi', 'intent-test-01', 'intent_fake');
$again = assistant_send_message('hi', 'intent-test-01', 'intent_fake');
intent_check($calls === $before && $again === $r, 'non-product reply deduplicated');

$_SESSION = [];
$r = send_intent('Women black shirt');
$before = $calls;
$r = send_intent('start over');
intent_check($calls === $before && empty($r['has_brief']), 'restart clears old brief');
$r = send_intent('Men');
intent_check($calls === $before && empty($r['show_results']), 'restart does not reuse old garment');
$_SESSION = [];
send_intent('shirt');
send_intent('any department');
intent_check($calls === $before + 1, 'explicit any department allows a search');
function selected_cart(int $uid): array
{
    return $GLOBALS['selected_demo'] ?? [];
}
$_SESSION = ['uid' => 2];
$GLOBALS['selected_demo'] = [['product_id' => 1, 'department' => 'Women', 'category' => 'Shirts']];
$before = $calls;
$r = send_intent('Help me style my bag');
intent_check($calls === $before + 1 && !empty($r['bag_context']) && !empty($r['show_results']), 'selected bag can request complements');
$r = send_intent('change to sage');
intent_check($calls === $before + 2 && !empty($r['bag_context']), 'bag followup keeps bag context');
$r = send_intent('Kids shirt');
intent_check(empty($r['bag_context']) && $r['preferences']['department'] === 'Kids', 'explicit new garment leaves bag context');
define('ROOT', dirname(__DIR__));
$currentUser = ['id' => 2];
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
function url(string $page, array $params = []): string
{
    return 'index.php?' . http_build_query(['page' => $page] + $params);
}
function money($value): string
{
    return 'RM ' . number_format((float) $value, 2);
}
function all(string $sql, array $params = []): array
{
    return []; // Historical recommendation cards are refreshed against current stock.
}
$beforeGreeting = $calls;
$r = send_intent('hi');
ob_start();
require dirname(__DIR__) . '/app/assistant-content.php';
$html = ob_get_clean();
intent_check($calls === $beforeGreeting && str_contains($html, 'These recommendations are no longer available.'), 'greeting preserves historical recommendations without another model call');
$_SESSION = [];
ob_start();
require dirname(__DIR__) . '/app/assistant-content.php';
$html = ob_get_clean();
intent_check(substr_count($html, 'data-chat-example=') === 3, 'three welcome presets');
$r = send_intent('Recommend a shirt');
ob_start();
require dirname(__DIR__) . '/app/assistant-content.php';
$html = ob_get_clean();
intent_check(str_contains($html, 'Choose a department') && str_contains($html, 'data-chat-example="Women"'), 'department quick replies');

$_SESSION = [];
$before = $calls;
$r = send_intent('hai');
intent_check($calls === $before && ($r['language'] ?? '') === 'ms' && str_contains(end($r['messages'])['text'], 'Helo'), 'Malay greeting no recommendation');
$r = send_intent('cadangkan kemeja');
intent_check($calls === $before && str_contains(end($r['messages'])['text'], 'wanita'), 'Malay asks department');
$r = send_intent('wanita');
intent_check($calls === $before + 1 && $r['preferences']['department'] === 'Women' && $r['preferences']['product_type'] === 'top', 'Malay department reply');
$r = send_intent('tukar warna kepada hitam');
intent_check($calls === $before + 2 && $r['preferences']['color'] === 'black', 'Malay colour refinement');
$saved = $r['preferences'];
$r = send_intent('tak suka');
intent_check($calls === $before + 2 && $r['preferences'] === $saved && empty($r['show_results']), 'Malay dislike asks adjustment');
$r = send_intent('cuaca hari ini');
intent_check($calls === $before + 2 && empty($r['show_results']), 'Malay unrelated no recommendations');
$_SESSION = [];
$r = send_intent('saya nak seluar lelaki warna biru saiz M bajet RM100 untuk kerja');
intent_check(!empty($r['show_results']) && $r['preferences']['department'] === 'Men' && $r['preferences']['color'] === 'blue' && $r['preferences']['size'] === 'M' && $r['preferences']['budget'] === 10000 && $r['preferences']['occasion'] === 'work', 'free text Malay full request');
$r = send_intent('change to black');
intent_check($r['language'] === 'en' && $r['preferences']['color'] === 'black', 'switch to English');
$r = send_intent('换成白色');
intent_check($r['language'] === 'zh' && $r['preferences']['color'] === 'white', 'switch to Chinese');
$r = send_intent('tukar kepada merah');
intent_check($r['language'] === 'ms' && $r['preferences']['color'] === 'red', 'switch back to Malay');
$_SESSION = [];
$r = send_intent('baju kanak-kanak warna merah jambu saiz 5-6Y bawah RM80');
intent_check($r['preferences']['department'] === 'Kids' && $r['preferences']['color'] === 'pink' && $r['preferences']['size'] === '5-6Y', 'Malay kids and compound colour');
$_SESSION = [];
$before = $calls;
$r = send_intent('flibbertigibbet');
intent_check($calls === $before && empty($r['show_results']), 'unrecognised non-preset word asks clarification');
echo "$checks assistant intent checks passed.\n";

foreach (['I usually wear M', 'M号', '我穿中码', 'Blue M?'] as $phrase) {
    if (assistant_explicit_size($phrase) !== 'M')
        throw new RuntimeException('Natural size phrase was not recognised.');
}
if (assistant_explicit_size('5–6岁') !== '5-6Y' || assistant_child_age('6yo') !== 6)
    throw new RuntimeException('Child age or age range was not recognised.');
if (assistant_kids_audience('男童裤') !== 'Boys' || assistant_kids_audience(assistant_normalize_message('baju budak perempuan')) !== 'Girls')
    throw new RuntimeException('Kids collection was not recognised.');
echo "PASS: natural sizing and Kids collections.\n";
