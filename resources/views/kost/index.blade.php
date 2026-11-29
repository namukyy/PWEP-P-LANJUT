@extends('layouts.app')

@section('title', 'Cari Kost - Kosdedor RT 07 Trini')

@section('content')
<div class="container py-5">
    <div class="mb-4">
        <h2 class="fw-bold text-dark mb-1">Cari Kost di RT 07 Trini</h2>
        <p class="text-muted">Temukan kamar kost terverifikasi pengurus RT 07 Trini, Sleman</p>
    </div>

    <!-- Filter Bar -->
    <div class="card border-0 shadow-sm rounded-4 p-3 mb-4 bg-white">
        <form action="{{ route('kost.index') }}" method="GET" class="row g-2 align-items-center">
            <div class="col-md-4 col-12">
                <input type="text" name="q" class="form-control bg-light border-0 py-2" placeholder="Cari nama kost atau jalan..." value="{{ request('q') }}">
            </div>
            <div class="col-md-3 col-6">
                <select name="tipe" class="form-select bg-light border-0 py-2">
                    <option value="Semua tipe">Semua tipe</option>
                    <option value="Putra" {{ request('tipe') === 'Putra' ? 'selected' : '' }}>Putra</option>
                    <option value="Putri" {{ request('tipe') === 'Putri' ? 'selected' : '' }}>Putri</option>
                    <option value="Campur" {{ request('tipe') === 'Campur' ? 'selected' : '' }}>Campur</option>
                </select>
            </div>
            <div class="col-md-3 col-6">
                <input type="number" name="harga_max" class="form-control bg-light border-0 py-2" placeholder="Harga maks. (Rp)" value="{{ request('harga_max') }}">
            </div>
            <div class="col-md-2 col-12">
                <button type="submit" class="btn btn-amber w-100 py-2 fw-bold">
                    <i class="fa-solid fa-filter me-1"></i> Filter
                </button>
            </div>
        </form>
    </div>

    <!-- Grid Kost -->
    <div class="row g-4">
        @forelse($kosts as $kost)
            <div class="col-lg-3 col-md-6">
                <div class="kost-card">
                    <!-- Top Icon / Banner -->
                    <div class="kost-card-hero" style="background-color: {{ $kost->bg_color ?? '#ccfbf1' }};">
                        <span class="{{ $kost->status === 'Tersedia' ? 'badge-tersedia' : 'badge-penuh' }} position-absolute top-0 start-0 m-3">
                            {{ $kost->status }}
                        </span>
                        <button class="fav-btn" title="Simpan favorit" onclick="this.innerHTML = (this.innerHTML === '♥' ? '♡' : '♥')">
                            ♡
                        </button>
                        <span>{{ $kost->icon_emoji ?? '🏠' }}</span>
                    </div>

                    <div class="p-3 d-flex flex-column flex-grow-1">
                        <h5 class="fw-bold text-dark mb-1">
                            <a href="{{ route('kost.show', $kost->id) }}" class="text-dark text-decoration-none">
                                {{ $kost->nama_kost }}
                            </a>
                        </h5>
                        <p class="text-muted small mb-2">{{ $kost->jarak_kampus }}</p>

                        <div class="d-flex align-items-baseline gap-1 my-2">
                            <span class="fw-bold fs-5" style="color: #0f766e;">Rp {{ number_format($kost->harga_per_bulan, 0, ',', '.') }}</span>
                            <span class="text-muted small">/ bulan</span>
                        </div>

                        <div class="mt-auto pt-2 d-flex justify-content-between align-items-center">
                            @if($kost->terverifikasi_rt)
                                <span class="badge-verified-rt">Terverifikasi RT 07</span>
                            @endif
                            <a href="{{ route('kost.show', $kost->id) }}" class="btn btn-sm btn-outline-secondary rounded-pill px-3">
                                Detail
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-12 text-center py-5">
                <h5 class="text-muted">Belum ada data kost yang sesuai.</h5>
                <a href="{{ route('kost.index') }}" class="btn btn-outline-teal mt-2">Tampilkan Semua</a>
            </div>
        @endforelse
    </div>
</div>
@endsection
