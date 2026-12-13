<?php
declare(strict_types=1);

function contact_topics(): array
{
    return ['Order enquiry', 'Product enquiry', 'Account help', 'Other'];
}

function contact_statuses(): array
{
    return ['New', 'In progress', 'Resolved'];
}

function contact_available(): bool
{
    return (bool) one("SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='contact_enquiries'");
}

function contact_order(mixed $id): ?array
{
    $customer = user();
    if (!$customer || $customer['role'] !== 'customer' || !is_scalar($id) || !ctype_digit((string) $id))
        return null;
    return one('SELECT reference FROM orders WHERE id=? AND user_id=?', [(int) $id, $customer['id']]);
}

function contact_whatsapp_number(string $value): string
{
    $value = trim($value);
    if (!preg_match('/^\+?[0-9][0-9 ()-]*$/D', $value))
        return '';
    $number = preg_replace('/\D/', '', $value);
    return preg_match('/^[1-9][0-9]{7,14}$/D', $number) ? $number : '';
}

function contact_submit(): void
{
    if (!contact_available())
        throw new RuntimeException('The contact form is temporarily unavailable.');
    $name = text_input('name', 100);
    $email = strtolower(text_input('email', 190));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL))
        throw new FormValidationException('Enter a valid email address.', ['email' => 'Enter a valid email address.']);
    $topic = scalar_value($_POST, 'topic');
    if (!in_array($topic, contact_topics(), true))
        throw new FormValidationException('Select a topic.', ['topic' => 'Select a topic.']);
    $message = text_input('message', 2000);
    $orderId = scalar_value($_POST, 'order_id');
    $order = contact_order($orderId);
    if ($orderId !== '' && !$order)
        throw new RuntimeException('The selected order is unavailable.');
    $recent = array_filter($_SESSION['contact_sent'] ?? [], static fn($time) => $time > time() - 600);
    $count = one('SELECT COUNT(*) n FROM contact_enquiries WHERE email=? AND created_at >= CURRENT_TIMESTAMP - INTERVAL 10 MINUTE', [$email]);
    if (count($recent) >= 3 || (int) $count['n'] >= 3)
        throw new RuntimeException('Please wait a few minutes before sending another message.');
    $reference = 'HF-ENQ-' . strtoupper(bin2hex(random_bytes(6)));
    query(
        'INSERT INTO contact_enquiries(reference,name,email,topic,message,order_reference) VALUES(?,?,?,?,?,?)',
        [$reference, $name, $email, $topic, $message, $order['reference'] ?? null]
    );
    $_SESSION['contact_sent'] = [...$recent, time()];
    flash('Message received. Your enquiry number is ' . $reference . '.');
    go('help', ['topic' => 'contact']);
}
