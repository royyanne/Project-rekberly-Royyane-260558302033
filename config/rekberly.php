<?php

return [
    'name' => 'REKBERLY',
    'tagline' => 'Transaksi Nyaman, Semua Jadi Aman.',
    'currency' => 'IDR',
    'default_fee_percentage' => (float) env('REKBERLY_FEE_PERCENTAGE', 0),
    'payment_gateway' => env('REKBERLY_PAYMENT_GATEWAY', 'sandbox'),
    'payment_simulation_enabled' => (bool) env('REKBERLY_PAYMENT_SIMULATION', false),
    'webhook_secret' => env('REKBERLY_WEBHOOK_SECRET', ''),
    'dispute_evidence_max_kb' => 2048,
    'email_notifications_enabled' => (bool) env('REKBERLY_EMAIL_NOTIFICATIONS', true),
];
