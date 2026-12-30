@extends('layouts.app')

@section('title', 'Dashboard Pemilik Kost - Kosdedor')

@section('content')
<div class="container py-5">
    @php
        $bisaKelola = $kost !== null && $kost->user_id === auth()->id();

        $badgeKamarPemilik = fn (string $status) => match ($status) {
            \App\Models\Kamar::STATUS_TERSEDIA => 'badge-tersedia',
            \App\Models\Kamar::STATUS_DIPESAN => 'badge-dipesan',
            default => 'badge-penuh',
        };

        $labelBooking = [
            \App\Models\Booking::STATUS_PENDING_PAYMENT => ['Menunggu pembayaran', 'bg-warning text-dark'],
            \App\Models\Booking::STATUS_MENUNGGU_KONFIRMASI => ['Menunggu konfirmasi', 'bg-primary'],
            \App\Models\Booking::STATUS_CONFIRMED => ['Dikonfirmasi', 'bg-success'],
            \App\Models\Booking::STATUS_COMPLETED => ['Selesai', 'bg-secondary'],
            \App\Models\Booking::STATUS_EXPIRED => ['Kedaluwarsa', 'bg-secondary'],
            \App\Models\Booking::STATUS_CANCELLED => ['Dibatalkan', 'bg-danger'],
            \App\Models\Booking::STATUS_REJECTED => ['Ditolak', 'bg-danger'],
            \App\Models\Booking::STATUS_REFUNDED => ['Refund selesai', 'bg-info text-dark'],
        ];
    @endphp

    <!-- Header Dashboard -->
    <div class="mb-4">
        <h2 class="fw-bold text-dark mb-1">Dashboard pemilik</h2>
        <p class="text-secondary">
            Halo, {{ auth()->user()?->name ?? 'Pemilik Kost' }}.
            Kelola kamar {{ $kost?->nama_kost ?? 'kost Anda' }} di sini.
        </p>
    </div>

    @if(!$kost)
        <div class="alert alert-info rounded-4 border-0 shadow-sm">
            Akun Anda belum memiliki kost terdaftar. Ajukan lewat menu
            <a href="{{ route('mitra.create') }}" class="alert-link">Jadi mitra</a>.
        </div>
    @endif

    <!-- 4 Stats Cards (Figma: div.stats) -->
    <div class="row g-3 mb-5">
        <!-- Total Kamar -->
        <div class="col-lg-3 col-6">
            <div class="card border-0 shadow-sm rounded-4 p-4 bg-white">
                <span class="text-secondary small d-block mb-1">Total kamar</span>
                <h2 class="fw-bold text-dark mb-0">{{ $totalKamar }}</h2>
            </div>
        </div>
        <!-- Kamar Kosong -->
        <div class="col-lg-3 col-6">
            <div class="card border-0 shadow-sm rounded-4 p-4 bg-white">
                <span class="text-secondary small d-block mb-1">Kamar kosong</span>
                <h2 class="fw-bold text-dark mb-0">{{ $kamarKosong }}</h2>
                <small class="text-muted">Dipesan: {{ $kamarDipesan ?? 0 }}</small>
            </div>
        </div>
        <!-- Pesan Nego Baru -->
        <div class="col-lg-3 col-6">
            <div class="card border-0 shadow-sm rounded-4 p-4 bg-white">
                <span class="text-secondary small d-block mb-1">Pesan nego baru</span>
                <h2 class="fw-bold text-dark mb-0" style="color: #0f766e;">{{ $pesanBaru }}</h2>
            </div>
        </div>
        <!-- Rating -->
        <div class="col-lg-3 col-6">
            <div class="card border-0 shadow-sm rounded-4 p-4 bg-white">
                <span class="text-secondary small d-block mb-1">Rating</span>
                <h2 class="fw-bold text-warning mb-0">{{ str_replace('.', ',', $rating) }}</h2>
            </div>
        </div>
    </div>

    <!-- Section: Kamar Saya (Figma: div.sec-h & table) -->
    <div class="card border-0 shadow-sm rounded-4 overflow-hidden bg-white mb-5">
        <div class="p-4 border-bottom d-flex justify-content-between align-items-center">
            <h4 class="fw-bold text-dark mb-0">Kamar saya</h4>
            @if($bisaKelola)
                <button class="btn btn-amber btn-sm px-3 py-2 fw-bold" data-bs-toggle="modal" data-bs-target="#modalTambahKamar">
                    <i class="fa-solid fa-plus me-1"></i> Tambah kamar
                </button>
            @endif
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light small text-muted">
                    <tr>
                        <th class="ps-4">Kamar</th>
                        <th>Harga</th>
                        <th>Status</th>
                        <th class="text-end pe-4">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($kamars as $kamar)
                        <tr>
                            <td class="ps-4 fw-bold text-dark">{{ $kamar->kode_kamar }}</td>
                            <td>Rp {{ number_format($kamar->harga, 0, ',', '.') }}</td>
                            <td>
                                <span class="{{ $badgeKamarPemilik($kamar->status) }}">
                                    {{ $kamar->status }}
                                </span>
                            </td>
                            <td class="text-end pe-4">
                                @if($kamar->status === \App\Models\Kamar::STATUS_DIPESAN)
                                    <span class="text-muted small">Sedang dipesan</span>
                                @elseif($bisaKelola)
                                    <form action="{{ route('pemilik.kamar.toggle', $kamar->id) }}" method="POST" class="d-inline">
                                        @csrf
                                        @if($kamar->status === 'Tersedia')
                                            <button type="submit" class="btn btn-outline-danger btn-sm rounded-pill px-3">
                                                Tandai penuh
                                            </button>
                                        @else
                                            <button type="submit" class="btn btn-outline-success btn-sm rounded-pill px-3">
                                                Tandai tersedia
                                            </button>
                                        @endif
                                    </form>
                                @else
                                    <span class="text-muted small">-</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="text-center py-4 text-muted">Belum ada kamar yang terdaftar.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Section: Pesanan Booking Masuk -->
    <div class="card border-0 shadow-sm rounded-4 overflow-hidden bg-white mb-5">
        <div class="p-4 border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2">
            <h4 class="fw-bold text-dark mb-0">
                Pesanan masuk
                @if(($pesananMenunggu ?? 0) > 0)
                    <span class="badge bg-primary rounded-pill ms-2">{{ $pesananMenunggu }} perlu dikonfirmasi</span>
                @endif
            </h4>
            <small class="text-muted">Booking dengan DP terverifikasi menunggu keputusan Anda.</small>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light small text-muted">
                    <tr>
                        <th class="ps-4">Kode / Penyewa</th>
                        <th>Kamar</th>
                        <th>Tanggal masuk</th>
                        <th>Total / DP</th>
                        <th>Status</th>
                        <th class="text-end pe-4">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($bookings ?? [] as $booking)
                        @php
                            [$label, $kelas] = $labelBooking[$booking->status] ?? [$booking->status, 'bg-secondary'];
                        @endphp
                        <tr>
                            <td class="ps-4">
                                <div class="fw-bold text-dark">{{ $booking->kode_booking }}</div>
                                <div class="small text-dark">{{ $booking->nama_penyewa }}</div>
                                <div class="small text-muted">
                                    <i class="fa-brands fa-whatsapp text-success"></i> {{ $booking->whatsapp }}
                                    &middot; {{ $booking->email }}
                                </div>
                            </td>
                            <td class="fw-semibold">{{ $booking->kamar?->kode_kamar ?? '-' }}</td>
                            <td class="small">
                                {{ $booking->tanggal_masuk?->format('d M Y') }}
                                <div class="text-muted">{{ $booking->durasi_bulan }} bulan</div>
                            </td>
                            <td class="small">
                                <div class="fw-semibold">Rp {{ number_format($booking->harga_sewa, 0, ',', '.') }}</div>
                                <div class="text-muted">DP: Rp {{ number_format($booking->nominal_dp, 0, ',', '.') }}</div>
                            </td>
                            <td>
                                <span class="badge {{ $kelas }} badge-status">{{ $label }}</span>
                            </td>
                            <td class="text-end pe-4">
                                @if($booking->status === \App\Models\Booking::STATUS_MENUNGGU_KONFIRMASI)
                                    @if($bisaKelola)
                                        <div class="d-inline-flex gap-1">
                                            <form action="{{ route('pemilik.booking.konfirmasi', $booking->id) }}" method="POST" class="d-inline"
                                                  onsubmit="return confirm('Konfirmasi booking {{ $booking->kode_booking }}? Kamar akan menjadi Penuh.');">
                                                @csrf
                                                <button type="submit" class="btn btn-sm btn-success rounded-pill px-3 fw-semibold">
                                                    Konfirmasi
                                                </button>
                                            </form>
                                            <form action="{{ route('pemilik.booking.tolak', $booking->id) }}" method="POST" class="d-inline"
                                                  onsubmit="return confirm('Tolak booking {{ $booking->kode_booking }}? Kamar kembali Tersedia dan admin akan memproses refund.');">
                                                @csrf
                                                <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill px-3">
                                                    Tolak
                                                </button>
                                            </form>
                                        </div>
                                    @else
                                        <span class="text-muted small">-</span>
                                    @endif
                                @elseif($booking->status === \App\Models\Booking::STATUS_CONFIRMED)
                                    @if($bisaKelola)
                                        <form action="{{ route('pemilik.booking.selesai', $booking->id) }}" method="POST" class="d-inline"
                                              onsubmit="return confirm('Tandai booking {{ $booking->kode_booking }} selesai? Kamar akan kembali Tersedia.');">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-outline-success rounded-pill px-3">
                                                Selesaikan sewa
                                            </button>
                                        </form>
                                    @else
                                        <span class="text-muted small">-</span>
                                    @endif
                                @else
                                    <span class="text-muted small">-</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-4 text-muted">Belum ada pesanan booking untuk kost ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Section: Pesan Masuk (Figma: div.sec-h & div.box) -->
    <div class="mb-5">
        <h4 class="fw-bold text-dark mb-3">Pesan masuk</h4>
        @forelse($pesanNegos as $nego)
            <div class="card border-0 shadow-sm rounded-4 p-4 mb-3 bg-white" style="border-left: 4px solid #0f766e !important;">
                <div class="d-flex justify-content-between align-items-start mb-2">
                    <h6 class="fw-bold text-dark mb-0">{{ $nego->nama_pengirim }}</h6>
                    <small class="text-muted">{{ $nego->created_at->diffForHumans() }}</small>
                </div>
                <p class="text-secondary mb-3">{{ $nego->pesan }}</p>
                <div>
                    @if($nego->whatsapp_pengirim)
                        <a href="https://wa.me/{{ $nego->whatsapp_pengirim }}?text={{ urlencode('Halo '.$nego->nama_pengirim.', mengenai pesan nego kost '.($kost?->nama_kost ?? 'Kosdedor').'...') }}" target="_blank" class="btn btn-outline-teal btn-sm rounded-pill px-3">
                            <i class="fa-brands fa-whatsapp me-1"></i> Balas lewat WhatsApp
                        </a>
                    @else
                        <span class="badge bg-light text-muted border">No WA tidak dicantumkan</span>
                    @endif
                </div>
            </div>
        @empty
            <div class="card border-0 shadow-sm rounded-4 p-4 text-center text-muted">
                Belum ada pesan nego yang masuk.
            </div>
        @endforelse
    </div>
</div>

<!-- Modal Tambah Kamar -->
@if($bisaKelola && $kost)
<div class="modal fade" id="modalTambahKamar" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content rounded-4 border-0">
            <div class="modal-header border-bottom">
                <h5 class="modal-title fw-bold">Tambah Kamar Baru</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="{{ route('pemilik.kamar.tambah') }}" method="POST">
                @csrf
                <input type="hidden" name="kost_id" value="{{ $kost->id }}">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Kode / Nomor Kamar</label>
                        <input type="text" name="kode_kamar" class="form-control" placeholder="Contoh: B2, C1" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Harga Sewa / Bulan (Rp)</label>
                        <input type="number" name="harga" class="form-control" placeholder="Contoh: 850000" required>
                    </div>
                </div>
                <div class="modal-footer border-top">
                    <button type="button" class="btn btn-secondary rounded-pill" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-amber rounded-pill fw-bold">Simpan Kamar</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif
@endsection
