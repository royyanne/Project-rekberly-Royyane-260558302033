<?php

return [
    'name' => 'CrisPay',
    'tagline' => 'Transaksi Nyaman, Semua Jadi Aman.',
    'currency' => 'IDR',
    'default_fee_percentage' => (float) env('CRISPAY_FEE_PERCENTAGE', 0),
    'payment_gateway' => env('CRISPAY_PAYMENT_GATEWAY', 'sandbox'),
    'payment_simulation_enabled' => (bool) env('CRISPAY_PAYMENT_SIMULATION', false),
    'webhook_secret' => env('CRISPAY_WEBHOOK_SECRET', ''),
    'dispute_evidence_max_kb' => 2048,
    'email_notifications_enabled' => (bool) env('CRISPAY_EMAIL_NOTIFICATIONS', true),
    'support' => [
        'email' => env('CRISPAY_SUPPORT_EMAIL', env('MAIL_FROM_ADDRESS', '')),
        'whatsapp' => env('CRISPAY_SUPPORT_WHATSAPP', ''),
        'telegram' => env('CRISPAY_SUPPORT_TELEGRAM', ''),
        'hours' => env('CRISPAY_SUPPORT_HOURS', 'Setiap Hari, 08.00 - 22.00 WIB'),
    ],
    'security' => [
        'trusted_proxies' => env('CRISPAY_TRUSTED_PROXIES'),
        'force_https' => (bool) env('CRISPAY_FORCE_HTTPS', env('APP_ENV') === 'production'),
        'csp_enabled' => (bool) env('CRISPAY_CSP_ENABLED', true),
        'hsts_enabled' => (bool) env('CRISPAY_HSTS_ENABLED', true),
        'permissions_policy' => env(
            'CRISPAY_PERMISSIONS_POLICY',
            'camera=(), microphone=(), geolocation=(), usb=(), magnetometer=(), gyroscope=()',
        ),
    ],
];
