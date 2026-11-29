<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\KostController;
use App\Http\Controllers\MitraController;
use App\Http\Controllers\PemilikController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;

// Beranda (Tamu / Pengguna)
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/role/{role}', [HomeController::class, 'setRole'])->name('set.role');

// Cari Kost & Detail Nego
Route::get('/kost', [KostController::class, 'index'])->name('kost.index');
Route::get('/kost/{id}', [KostController::class, 'show'])->name('kost.show');
Route::post('/kost/{id}/nego', [KostController::class, 'kirimNego'])->name('kost.nego');

// Jadi Mitra (Pengajuan Pemilik Kost RT 07)
Route::get('/jadi-mitra', [MitraController::class, 'create'])->name('mitra.create');
Route::post('/jadi-mitra', [MitraController::class, 'store'])->name('mitra.store');

// Dashboard Pemilik Kost
Route::get('/pemilik', [PemilikController::class, 'index'])->name('pemilik.dashboard');
Route::post('/pemilik/kamar/{id}/toggle', [PemilikController::class, 'toggleKamarStatus'])->name('pemilik.kamar.toggle');
Route::post('/pemilik/kamar/tambah', [PemilikController::class, 'tambahKamar'])->name('pemilik.kamar.tambah');

// Dashboard Admin RT 07
Route::get('/admin', [AdminController::class, 'index'])->name('admin.dashboard');
Route::post('/admin/pengajuan/{id}/setujui', [AdminController::class, 'setujuiPengajuan'])->name('admin.pengajuan.setujui');
Route::post('/admin/pengajuan/{id}/tolak', [AdminController::class, 'tolakPengajuan'])->name('admin.pengajuan.tolak');

// Autentikasi Masuk & Keluar
Route::get('/masuk', [AuthController::class, 'showLogin'])->name('login');
Route::post('/masuk', [AuthController::class, 'login'])->name('login.post');
Route::get('/keluar', [AuthController::class, 'logout'])->name('logout');
