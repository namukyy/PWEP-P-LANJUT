<?php

use App\Services\BookingService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('bookings:expire', function () {
    $processed = app(BookingService::class)->expireUnpaidBookings();

    $this->info("{$processed} booking kedaluwarsa diproses.");
})->purpose('Tandai booking pending_payment yang lewat batas waktu menjadi expired dan lepaskan kamar');

// Jadwalkan pengecekan setiap menit (jalankan `php artisan schedule:work` saat demo).
Schedule::command('bookings:expire')->everyMinute()->withoutOverlapping();
