<?php

return [
    'driver' => env('PAYMENT_DRIVER', 'sandbox'),
    'currency' => env('PAYMENT_CURRENCY', 'IDR'),
    'webhook_secret' => env('PAYMENT_WEBHOOK_SECRET', 'blp-futsal-dev-webhook-secret-change-me'),

    'qris_expiry_minutes' => (int) env('PAYMENT_EXPIRY_MINUTES', 15),
    'va_expiry_hours' => (int) env('VA_EXPIRY_HOURS', 24),
    'booking_hold_minutes' => (int) env('BOOKING_HOLD_MINUTES', 15),
    'dp_percent' => (int) env('BOOKING_DP_PERCENT', 50),
    'cancel_min_hours' => (int) env('BOOKING_CANCEL_MIN_HOURS', 6),
    'refund_percent_eligible' => (int) env('BOOKING_REFUND_PERCENT_ELIGIBLE', 100),

    'midtrans' => [
        'server_key' => env('MIDTRANS_SERVER_KEY', ''),
        'client_key' => env('MIDTRANS_CLIENT_KEY', ''),
        'merchant_id' => env('MIDTRANS_MERCHANT_ID', ''),
        'is_production' => filter_var(env('MIDTRANS_IS_PRODUCTION', false), FILTER_VALIDATE_BOOLEAN),
    ],

    'manual_bank' => [
        'bank_name' => 'Bank BCA',
        'account_number' => '8420912345',
        'account_holder' => 'BLP FUTSAL (Blang Pulo Futsal)',
    ],
];
