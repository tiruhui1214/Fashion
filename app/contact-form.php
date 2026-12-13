<?php
require_once __DIR__ . '/contact-service.php';
$whatsapp = contact_whatsapp_number(setting('contact_whatsapp', '601128821496'));
$customer = user();
$orderId = scalar_value($_GET, 'order');
$relatedOrder = contact_order($orderId);
$contactOld = ($old['action'] ?? '') === 'contact_submit' ? $old : [];
$contactErrors = ($fieldErrors['action'] ?? '') === 'contact_submit' ? $fieldErrors['errors'] : [];
$value = static fn($key, $default = '') => e((string) ($contactOld[$key] ?? $default));
$error = static function ($key) use ($contactErrors): void {
  if (!empty($contactErrors[$key]))
    echo '<small id="contact-error-' . e($key) . '" class="contact-field-error">' . e($contactErrors[$key]) . '</small>';
};
?>
<div class="contact-layout">
  <section class="contact-methods">
    <h2>Contact us</h2>
    <ul class="contact-channels">
      <?php if ($emailUsable): ?>
        <li><span>Email</span><a
            href="<?= e('https://mail.google.com/mail/?' . http_build_query(['view' => 'cm', 'fs' => '1', 'to' => $contactEmail], '', '&', PHP_QUERY_RFC3986)) ?>"
            target="_blank" rel="noopener noreferrer"><?= e($contactEmail) ?> ↗</a></li><?php endif; ?>
      <?php if ($phoneUsable): ?>
        <li><span>Phone</span><a href="tel:<?= e($phoneHref) ?>"><?= e($contactPhone) ?></a></li><?php endif; ?>
      <?php if ($whatsapp): ?>
        <li><span>WhatsApp</span><a href="https://wa.me/<?= e($whatsapp) ?>" target="_blank" rel="noopener">Start a chat
            ↗</a></li><?php endif; ?>
    </ul>
    <?php if (!$emailUsable && !$phoneUsable && !$whatsapp): ?>
      <p>Use the message form to contact us.</p><?php endif; ?>
  </section>
  <section class="contact-message">
    <h2>Send us a message</h2>
    <?php if (contact_available()): ?>
      <form method="post" action="<?= e(url('help', ['topic' => 'contact'] + ($relatedOrder ? ['order' => $orderId] : []))) ?>"
        class="form-grid">
        <?= token() ?><input type="hidden" name="action" value="contact_submit">
        <?php if ($relatedOrder): ?><input type="hidden" name="order_id" value="<?= e($orderId) ?>">
          <p>Order #<?= e($relatedOrder['reference']) ?></p><?php endif; ?>
        <label>Name<input name="name" maxlength="100" autocomplete="name"
            value="<?= $value('name', $customer['name'] ?? '') ?>" required><?php $error('name'); ?></label>
        <label>Email<input type="email" name="email" maxlength="190" autocomplete="email"
            value="<?= $value('email', $customer['email'] ?? '') ?>" required><?php $error('email'); ?></label>
        <label>Topic<select name="topic" required>
            <option value="">Select a topic</option><?php foreach (contact_topics() as $topic): ?>
              <option <?= ($contactOld['topic'] ?? ($relatedOrder ? 'Order enquiry' : '')) === $topic ? 'selected' : '' ?>><?= e($topic) ?>
              </option><?php endforeach; ?>
          </select><?php $error('topic'); ?></label>
        <label>Message<textarea name="message" rows="4" maxlength="2000"
            required><?= $value('message') ?></textarea><?php $error('message'); ?></label>
        <small>Keep passwords and payment card details out of your message.</small>
        <button class="btn" type="submit">Send message</button>
      </form>
    <?php else: ?>
      <p>The contact form is temporarily unavailable.</p><?php endif; ?>
  </section>
</div>