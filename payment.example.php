<?php
// Copy to payment.local.php privately; never commit that file or credentials.
return [
    'enabled' => false,
    'api_key' => getenv('STRIPE_TEST_KEY') ?: '',
    'webhook_secret' => getenv('STRIPE_WEBHOOK_SECRET') ?: '',
    'public_url' => getenv('STRIPE_PUBLIC_URL') ?: 'https://hifive.alwaysdata.net',
];
