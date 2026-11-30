<?php
declare(strict_types=1);
// New orders columns only. Required Stripe tables are in payment-tables.sql.
return [
    'payment_provider' => "VARCHAR(20) NOT NULL DEFAULT 'simulated'",
    'stripe_session_id' => 'VARCHAR(255) DEFAULT NULL',
    'stripe_payment_intent' => 'VARCHAR(255) DEFAULT NULL',
    'reserved_until' => 'DATETIME DEFAULT NULL',
    'stock_reserved' => 'TINYINT UNSIGNED NOT NULL DEFAULT 0',
    'paid_at' => 'DATETIME DEFAULT NULL',
];
