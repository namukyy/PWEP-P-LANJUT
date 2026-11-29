@extends('layouts.app')

@section('title', 'Kosdedor - Kost di RT 07 Trini, Sudah Dicek Pengurus Warga')

@section('content')
<!-- Hero Section (Figma: div.hero) -->
<section class="hero-section">
    <div class="container">
        <div class="row align-items-center g-5">
            <!-- Left Column: Copywriting & Search Bar -->
            <div class="col-lg-7">
                <h1 class="hero-title mb-3">
                    Kost di RT 07 Trini,<br>sudah dicek pengurus warga.
                </h1>
                <p class="text-secondary fs-5 mb-4" style="line-height: 1.6; max-width: 540px;">
                    Semua kost di Kosdedor terdaftar lewat admin dan memenuhi SOP lingkungan. Cari, bandingkan, lalu nego langsung dengan pemiliknya.
                </p>

                <!-- Search Bar Container (Figma: div.search) -->
                <div class="bg-white p-2 rounded-3 border shadow-sm">
                    <form action="{{ route('kost.index') }}" method="GET" class="row g-2 align-items-center">
                        <!-- Tipe Kost Dropdown -->
                        <div class="col-md-5 col-12">
                            <select name="tipe" class="form-select border-0 bg-light py-2 rounded-3">
                                <option value="Semua tipe">Semua tipe</option>
                                <option value="Putra">Putra</option>
                                <option value="Putri">Putri</option>
                                <option value="Campur">Campur</option>
                            </select>
                        </div>

                        <!-- Harga Maksimal Input -->
                        <div class="col-md-4 col-12">
                            <input type="number" name="harga_max" class="form-control border-0 bg-light py-2 rounded-3" placeholder="Harga maks. (Rp)">
                        </div>

                        <!-- Tombol Cari Kost -->
                        <div class="col-md-3 col-12">
                            <button type="submit" class="btn btn-amber w-100 py-2 rounded-3 fw-bold">
                                Cari kost
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Right Column: Board Keunggulan (Figma: div.board) -->
            <div class="col-lg-5">
                <div class="board-box shadow-sm">
                    <!-- Item 1 -->
                    <div class="d-flex align-items-start gap-3 mb-4">
                        <div class="icon-circle-teal">
                            <i class="fa-solid fa-check"></i>
                        </div>
                        <div>
                            <h6 class="fw-bold text-dark mb-1">Terverifikasi RT 07</h6>
                            <p class="text-muted small mb-0">Pemilik mendaftar lewat admin</p>
                        </div>
                    </div>

                    <!-- Item 2 -->
                    <div class="d-flex align-items-start gap-3 mb-4">
                        <div class="icon-circle-teal">
                            <i class="fa-regular fa-comment-dots"></i>
                        </div>
                        <div>
                            <h6 class="fw-bold text-dark mb-1">Nego Langsung</h6>
                            <p class="text-muted small mb-0">Pesan otomatis sudah terisi</p>
                        </div>
                    </div>

                    <!-- Item 3 -->
                    <div class="d-flex align-items-start gap-3">
                        <div class="icon-circle-teal">
                            <i class="fa-solid fa-location-dot"></i>
                        </div>
                        <div>
                            <h6 class="fw-bold text-dark mb-1">Hanya area Trini, Sleman</h6>
                            <p class="text-muted small mb-0">Dekat, tetangga, mudah dicek</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Section: Kost yang Masih Kosong (Figma: section) -->
<section class="py-5">
    <div class="container">
        <div class="d-flex justify-content-between align-items-end mb-4">
            <div>
                <h3 class="fw-bold text-dark mb-0">Kost yang masih kosong</h3>
            </div>
            <a href="{{ route('kost.index') }}" class="btn btn-outline-teal px-3 py-1">
                Lihat semua
            </a>
        </div>

        <!-- Grid Cards (Figma: div#g-home) -->
        <div class="row g-4">
            @forelse($kosts->take(4) as $kost)
                <div class="col-lg-3 col-md-6">
                    <div class="kost-card">
                        <!-- Top Banner / Icon Preview -->
                        <div class="kost-card-hero" style="background-color: {{ $kost->bg_color ?? '#ccfbf1' }};">
                            <!-- Status Badge -->
                            <span class="badge-tersedia position-absolute top-0 start-0 m-3">
                                {{ $kost->status }}
                            </span>
                            <!-- Favorite Button -->
                            <button class="fav-btn" title="Simpan favorit" onclick="this.innerHTML = (this.innerHTML === '♥' ? '♡' : '♥')">
                                ♡
                            </button>
                            <!-- Big Emoji Icon (from Figma) -->
                            <span>{{ $kost->icon_emoji ?? '🏠' }}</span>
                        </div>

                        <!-- Card Body -->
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
                <div class="col-12 text-center py-5 text-muted">
                    <i class="fa-solid fa-house-circle-xmark fa-3x mb-3 text-secondary opacity-50"></i>
                    <h5>Tidak ada kost yang cocok dengan kriteria pencarian</h5>
                    <a href="{{ route('home') }}" class="btn btn-outline-teal mt-2">Reset Pencarian</a>
                </div>
            @endforelse
        </div>
    </div>
</section>

<!-- Section: Kenapa Kosdedor (Figma: section) -->
<section class="py-5 bg-white border-top border-bottom">
    <div class="container">
        <h3 class="fw-bold text-dark mb-4">Kenapa Kosdedor</h3>
        <div class="row g-4">
            <!-- Feature 1 -->
            <div class="col-md-3 col-6">
                <div class="p-3 border rounded-3 h-100 bg-light">
                    <h6 class="fw-bold text-dark mb-2">Pemilik terverifikasi</h6>
                    <p class="text-muted small mb-0">Admin memeriksa setiap pemilik sebelum kost tampil di web.</p>
                </div>
            </div>
            <!-- Feature 2 -->
            <div class="col-md-3 col-6">
                <div class="p-3 border rounded-3 h-100 bg-light">
                    <h6 class="fw-bold text-dark mb-2">Status kamar terbaru</h6>
                    <p class="text-muted small mb-0">Label tersedia atau penuh diperbarui langsung oleh pemilik.</p>
                </div>
            </div>
            <!-- Feature 3 -->
            <div class="col-md-3 col-6">
                <div class="p-3 border rounded-3 h-100 bg-light">
                    <h6 class="fw-bold text-dark mb-2">Aturan kost jelas</h6>
                    <p class="text-muted small mb-0">Jam malam dan aturan tamu terlihat sebelum Anda memutuskan.</p>
                </div>
            </div>
            <!-- Feature 4 -->
            <div class="col-md-3 col-6">
                <div class="p-3 border rounded-3 h-100 bg-light">
                    <h6 class="fw-bold text-dark mb-2">Ada admin saat butuh</h6>
                    <p class="text-muted small mb-0">Ada kendala di web? Hubungi pengurus RT 07 kapan saja.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Section: Punya Kost di RT 07? (Figma: div.box) -->
<section class="py-5">
    <div class="container">
        <div class="card border-0 rounded-4 shadow-sm p-4 p-md-5" style="background: linear-gradient(135deg, #f0fdfa 0%, #ffffff 100%); border: 1px solid #ccfbf1 !important;">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-4">
                <div>
                    <h4 class="fw-bold text-dark mb-2">Punya kost di RT 07?</h4>
                    <p class="text-secondary mb-0">Ajukan diri ke admin. Setelah lolos SOP, akun pemilik Anda aktif.</p>
                </div>
                <div>
                    <a href="{{ route('mitra.create') }}" class="btn btn-amber px-4 py-3 fw-bold rounded-3 shadow-sm">
                        Ajukan Jadi Mitra
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection
