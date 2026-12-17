<?php

/*
|--------------------------------------------------------------------------
| Konfigurasi Khusus Sistem HIMASI-Cup
|--------------------------------------------------------------------------
| Seluruh kredensial eksternal (Fonnte WhatsApp, akun Super Admin bawaan,
| dan Midtrans Payment Gateway) dibaca dari file `.env` di sini agar
| mudah dikelola dan aman di-cache oleh Laravel (`php artisan config:cache`).
*/

$midtransProduction = filter_var(env('MIDTRANS_IS_PRODUCTION', false), FILTER_VALIDATE_BOOLEAN);

return [
    // Integrasi WhatsApp OTP (Fonnte)
    'fonnte_token' => env('FONNTE_TOKEN'),

    // Akun Super Admin bawaan untuk UserSeeder
    'admin_username' => env('ADMIN_USERNAME', 'superadmin'),
    'admin_password' => env('ADMIN_PASSWORD'),
    'admin_phone' => env('ADMIN_PHONE'),

    // Integrasi Payment Gateway Midtrans (Sandbox / Production)
    'midtrans_merchant_id' => env('MIDTRANS_MERCHANT_ID'),
    'midtrans_is_production' => $midtransProduction,
    'midtrans_server_key' => env('MIDTRANS_SERVER_KEY'),
    'midtrans_signature_secret_key' => env('MIDTRANS_SIGNATURE_SECRET_KEY'),
    'midtrans_client_key' => env('MIDTRANS_CLIENT_KEY'),

    'midtrans_snap_url' => env(
        'MIDTRANS_SNAP_URL',
        $midtransProduction
            ? 'https://app.midtrans.com/snap/v1/transactions'
            : 'https://app.sandbox.midtrans.com/snap/v1/transactions'
    ),
    'midtrans_snap_js_url' => env(
        'MIDTRANS_SNAP_JS_URL',
        $midtransProduction
            ? 'https://app.midtrans.com/snap/snap.js'
            : 'https://app.sandbox.midtrans.com/snap/snap.js'
    ),
    'midtrans_api_url' => env(
        'MIDTRANS_API_URL',
        $midtransProduction
            ? 'https://api.midtrans.com/v2'
            : 'https://api.sandbox.midtrans.com/v2'
    ),
];
