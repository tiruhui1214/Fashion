<?php
// Copy to payment.local.php privately; never commit that file or credentials.
// Card + FPX needs database/migrations/20261207_payment_methods.sql and eligible
// methods enabled in the Stripe test Dashboard. No additional API key is needed.
return [
    'enabled' => false,
    'api_key' => getenv('STRIPE_TEST_KEY') ?: '',
    'webhook_secret' => getenv('STRIPE_WEBHOOK_SECRET') ?: '',
    'public_url' => getenv('STRIPE_PUBLIC_URL') ?: 'https://hifive.alwaysdata.net',
];
