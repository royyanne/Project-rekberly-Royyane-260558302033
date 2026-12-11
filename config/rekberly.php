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
    'support' => [
        'email' => env('REKBERLY_SUPPORT_EMAIL', env('MAIL_FROM_ADDRESS', '')),
        'whatsapp' => env('REKBERLY_SUPPORT_WHATSAPP', ''),
        'telegram' => env('REKBERLY_SUPPORT_TELEGRAM', ''),
        'hours' => env('REKBERLY_SUPPORT_HOURS', 'Setiap Hari, 08.00 - 22.00 WIB'),
    ],
    'security' => [
        'trusted_proxies' => env('REKBERLY_TRUSTED_PROXIES'),
        'force_https' => (bool) env('REKBERLY_FORCE_HTTPS', env('APP_ENV') === 'production'),
        'csp_enabled' => (bool) env('REKBERLY_CSP_ENABLED', true),
        'hsts_enabled' => (bool) env('REKBERLY_HSTS_ENABLED', true),
        'permissions_policy' => env(
            'REKBERLY_PERMISSIONS_POLICY',
            'camera=(), microphone=(), geolocation=(), usb=(), magnetometer=(), gyroscope=()',
        ),
    ],
];
