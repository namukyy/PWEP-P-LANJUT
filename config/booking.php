<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Aturan Booking & DP
    |--------------------------------------------------------------------------
    |
    | Mengikuti rancangan: DP 20% dari total harga sewa (harga kamar x durasi),
    | batas waktu pembayaran 30 menit. Semua nominal dihitung di server.
    |
    */

    'dp_percent' => (int) env('BOOKING_DP_PERCENT', 20),

    'payment_expiry_minutes' => (int) env('BOOKING_PAYMENT_EXPIRY_MINUTES', 30),

    'max_duration_months' => (int) env('BOOKING_MAX_DURATION_MONTHS', 12),

];
