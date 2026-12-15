<?php
if (!defined('ROOT')) {
    http_response_code(404);
    exit;
}
if (!$currentUser): ?>
    <div class="chat-welcome">
        <h3>A little styling help?</h3>
        <p>Sign in to find pieces for your occasion, style and budget. Your conversation stays with you as you browse.</p><a
            class="btn" href="<?= e(url('login')) ?>">Sign in to chat</a>
    </div>
    <?php return; endif;
require_once __DIR__ . '/recommendations.php';
$conversation = $assistantDisplay ?? $_SESSION['assistant'] ?? ['preferences' => [], 'messages' => []];
if (!$conversation['messages']): ?>
    <div class="chat-welcome">
        <h3>What are you dressing for?</h3>
        <p>Tell me your occasion, style, colour, size or budget per item. You can refine your request in English, Chinese or
            Bahasa Melayu.</p><button type="button" class="chat-example"
            data-chat-example="Help me find a casual outfit">Find my everyday outfit</button><button type="button"
            class="chat-example" data-chat-example="Recommend a work outfit under RM 150">Workwear under RM
            150</button><button type="button" class="chat-example" data-chat-example="Help me style my bag">Help me style my
            bag</button>
    </div>
<?php endif;
$lastMessage = array_key_last($conversation['messages']);
$liveCatalogue = null;
foreach ($conversation['messages'] as $index => $message): ?>
    <div class="chat-message chat-message--<?= $message['role'] === 'user' ? 'user' : 'assistant' ?>"><span
            class="chat-message-author"><?= $message['role'] === 'user' ? 'You' : 'Style assistant' ?></span>
        <p><?= nl2br(e($message['text'])) ?></p>
    </div>
<?php
    $savedRecommendations = $message['recommendations'] ?? null;
    if ($savedRecommendations === null && $index === $lastMessage && $message['role'] === 'assistant' && ($conversation['show_results'] ?? false))
        $savedRecommendations = $conversation['result'] ?? null;
    if ($savedRecommendations !== null):
        $result = refresh_recommendations($savedRecommendations, $liveCatalogue ??= recommendation_catalog()); ?>
    <div class="chat-results">
        <p class="chat-mode"><?= e($result['mode']) ?></p><?php if ($result['notice']): ?>
            <p class="chat-notice"><?= e($result['notice']) ?></p><?php endif; ?>
        <?php if (!$result['items'] && !$result['notice']): ?>
            <p class="chat-notice">These recommendations are no longer available.</p>
        <?php endif;
        foreach ($result['items'] as $product): ?>
            <article class="chat-product"><a
                    href="<?= e(url('product', ['id' => $product['id'], 'variant' => $product['variant_id'] ?? null, 'colour' => $product['color'] ?? null])) ?>"
                    tabindex="-1" aria-hidden="true"><img src="<?= e(safe_image($product['image'])) ?>" alt="" loading="lazy"></a>
                <div><a class="chat-product-name"
                        href="<?= e(url('product', ['id' => $product['id'], 'variant' => $product['variant_id'] ?? null, 'colour' => $product['color'] ?? null])) ?>"><?= e($product['name']) ?></a>
                    <p><?= money($product['price']) ?> · <?= e($product['color'] . ' / ' . $product['size']) ?></p>
                    <p class="chat-product-reason"><?= e($product['reason']) ?></p><a class="chat-product-link"
                        href="<?= e(url('product', ['id' => $product['id'], 'variant' => $product['variant_id'] ?? null, 'colour' => $product['color'] ?? null])) ?>">View
                        piece →</a>
                </div>
            </article>
        <?php endforeach; ?>
    </div><?php endif; ?>

<?php endforeach;
if (array_filter($conversation['preferences'], static fn($value) => $value !== null && $value !== '' && $value !== [])): ?>
    <details class="chat-preferences">
        <summary>Current preferences</summary>
        <p><?php foreach ($conversation['preferences'] as $key => $value):
            if ($value === null || $value === '' || $value === [])
                continue; ?><span><?= e(ucfirst(str_replace('_', ' ', $key))) ?>:
                    <?= e(is_array($value) ? implode(', ', $value) : ($key === 'budget' ? money($value / 100) : $value)) ?></span><?php endforeach; ?>
        </p>
    </details><?php endif;
?>

<?php if (($conversation['reply_type'] ?? '') === 'department'): ?>
    <div class="chat-quick-replies" role="group" aria-label="Choose a department">
        <?php foreach (['Women', 'Men', 'Kids'] as $department): ?><button type="button" class="chat-example"
                data-chat-example="<?= e($department) ?>"><?= e(($conversation['language'] ?? '') === 'ms' ? ['Women' => 'Wanita', 'Men' => 'Lelaki', 'Kids' => 'Kanak-kanak'][$department] : (($conversation['language'] ?? '') === 'zh' ? ['Women' => '女装', 'Men' => '男装', 'Kids' => '童装'][$department] : $department)) ?></button><?php endforeach; ?>
    </div><?php endif; ?>