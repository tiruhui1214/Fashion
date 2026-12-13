<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    echo '{"ok":false}';
    exit;
}
require __DIR__ . '/app/bootstrap.php';
session_write_close();
try {
    $settings = stripe_settings();
    if (!$settings['enabled'])
        throw new RuntimeException('disabled');
    $raw = file_get_contents('php://input', false, null, 0, 1048577);
    $event = stripe_verify_webhook($raw === false ? '' : $raw, (string) ($_SERVER['HTTP_STRIPE_SIGNATURE'] ?? ''), $settings['webhook_secret']);
} catch (InvalidArgumentException $e) {
    http_response_code(400);
    echo '{"ok":false}';
    exit;
} catch (Throwable $e) {
    http_response_code(503);
    echo '{"ok":false}';
    exit;
}
try {
    if (!stripe_schema_ready())
        throw new RuntimeException('schema');
    stripe_handle_event($event);
    echo '{"ok":true}';
} catch (Throwable $e) {
    error_log('Stripe test webhook could not be reconciled: ' . $event['id']);
    http_response_code(503);
    echo '{"ok":false}';
}
