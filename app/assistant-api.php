<?php
if (!defined('ROOT')) {
    http_response_code(404);
    exit;
}
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: private, no-store');
header('Vary: Cookie');
require_once __DIR__ . '/recommendations.php';
require_once __DIR__ . '/assistant-service.php';
require_once __DIR__ . '/assistant-history.php';
$status = 200;
$error = '';
$view = 'current';
$historyAvailable = false;
$historyRows = [];
$historyPage = 0;
$assistantDisplay = null;
$assistantHistoryView = false;
$store = null;
$conversationId = null;
$revision = 0;
$uid = (int) ($currentUser['id'] ?? 0);
try {
    if (!in_array($_SERVER['REQUEST_METHOD'], ['GET', 'POST'], true)) {
        header('Allow: GET, POST');
        $status = 405;
        throw new RuntimeException('Method not allowed.');
    }
    if ($uid) {
        if (($_SESSION['assistant_owner'] ?? null) !== $uid) {
            unset($_SESSION['assistant'], $_SESSION['assistant_request_ids']);
            $_SESSION['assistant_owner'] = $uid;
        }
        $store = new AssistantHistoryStore(db());
        $historyAvailable = $store->available();
        if ($historyAvailable) {
            $saved = $store->current($uid);
            if ($saved) {
                $_SESSION['assistant'] = $saved['state'];
                $conversationId = $saved['id'];
                $revision = $saved['revision'];
            } else
                unset($_SESSION['assistant']);
        }
    }
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!$uid) {
            $status = 401;
            throw new RuntimeException('Please sign in to continue chatting.');
        }
        try {
            check_csrf();
        } catch (Throwable $e) {
            $status = 419;
            throw new RuntimeException('Your session changed. Please send your request again.');
        }
        $action = scalar_value($_POST, 'action');
        if (!in_array($action, ['reset', 'message', 'resume'], true)) {
            $status = 422;
            throw new RuntimeException('Unknown chat action.');
        }
        if ($action === 'reset' && scalar_value($_POST, 'confirm_reset') !== '1') {
            $status = 422;
            throw new RuntimeException('Confirm before restarting your conversation.');
        }
        if ($historyAvailable && (scalar_value($_POST, 'conversation_id') !== ($conversationId ?? '') || scalar_value($_POST, 'revision') !== (string) $revision))
            throw new AssistantHistoryConflict('Your conversation changed. Refresh chat before retrying.');
        $before = $_SESSION['assistant'] ?? null;
        $beforeIds = $_SESSION['assistant_request_ids'] ?? [];
        try {
            if ($action === 'reset') {
                if ($historyAvailable && $conversationId)
                    $store->archive($uid, $conversationId, $revision);
                assistant_reset_conversation();
                $conversationId = null;
                $revision = 0;
            } elseif ($action === 'resume') {
                if (!$historyAvailable)
                    throw new OutOfBoundsException('Conversation not found.');
                $saved = $store->resume($uid, scalar_value($_POST, 'resume_id'));
                $_SESSION['assistant'] = $saved['state'];
                unset($_SESSION['assistant_request_ids']);
                $conversationId = $saved['id'];
                $revision = $saved['revision'];
            } else {
                assistant_send_message(scalar_value($_POST, 'message'), scalar_value($_POST, 'request_id'));
                if ($historyAvailable) {
                    $saved = $store->save($uid, $conversationId, $revision, $_SESSION['assistant']);
                    $conversationId = $saved['id'];
                    $revision = $saved['revision'];
                }
            }
        } catch (Throwable $e) {
            if ($before !== null)
                $_SESSION['assistant'] = $before;
            else
                unset($_SESSION['assistant']);
            $_SESSION['assistant_request_ids'] = $beforeIds;
            throw $e;
        }
    } elseif (isset($_GET['history']) || isset($_GET['conversation'])) {
        if (!$uid) {
            $status = 401;
            throw new RuntimeException('Please sign in to view your history.');
        }
        if (isset($_GET['conversation'])) {
            if (!$historyAvailable)
                throw new OutOfBoundsException('Conversation not found.');
            $saved = $store->find($uid, scalar_value($_GET, 'conversation'));
            $assistantDisplay = $saved['state'];
            $assistantHistoryView = true;
            $view = 'conversation';
        } else {
            $view = 'history';
            $historyPage = filter_var($_GET['history_page'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 10000]]);
            if ($historyPage === false)
                throw new InvalidArgumentException('Invalid history page.');
            $historyRows = $historyAvailable ? $store->recent($uid, $historyPage) : [];
        }
    }
} catch (AssistantHistoryConflict $exception) {
    $status = 409;
    $error = $exception->getMessage();
} catch (AssistantRateLimitException $exception) {
    $status = 429;
    $error = $exception->getMessage();
} catch (InvalidArgumentException $exception) {
    $status = 422;
    $error = $exception->getMessage();
} catch (OutOfBoundsException $exception) {
    $status = 404;
    $error = 'Conversation not found.';
} catch (Throwable $exception) {
    if ($status === 200) {
        $status = 500;
        error_log('Assistant request failed: ' . $exception->getMessage());
        $error = 'The assistant could not respond. Refresh chat and try again.';
    } else
        $error = $exception->getMessage();
}
try {
    ob_start();
    if ($view === 'history')
        require __DIR__ . '/assistant-history-content.php';
    else {
        if ($assistantHistoryView): ?>
            <div class="chat-history-heading">
                <h3>Saved conversation</h3>
                <p>Read-only history. Return to your current chat to send a message.</p><button type="button"
                    class="chat-text-button" data-chat-current>Back to chat</button>
            </div>
        <?php endif;
        require __DIR__ . '/assistant-content.php';
    }
    $html = ob_get_clean();
} catch (Throwable $exception) {
    if (ob_get_level())
        ob_end_clean();
    $html = '';
    $status = 500;
    $error = 'The assistant is temporarily unavailable. Please try again.';
    error_log('Assistant rendering failed: ' . $exception->getMessage());
}
http_response_code($status);
echo json_encode(['ok' => $status === 200, 'html' => $html, 'error' => $error, 'authenticated' => (bool) $currentUser, 'csrf' => csrf(), 'view' => $view, 'history_available' => $historyAvailable, 'conversation_id' => $conversationId ?? '', 'revision' => $revision, 'retry_after_ms' => max(0, (int) ceil(((int) ($_SESSION['assistant_last'] ?? 0) + 2 - microtime(true)) * 1000))], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
exit;
