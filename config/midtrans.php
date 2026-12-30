<?php

$isProduction = filter_var(env('MIDTRANS_IS_PRODUCTION', false), FILTER_VALIDATE_BOOL);

return [

    /*
    |--------------------------------------------------------------------------
    | Midtrans Credentials
    |--------------------------------------------------------------------------
    |
    | Diambil dari Midtrans Dashboard > Settings > Access Keys.
    | Jangan pernah menaruh Server Key atau Signature Secret Key di frontend.
    |
    */

    'merchant_id' => env('MIDTRANS_MERCHANT_ID'),

    'client_key' => env('MIDTRANS_CLIENT_KEY'),

    'server_key' => env('MIDTRANS_SERVER_KEY'),

    /*
    | Sejak 28 Oktober 2026 Midtrans memisahkan Signature Secret Key untuk
    | verifikasi signature_key webhook. Jika akun masih memakai skema lama
    | (signature dihitung dengan Server Key), nilai ini fallback ke Server Key.
    */
    'signature_secret_key' => env('MIDTRANS_SIGNATURE_SECRET_KEY') ?: env('MIDTRANS_SERVER_KEY'),

    'is_production' => $isProduction,

    /*
    |--------------------------------------------------------------------------
    | Endpoints
    |--------------------------------------------------------------------------
    */

    'snap_base_url' => $isProduction
        ? 'https://app.midtrans.com'
        : 'https://app.sandbox.midtrans.com',

    'api_base_url' => $isProduction
        ? 'https://api.midtrans.com'
        : 'https://api.sandbox.midtrans.com',

    // Batas waktu (detik) permintaan HTTP ke API Midtrans.
    'http_timeout' => (int) env('MIDTRANS_HTTP_TIMEOUT', 20),

    'snap_js_url' => $isProduction
        ? 'https://app.midtrans.com/snap/snap.js'
        : 'https://app.sandbox.midtrans.com/snap/snap.js',

];
