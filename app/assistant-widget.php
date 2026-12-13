<?php if (!defined('ROOT')) {
    http_response_code(404);
    exit;
}
if (!$currentUser || in_array($page ?? '', ['login', 'adminlogin', 'register'], true))
    return;
$_SESSION['chat_ui_epoch'] ??= bin2hex(random_bytes(12)); ?>
<div class="fashion-chat" data-fashion-chat data-ui-session="<?= e($_SESSION['chat_ui_epoch']) ?>"
    data-user="<?= (int) $currentUser['id'] ?>" data-endpoint="<?= e(url('assistant_api')) ?>">
    <button type="button" class="chat-launcher" aria-label="Open style assistant" aria-expanded="false"
        aria-controls="fashion-chat-panel" data-chat-toggle><svg viewBox="0 0 24 24" fill="none" stroke="currentColor"
            stroke-width="1.5" aria-hidden="true">
            <path d="M20 11.5a8 8 0 0 1-8 8H6l-4 3v-7a8 8 0 1 1 18-4Z" />
            <path d="m9 8 1 2 2 1-2 1-1 2-1-2-2-1 2-1Z" />
        </svg><span>Style assistant</span></button>
    <section class="chat-panel" id="fashion-chat-panel" role="dialog" aria-modal="false"
        aria-labelledby="fashion-chat-title" hidden>
        <header class="chat-panel-header" tabindex="0" data-chat-window-handle
            aria-label="Move chat window with arrow keys">
            <div>
                <h2 id="fashion-chat-title">Style assistant</h2>
            </div>
            <div class="chat-header-actions">
                <button type="button" class="chat-icon-button" data-chat-history aria-label="Chat history"
                    title="Chat history"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"
                        aria-hidden="true">
                        <circle cx="12" cy="12" r="8" />
                        <path d="M12 7v5l3 2" />
                    </svg></button>
                <button type="button" class="chat-icon-button" data-chat-reset aria-label="Start a new chat"
                    title="New chat" <?= $currentUser ? '' : 'hidden' ?>><svg viewBox="0 0 24 24" fill="none"
                        stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                        <path d="M12 4H4v16h16v-8M15 4l5 5M10 14l1-5 7-7 5 5-7 7-6 1Z" />
                    </svg></button>
                <button type="button" class="chat-icon-button" data-chat-close aria-label="Minimize style assistant"
                    title="Minimize"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"
                        aria-hidden="true">
                        <path d="M5 12h14" />
                    </svg></button>
            </div>
        </header>
        <div class="chat-thread" data-chat-thread role="log" aria-live="polite" aria-relevant="additions text"></div>
        <div class="chat-feedback" role="status" aria-live="polite"><span data-chat-status></span><span
                class="chat-thinking-dots" aria-hidden="true" hidden
                data-chat-thinking><i></i><i></i><i></i></span><button type="button" class="chat-retry" data-chat-retry
                hidden>Reload chat</button></div>
        <form class="chat-compose" data-chat-form <?= $currentUser ? '' : 'hidden' ?>>
            <input type="hidden" name="csrf" value="<?= e(csrf()) ?>"><label class="chat-input-label"
                for="fashion-chat-message">Your styling request</label>
            <div class="chat-input-row"><textarea id="fashion-chat-message" name="message" rows="2" maxlength="600"
                    placeholder="Occasion, style, budget per item…" required></textarea><button type="submit"
                    class="chat-send" aria-label="Send message"><svg viewBox="0 0 24 24" fill="none"
                        stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                        <path d="m3 4 18 8-18 8 4-8-4-8Z" />
                        <path d="M7 12h14" />
                    </svg></button></div><small>Enter to send · Shift+Enter for a new line.</small>
        </form>
        <div class="chat-reset-overlay" role="alertdialog" aria-modal="false" hidden data-chat-reset-dialog
            aria-labelledby="chat-reset-title" aria-describedby="chat-reset-description">
            <section class="chat-reset-dialog">
                <h3 id="chat-reset-title">Start a new chat?</h3>
                <p id="chat-reset-description" data-chat-reset-description>Your current conversation will be saved in
                    your account history. Your styling preferences will be cleared.</p>
                <div class="chat-reset-actions"><button type="button" class="chat-cancel" data-chat-reset-cancel>Keep
                        chatting</button><button type="button" class="chat-confirm" data-chat-reset-confirm>Start new
                        chat</button></div>
            </section>
        </div>
    </section>

    <noscript><span class="chat-noscript">Enable JavaScript to use the style assistant.</span></noscript>
</div>