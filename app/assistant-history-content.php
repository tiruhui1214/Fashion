<?php if (!defined('ROOT')) {
    http_response_code(404);
    exit;
} ?>
<div class="chat-history-heading">
    <div>
        <h3>Chat history</h3>
        <p>Conversations saved to your account.</p>
    </div><button type="button" class="chat-text-button" data-chat-current>Back to chat</button>
</div>
<?php if (!$historyAvailable): ?>
    <p class="chat-notice">Account history is not available yet. Your current chat is kept in this session. The
        administrator needs to enable the history database table.</p>
<?php elseif (!$historyRows): ?>
    <p class="chat-notice">No conversations on this page. Return to chat to start a new conversation.</p>
<?php else: ?>
    <div class="chat-history-list"><?php foreach ($historyRows as $entry): ?><button type="button"
                data-chat-history-id="<?= e($entry['id']) ?>"><span><?= e($entry['title']) ?></span><small><?= e($entry['updated_at']) ?>
                    · <?= $entry['is_archived'] ? 'Saved' : 'Current' ?></small></button><?php endforeach; ?></div><?php endif; ?>

<?php if ($historyAvailable): ?>
    <div class="chat-history-pages"><?php if ($historyPage > 0): ?><button type="button" class="chat-text-button"
                data-chat-history-page="<?= $historyPage - 1 ?>">←
                Newer</button><?php endif; ?><?php if (count($historyRows) === 50): ?><button type="button" class="chat-text-button"
                data-chat-history-page="<?= $historyPage + 1 ?>">Older →</button><?php endif; ?></div><?php endif; ?>