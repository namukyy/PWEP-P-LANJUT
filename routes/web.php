<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\KostController;
use App\Http\Controllers\MitraController;
use App\Http\Controllers\PemilikController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\MidtransWebhookController;

// Beranda (Tamu / Pengguna)
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/role/{role}', [HomeController::class, 'setRole'])->name('set.role');

// Laporan kendala dari pengguna
Route::post('/kendala', [HomeController::class, 'kirimKendala'])
    ->name('kendala.store')
    ->middleware('throttle:5,1');

// Cari Kost & Detail Nego
Route::get('/kost', [KostController::class, 'index'])->name('kost.index');
Route::get('/kost/{id}', [KostController::class, 'show'])->name('kost.show');
Route::post('/kost/{id}/nego', [KostController::class, 'kirimNego'])
    ->name('kost.nego')
    ->middleware('throttle:10,1');

// Webhook Midtrans (tanpa auth; CSRF dikecualikan di bootstrap/app.php)
Route::post('/midtrans/webhook', [MidtransWebhookController::class, 'handle'])
    ->name('midtrans.webhook');

// Jadi Mitra (Pengajuan Pemilik Kost RT 07)
Route::get('/jadi-mitra', [MitraController::class, 'create'])->name('mitra.create');
Route::post('/jadi-mitra', [MitraController::class, 'store'])
    ->name('mitra.store')
    ->middleware('throttle:5,1');

// Booking kamar & pembayaran DP (khusus pengguna yang sudah masuk)
Route::middleware(['auth', 'role:pengguna'])->group(function () {
    Route::get('/booking', [BookingController::class, 'index'])->name('booking.index');
    Route::get('/booking/kamar/{kamar}', [BookingController::class, 'create'])->name('booking.create');
    Route::post('/booking', [BookingController::class, 'store'])
        ->name('booking.store')
        ->middleware('throttle:10,1');
    Route::get('/booking/{booking}', [BookingController::class, 'show'])->name('booking.show');
});

// Dashboard Pemilik Kost (wajib login sebagai pemilik kost)
Route::middleware(['auth', 'role:pemilik'])->group(function () {
    Route::get('/pemilik', [PemilikController::class, 'index'])->name('pemilik.dashboard');
    Route::post('/pemilik/kamar/{id}/toggle', [PemilikController::class, 'toggleKamarStatus'])
        ->name('pemilik.kamar.toggle');
    Route::post('/pemilik/kamar/tambah', [PemilikController::class, 'tambahKamar'])
        ->name('pemilik.kamar.tambah');
    Route::post('/pemilik/booking/{booking}/konfirmasi', [PemilikController::class, 'konfirmasiBooking'])
        ->name('pemilik.booking.konfirmasi');
    Route::post('/pemilik/booking/{booking}/tolak', [PemilikController::class, 'tolakBooking'])
        ->name('pemilik.booking.tolak');
    Route::post('/pemilik/booking/{booking}/selesai', [PemilikController::class, 'selesaikanBooking'])
        ->name('pemilik.booking.selesai');
});

// Dashboard Admin RT 07 (wajib login sebagai admin)
Route::middleware(['auth', 'role:admin'])->group(function () {
    Route::get('/admin', [AdminController::class, 'index'])->name('admin.dashboard');
    Route::post('/admin/pengajuan/{id}/setujui', [AdminController::class, 'setujuiPengajuan'])
        ->name('admin.pengajuan.setujui');
    Route::post('/admin/pengajuan/{id}/tolak', [AdminController::class, 'tolakPengajuan'])
        ->name('admin.pengajuan.tolak');
    Route::post('/admin/payment/{payment}/refund', [AdminController::class, 'refundPayment'])
        ->name('admin.payment.refund');
});

// Autentikasi Masuk, Daftar & Keluar
Route::get('/masuk', [AuthController::class, 'showLogin'])->name('login');
Route::post('/masuk', [AuthController::class, 'login'])
    ->name('login.post')
    ->middleware('throttle:6,1');
Route::post('/daftar', [AuthController::class, 'register'])
    ->name('register.post')
    ->middleware('throttle:6,1');
Route::post('/keluar', [AuthController::class, 'logout'])
    ->name('logout')
    ->middleware('auth');
