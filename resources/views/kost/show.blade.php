@extends('layouts.app')

@section('title', $kost->nama_kost . ' - Kosdedor RT 07 Trini')

@section('content')
<div class="container py-5">
    <nav aria-label="breadcrumb" class="mb-4">
        <ol class="breadcrumb small">
            <li class="breadcrumb-item"><a href="{{ route('home') }}" class="text-decoration-none">Beranda</a></li>
            <li class="breadcrumb-item"><a href="{{ route('kost.index') }}" class="text-decoration-none">Cari Kost</a></li>
            <li class="breadcrumb-item active" aria-current="page">{{ $kost->nama_kost }}</li>
        </ol>
    </nav>

    <div class="row g-4">
        <!-- Main Detail Left Column -->
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4 bg-white">
                <div class="d-flex align-items-center justify-content-center p-5" style="background-color: {{ $kost->bg_color ?? '#ccfbf1' }}; min-height: 220px;">
                    <span style="font-size: 80px;">{{ $kost->icon_emoji ?? '🏠' }}</span>
                </div>

                <div class="card-body p-4 p-md-5">
                    <div class="d-flex justify-content-between align-items-start mb-3 flex-wrap gap-2">
                        <div>
                            <span class="badge-verified-rt mb-2 d-inline-block">Terverifikasi RT 07 Trini</span>
                            <h2 class="fw-bold text-dark mb-1">{{ $kost->nama_kost }}</h2>
                            <p class="text-muted small mb-0">
                                <i class="fa-solid fa-location-dot text-danger me-1"></i> {{ $kost->alamat }}
                            </p>
                        </div>
                        <div>
                            <span class="badge {{ $kost->status === 'Tersedia' ? 'badge-tersedia' : 'badge-penuh' }} fs-6">
                                {{ $kost->status }}
                            </span>
                        </div>
                    </div>

                    <hr class="my-4">

                    <!-- Spesifikasi -->
                    <h5 class="fw-bold text-dark mb-3">Spesifikasi & Informasi Kost</h5>
                    <div class="row g-3 mb-4">
                        <div class="col-6 col-md-3">
                            <div class="p-3 border rounded-3 bg-light text-center">
                                <small class="text-muted d-block">Tipe</small>
                                <strong>Kost {{ $kost->tipe }}</strong>
                            </div>
                        </div>
                        <div class="col-6 col-md-3">
                            <div class="p-3 border rounded-3 bg-light text-center">
                                <small class="text-muted d-block">Jarak</small>
                                <strong>{{ $kost->jarak_kampus }}</strong>
                            </div>
                        </div>
                        <div class="col-6 col-md-3">
                            <div class="p-3 border rounded-3 bg-light text-center">
                                <small class="text-muted d-block">Rating Warga</small>
                                <strong class="text-warning"><i class="fa-solid fa-star"></i> {{ $kost->rating }}</strong>
                            </div>
                        </div>
                        <div class="col-6 col-md-3">
                            <div class="p-3 border rounded-3 bg-light text-center">
                                <small class="text-muted d-block">Pemilik</small>
                                <strong>{{ $kost->nama_pemilik }}</strong>
                            </div>
                        </div>
                    </div>

                    <!-- Fasilitas -->
                    <h5 class="fw-bold text-dark mb-3">Fasilitas</h5>
                    <div class="d-flex flex-wrap gap-2 mb-4">
                        @foreach(explode(',', $kost->fasilitas ?? 'WiFi, Kasur, Lemari, Kamar Mandi, Parkir Motor') as $f)
                            <span class="badge bg-light text-dark border px-3 py-2 rounded-pill small">
                                <i class="fa-solid fa-check text-success me-1"></i> {{ trim($f) }}
                            </span>
                        @endforeach
                    </div>

                    <!-- Deskripsi -->
                    <h5 class="fw-bold text-dark mb-3">Deskripsi Lingkungan</h5>
                    <p class="text-secondary lh-base mb-4">
                        {{ $kost->deskripsi ?? 'Kost ini telah diverifikasi oleh pengurus RT 07 Trini, Sinduadi, Mlati, Sleman. Memenuhi standar keamanan, jam malam kondusif, dan bebas banjir.' }}
                    </p>

                    <!-- Daftar Kamar -->
                    @if($kost->kamars->count() > 0)
                        <h5 class="fw-bold text-dark mb-3">Daftar Kamar &amp; Status</h5>
                        <div class="table-responsive">
                            <table class="table align-middle">
                                <thead class="table-light small">
                                    <tr>
                                        <th>Kode Kamar</th>
                                        <th>Harga Sewa</th>
                                        <th>Status</th>
                                        <th class="text-end">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($kost->kamars as $kamar)
                                        @php
                                            $badgeKamar = match ($kamar->status) {
                                                \App\Models\Kamar::STATUS_TERSEDIA => 'badge-tersedia',
                                                \App\Models\Kamar::STATUS_DIPESAN => 'badge-dipesan',
                                                default => 'badge-penuh',
                                            };
                                        @endphp
                                        <tr>
                                            <td class="fw-bold">{{ $kamar->kode_kamar }}</td>
                                            <td style="color: #0f766e;" class="fw-bold">Rp {{ number_format($kamar->harga, 0, ',', '.') }}</td>
                                            <td>
                                                <span class="{{ $badgeKamar }}">
                                                    {{ $kamar->status }}
                                                </span>
                                            </td>
                                            <td class="text-end">
                                                @if($kamar->status === \App\Models\Kamar::STATUS_TERSEDIA)
                                                    @auth
                                                        @if(auth()->user()->role === 'pengguna')
                                                            <a href="{{ route('booking.create', $kamar->id) }}" class="btn btn-kd btn-sm px-3 py-1">
                                                                <i class="fa-solid fa-calendar-check me-1"></i> Booking
                                                            </a>
                                                        @else
                                                            <span class="text-muted small">-</span>
                                                        @endif
                                                    @else
                                                        <a href="{{ route('login') }}" class="btn btn-outline-teal btn-sm px-3 py-1">
                                                            Masuk untuk booking
                                                        </a>
                                                    @endauth
                                                @else
                                                    <span class="text-muted small">-</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <!-- Right Column: Nego Langsung & Kontak Pemilik -->
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm rounded-4 p-4 bg-white sticky-top" style="top: 100px;">
                <div class="mb-3">
                    <small class="text-muted">Mulai dari</small>
                    <div class="d-flex align-items-baseline gap-1">
                        <h3 class="fw-bold mb-0" style="color: #0f766e;">Rp {{ number_format($kost->harga_per_bulan, 0, ',', '.') }}</h3>
                        <span class="text-muted small">/ bulan</span>
                    </div>
                </div>

                <div class="p-3 bg-light rounded-3 mb-4">
                    <div class="d-flex align-items-center gap-3">
                        <div class="icon-circle-teal">
                            <i class="fa-solid fa-user-check"></i>
                        </div>
                        <div>
                            <small class="text-muted">Pemilik Kost</small>
                            <div class="fw-bold text-dark">{{ $kost->nama_pemilik }}</div>
                            <small class="text-muted">Terdaftar di RT 07 Trini</small>
                        </div>
                    </div>
                </div>

                <!-- Form Nego Langsung (Fitur Utama Figma KEL-5) -->
                <h6 class="fw-bold text-dark mb-2"><i class="fa-regular fa-comment-dots text-primary me-1"></i> Nego Langsung</h6>
                <p class="text-muted small mb-3">Kirim penawaran harga atau pertanyaan langsung ke pemilik:</p>

                <form action="{{ route('kost.nego', $kost->id) }}" method="POST">
                    @csrf
                    <div class="mb-2">
                        <input type="text" name="nama_pengirim" class="form-control form-control-sm" placeholder="Nama Anda (calon penghuni)" required>
                    </div>
                    <div class="mb-2">
                        <input type="text" name="whatsapp_pengirim" class="form-control form-control-sm" placeholder="Nomor WhatsApp Anda">
                    </div>
                    <div class="mb-2">
                        <select name="kode_kamar" class="form-select form-select-sm">
                            <option value="">Pilih kamar (opsional)</option>
                            @foreach($kost->kamars->where('status', 'Tersedia') as $kamar)
                                <option value="{{ $kamar->kode_kamar }}" {{ old('kode_kamar') === $kamar->kode_kamar ? 'selected' : '' }}>
                                    Kamar {{ $kamar->kode_kamar }} &mdash; Rp {{ number_format($kamar->harga, 0, ',', '.') }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <textarea name="pesan" rows="3" class="form-control form-control-sm" required placeholder="Contoh: Kamar B1 bisa kurang dari Rp 950.000 kalau sewa 6 bulan?">{{ old('pesan') }}</textarea>
                    </div>
                    <button type="submit" class="btn btn-amber w-100 fw-bold py-2 mb-2">
                        <i class="fa-solid fa-paper-plane me-1"></i> Kirim Pesan Nego
                    </button>
                </form>

                <div class="text-center my-2 text-muted small">atau</div>

                @php
                    $waText = urlencode("Halo {$kost->nama_pemilik}, saya melihat iklan '{$kost->nama_kost}' di platform Kosdedor RT 07 Trini. Apakah masih ada kamar kosong?");
                    $waLink = "https://wa.me/{$kost->whatsapp_pemilik}?text={$waText}";
                @endphp
                <a href="{{ $waLink }}" target="_blank" class="btn btn-outline-success w-100 py-2 fw-semibold">
                    <i class="fa-brands fa-whatsapp me-1"></i> Chat WhatsApp Langsung
                </a>
            </div>
        </div>
    </div>
</div>
@endsection
