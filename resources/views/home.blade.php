@extends('layouts.app')

@section('title', 'Kosdedor - Kost di RT 07 Trini, Sudah Dicek Pengurus Warga')

@section('content')
<!-- Hero Section (Figma: div.hero) -->
<section class="hero-section">
    <div class="container">
        <div class="row align-items-center g-4 g-lg-5">
            <!-- Left Column: Copywriting & Search Bar -->
            <div class="col-lg-7">
                <h1 class="hero-title mb-3">
                    Kost di RT 07<br>Trini, sudah dicek<br>pengurus warga.
                </h1>
                <p class="mb-4" style="color: #6B5D52; font-size: 14.5px; line-height: 1.6; max-width: 470px;">
                    Semua kost di Kosdedor terdaftar lewat admin dan memenuhi SOP lingkungan. Cari, bandingkan, lalu nego langsung dengan pemiliknya.
                </p>

                <!-- Search Bar Container (Figma: div.search) -->
                <div class="bg-white p-2 rounded-3" style="border: 1px solid var(--kd-border); max-width: 520px;">
                    <form action="{{ route('kost.index') }}" method="GET" class="row g-2 align-items-center">
                        <!-- Tipe Kost Dropdown -->
                        <div class="col-md-5 col-12">
                            <select name="tipe" class="form-select border-0 py-2 rounded-2" style="background: #F5EFE8; font-size: 13px; color: #3D2A1E;">
                                <option value="Semua tipe">Semua tipe</option>
                                <option value="Putra">Putra</option>
                                <option value="Putri">Putri</option>
                                <option value="Campur">Campur</option>
                            </select>
                        </div>

                        <!-- Harga Maksimal Input -->
                        <div class="col-md-4 col-12">
                            <input type="number" name="harga_max" class="form-control border-0 py-2 rounded-2" style="background: #F5EFE8; font-size: 13px; color: #3D2A1E;" placeholder="Harga maks. (Rp)">
                        </div>

                        <!-- Tombol Cari Kost -->
                        <div class="col-md-3 col-12">
                            <button type="submit" class="btn btn-amber w-100 py-2 rounded-2 fw-bold" style="font-size: 13px;">
                                Cari kost
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Right Column: Board Keunggulan (Figma: div.board) -->
            <div class="col-lg-5">
                <div class="board-box">
                    <!-- Item 1 -->
                    <div class="d-flex align-items-center gap-3 mb-3">
                        <div class="icon-circle-teal">
                            <i class="fa-solid fa-check"></i>
                        </div>
                        <div>
                            <div class="fw-bold" style="color: #3D2A1E; font-size: 13.5px;">Terverifikasi RT 07</div>
                            <div class="text-muted" style="font-size: 12px;">Pemilik mendaftar lewat admin</div>
                        </div>
                    </div>

                    <!-- Item 2 -->
                    <div class="d-flex align-items-center gap-3 mb-3">
                        <div class="icon-circle-teal">
                            <i class="fa-regular fa-comment-dots"></i>
                        </div>
                        <div>
                            <div class="fw-bold" style="color: #3D2A1E; font-size: 13.5px;">Nego Langsung</div>
                            <div class="text-muted" style="font-size: 12px;">Pesan otomatis sudah terisi</div>
                        </div>
                    </div>

                    <!-- Item 3 -->
                    <div class="d-flex align-items-center gap-3">
                        <div class="icon-circle-teal">
                            <i class="fa-solid fa-location-dot" style="color: #C2410C;"></i>
                        </div>
                        <div>
                            <div class="fw-bold" style="color: #3D2A1E; font-size: 13.5px;">Hanya area Trini, Sleman</div>
                            <div class="text-muted" style="font-size: 12px;">Dekat, tetangga, mudah dicek</div>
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
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h4 class="fw-bold mb-0" style="color: #1E1611;">Kost yang masih kosong</h4>
            <a href="{{ route('kost.index') }}" class="btn btn-outline-teal px-3 py-1">
                Lihat semua
            </a>
        </div>

        <!-- Grid Cards (Figma: 3 cards) -->
        <div class="row g-4">
            @forelse($kosts->take(3) as $kost)
                @php
                    $cardBg = ($kost->bg_color && $kost->bg_color !== '#ccfbf1') ? $kost->bg_color : '#EDE0D4';
                @endphp
                <div class="col-lg-4 col-md-6">
                    <div class="kost-card">
                        <!-- Top Banner / Icon Preview -->
                        <div class="kost-card-hero" style="background-color: {{ $cardBg }};">
                            <!-- Status Badge -->
                            <span class="badge-tersedia position-absolute top-0 start-0 m-3">
                                {{ $kost->status }}
                            </span>
                            <!-- Favorite Button -->
                            <button type="button" class="fav-btn" title="Simpan favorit" onclick="event.preventDefault(); event.stopPropagation(); this.classList.toggle('is-fav'); this.innerHTML = this.classList.contains('is-fav') ? '♥' : '♡';">
                                ♡
                            </button>
                            <!-- Big Emoji Icon (from Figma) -->
                            <span>{{ $kost->icon_emoji ?? '🏠' }}</span>
                        </div>

                        <!-- Card Body -->
                        <div class="p-3 d-flex flex-column flex-grow-1">
                            <h6 class="fw-bold mb-1" style="color: #1E1611; font-size: 15px;">
                                <a href="{{ route('kost.show', $kost->id) }}" class="text-decoration-none stretched-link" style="color: #1E1611;">
                                    {{ $kost->nama_kost }}
                                </a>
                            </h6>
                            <p class="text-muted mb-2" style="font-size: 12px;">{{ $kost->jarak_kampus }}</p>

                            <div class="d-flex align-items-baseline gap-1 my-2">
                                <span class="fw-bold" style="color: #3D2A1E; font-size: 18px;">Rp {{ number_format($kost->harga_per_bulan, 0, ',', '.') }}</span>
                                <span class="text-muted" style="font-size: 12px;">/ bulan</span>
                            </div>

                            <div class="mt-auto pt-1">
                                @if($kost->terverifikasi_rt)
                                    <span class="badge-verified-rt">Terverifikasi RT 07</span>
                                @endif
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
<section class="pt-2 pb-5">
    <div class="container">
        <h4 class="fw-bold mb-4" style="color: #1E1611;">Kenapa Kosdedor</h4>
        <div class="row g-4">
            <div class="col-md-3 col-6">
                <div class="kd-why-item">
                    <h6 class="fw-bold mb-1" style="color: #1E1611; font-size: 13.5px;">Pemilik terverifikasi</h6>
                    <p class="text-muted mb-0" style="font-size: 12px; line-height: 1.5;">Admin memeriksa setiap pemilik sebelum kost tampil.</p>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="kd-why-item">
                    <h6 class="fw-bold mb-1" style="color: #1E1611; font-size: 13.5px;">Status kamar terbaru</h6>
                    <p class="text-muted mb-0" style="font-size: 12px; line-height: 1.5;">Label tersedia atau penuh diperbarui langsung oleh pemilik.</p>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="kd-why-item">
                    <h6 class="fw-bold mb-1" style="color: #1E1611; font-size: 13.5px;">Aturan kost jelas</h6>
                    <p class="text-muted mb-0" style="font-size: 12px; line-height: 1.5;">Jam malam dan aturan tamu terlihat sebelum Anda memutuskan.</p>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="kd-why-item">
                    <h6 class="fw-bold mb-1" style="color: #1E1611; font-size: 13.5px;">Ada admin saat butuh</h6>
                    <p class="text-muted mb-0" style="font-size: 12px; line-height: 1.5;">Ada kendala di web? Hubungi kami kapan saja.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Section: Laporkan Kendala (fitur laporan pengguna) -->
<section class="pb-4">
    <div class="container">
        <div class="kd-cta-box">
            <div class="row g-3 align-items-center">
                <div class="col-md-5">
                    <h6 class="fw-bold mb-1" style="color: #1E1611; font-size: 15px;">Ada kendala di web?</h6>
                    <p class="text-muted mb-0" style="font-size: 13px;">Laporkan ke admin RT 07. Laporan Anda akan tampil di dashboard admin.</p>
                </div>
                <div class="col-md-7">
                    <form action="{{ route('kendala.store') }}" method="POST" class="row g-2">
                        @csrf
                        <div class="col-sm-4">
                            <input type="text" name="nama_pelapor" class="form-control form-control-sm" placeholder="Nama Anda" value="{{ old('nama_pelapor') }}" required>
                        </div>
                        <div class="col-sm-6">
                            <input type="text" name="laporan" class="form-control form-control-sm" placeholder="Tulis kendala yang Anda temui" value="{{ old('laporan') }}" maxlength="1000" required>
                        </div>
                        <div class="col-sm-2 d-grid">
                            <button type="submit" class="btn btn-kd btn-sm">Kirim</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Section: Punya Kost di RT 07? (Figma: div.box) -->
<section class="pb-5">
    <div class="container">
        <div class="kd-cta-box">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
                <div>
                    <h6 class="fw-bold mb-1" style="color: #1E1611; font-size: 15px;">Punya kost di RT 07?</h6>
                    <p class="text-muted mb-0" style="font-size: 13px;">Ajukan diri ke admin. Setelah lolos SOP, akun pemilik Anda aktif.</p>
                </div>
                <div>
                    <a href="{{ route('mitra.create') }}" class="btn btn-kd px-4 py-2">
                        Ajukan jadi mitra
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection
