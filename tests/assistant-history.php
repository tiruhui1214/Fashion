<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/assistant-history.php';
$pdo = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
$pdo->exec('PRAGMA foreign_keys=ON;CREATE TABLE users(id INTEGER PRIMARY KEY,active INTEGER);INSERT INTO users VALUES(1,1),(2,1);CREATE TABLE assistant_conversations(id TEXT PRIMARY KEY,user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,title TEXT,state_json TEXT,is_archived INTEGER DEFAULT 0,revision INTEGER DEFAULT 1,created_at TEXT DEFAULT CURRENT_TIMESTAMP,updated_at TEXT DEFAULT CURRENT_TIMESTAMP);');
$store = new AssistantHistoryStore($pdo);
$checks = 0;
function history_check(bool $v, string $label): void
{
    global $checks;
    $checks++;
    if (!$v)
        throw new RuntimeException($label);
}
function history_fail(callable $f, string $label): void
{
    try {
        $f();
    } catch (AssistantHistoryConflict | OutOfBoundsException $e) {
        history_check(true, $label);
        return;
    }
    throw new RuntimeException('Expected rejection: ' . $label);
}
$state = ['preferences' => ['color' => 'black'], 'messages' => [['role' => 'user', 'text' => 'Women shirt'], ['role' => 'assistant', 'text' => 'Try this shirt.']]];
history_check(!(new AssistantHistoryStore(new PDO('sqlite::memory:')))->available(), 'missing table supports explicit session fallback');
history_check($store->available(), 'schema ready');
history_check($store->current(1) === null, 'empty history');
$first = $store->save(1, null, 0, $state);
history_check($first['revision'] === 1, 'create revision');
history_check($store->current(1)['state'] === $state, 'reload across session');
history_check($store->recent(2) === [], 'other account list empty');
history_fail(fn() => $store->find(2, $first['id']), 'foreign history inaccessible');
history_fail(fn() => $store->archive(2, $first['id'], 1), 'foreign reset rejected');
$next = $store->save(1, $first['id'], 1, $state + ['language' => 'en']);
history_check($next['revision'] === 2, 'update increments revision');
history_fail(fn() => $store->save(1, $first['id'], 1, $state), 'stale device cannot overwrite');
history_fail(fn() => $store->archive(1, $first['id'], 1), 'stale restart cannot archive');
history_fail(fn() => $store->save(1, null, 0, $state), 'parallel new thread conflict');
history_check(count($store->recent(1)) === 1, 'conflicts do not duplicate');
$store->archive(1, $first['id'], 2);
history_check($store->current(1) === null, 'restart archives current');
history_check($store->find(1, $first['id'])['is_archived'] === true, 'archive readable');
history_fail(fn() => $store->save(1, $first['id'], 2, $state), 'archived view cannot be edited');
$second = $store->save(1, null, 0, $state);
history_check($second['id'] !== $first['id'] && count($store->recent(1)) === 2, 'new thread preserves archive');
$store->save(2, null, 0, $state);
history_check(count($store->recent(1)) === 2 && count($store->recent(2)) === 1, 'owners isolated');
$pdo->exec('DELETE FROM users WHERE id=1');
history_check($store->recent(1) === [], 'account deletion cascades history');

require dirname(__DIR__) . '/app/feature-rules.php';
require dirname(__DIR__) . '/app/recommendation-rules.php';
require dirname(__DIR__) . '/app/assistant-service.php';
$_SESSION = [];
$lastContext = 0;
function history_fake(array $prefs, string $message, array $context): array
{
    $GLOBALS['lastContext'] = count($context);
    return ['preferences' => $prefs, 'items' => [], 'mode' => 'Catalogue rules', 'notice' => ''];
}
for ($i = 0; $i < 9; $i++) {
    $_SESSION['assistant_last'] = 0;
    assistant_send_message('Women shirt', '', 'history_fake');
}
history_check(count($_SESSION['assistant']['messages']) === 18, 'history does not discard early turns');
history_check($lastContext <= 12, 'model sees bounded recent context');
$_SESSION['assistant']['messages'] = array_fill(0, 100, ['role' => 'user', 'text' => 'hi']);
$_SESSION['assistant_last'] = 0;
$blocked = false;
try {
    assistant_send_message('hi', '', 'history_fake');
} catch (InvalidArgumentException $e) {
    $blocked = true;
}
history_check($blocked, 'full conversation asks restart rather than losing history');

$insert = $pdo->prepare('INSERT INTO assistant_conversations(id,user_id,title,state_json,is_archived,revision) VALUES(?,?,?,?,1,1)');
for ($i = 0; $i < 52; $i++)
    $insert->execute([bin2hex(random_bytes(16)), 2, 'Page fixture', json_encode($state)]);
history_check(count($store->recent(2)) === 50 && count($store->recent(2, 1)) === 3, 'history pagination reaches older records');
history_check($store->recent(1, 1) === [], 'pagination scoped to owner');
echo "$checks assistant history checks passed.\n";
