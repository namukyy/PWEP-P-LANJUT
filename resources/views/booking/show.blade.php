@extends('layouts.app')

@section('title', 'Status Booking '.$booking->kode_booking.' - Kosdedor')

@section('content')
@php
    $statusBooking = [
        'pending_payment' => ['Menunggu pembayaran DP', 'bg-warning text-dark'],
        'menunggu_konfirmasi' => ['Menunggu konfirmasi pemilik', 'bg-primary'],
        'confirmed' => ['Dikonfirmasi pemilik', 'bg-success'],
        'completed' => ['Selesai', 'bg-secondary'],
        'expired' => ['Kedaluwarsa', 'bg-secondary'],
        'cancelled' => ['Dibatalkan', 'bg-danger'],
        'rejected' => ['Ditolak pemilik', 'bg-danger'],
        'refunded' => ['Dana dikembalikan', 'bg-info text-dark'],
    ];
    $statusPayment = [
        'pending' => ['Menunggu pembayaran', 'bg-warning text-dark'],
        'paid' => ['Lunas', 'bg-success'],
        'failed' => ['Gagal', 'bg-danger'],
        'expired' => ['Kedaluwarsa', 'bg-secondary'],
        'refunded' => ['Dikembalikan', 'bg-info text-dark'],
    ];

    [$labelStatus, $kelasStatus] = $statusBooking[$booking->status] ?? [$booking->status, 'bg-secondary'];
    [$labelPayment, $kelasPayment] = $statusPayment[$payment?->status ?? ''] ?? ['-', 'bg-light text-dark border'];

    $bisaBayar = $booking->status === \App\Models\Booking::STATUS_PENDING_PAYMENT
        && $payment?->status === \App\Models\Payment::STATUS_PENDING;
@endphp

<div class="container py-4 py-lg-5">
    <nav aria-label="breadcrumb" class="mb-4">
        <ol class="breadcrumb small">
            <li class="breadcrumb-item"><a href="{{ route('home') }}" class="text-decoration-none">Beranda</a></li>
            <li class="breadcrumb-item"><a href="{{ route('booking.index') }}" class="text-decoration-none">Booking Saya</a></li>
            <li class="breadcrumb-item active" aria-current="page">{{ $booking->kode_booking }}</li>
        </ol>
    </nav>

    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
        <div>
            <h2 class="fw-bold text-dark mb-1">Status Booking</h2>
            <p class="text-secondary mb-0">
                Kode booking <strong class="text-dark">{{ $booking->kode_booking }}</strong>
            </p>
        </div>
        <span class="badge {{ $kelasStatus }} badge-status fs-6 px-3 py-2">{{ $labelStatus }}</span>
    </div>

    {{-- Pesan sesuai status booking --}}
    @if($booking->status === \App\Models\Booking::STATUS_PENDING_PAYMENT)
        <div class="alert alert-warning rounded-4 border-0 shadow-sm">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>
                    <i class="fa-solid fa-clock me-2"></i>
                    Selesaikan pembayaran DP sebelum batas waktu:
                    <strong>{{ $booking->expires_at?->format('d M Y H:i') }}</strong>
                    (<span id="countdown" class="fw-bold">-</span>)
                </div>
                <button type="button" class="btn btn-sm btn-outline-dark rounded-pill px-3" onclick="window.location.reload()">
                    <i class="fa-solid fa-rotate-right me-1"></i> Cek status pembayaran
                </button>
            </div>
        </div>
    @elseif($booking->status === \App\Models\Booking::STATUS_MENUNGGU_KONFIRMASI)
        <div class="alert alert-primary rounded-4 border-0 shadow-sm">
            <i class="fa-solid fa-circle-check me-2"></i>
            DP sudah dibayar dan terverifikasi. Sekarang menunggu <strong>konfirmasi pemilik kost</strong>.
            Kamar tetap berstatus <em>Dipesan</em> sampai pemilik mengonfirmasi.
        </div>
    @elseif($booking->status === \App\Models\Booking::STATUS_CONFIRMED)
        <div class="alert alert-success rounded-4 border-0 shadow-sm">
            <i class="fa-solid fa-house-circle-check me-2"></i>
            Booking dikonfirmasi pemilik. Kamar sudah berstatus <strong>Penuh</strong>. Silakan koordinasi dengan pemilik
            untuk check-in dan pelunasan sisa sewa.
        </div>
    @elseif($booking->status === \App\Models\Booking::STATUS_COMPLETED)
        <div class="alert alert-secondary rounded-4 border-0 shadow-sm">
            <i class="fa-solid fa-flag-checkered me-2"></i>
            Masa sewa sudah selesai dan booking ditandai <strong>completed</strong>. Kamar sudah kembali menjadi <em>Tersedia</em>.
        </div>
    @elseif($booking->status === \App\Models\Booking::STATUS_REJECTED)
        <div class="alert alert-danger rounded-4 border-0 shadow-sm">
            <i class="fa-solid fa-circle-xmark me-2"></i>
            Pemilik menolak booking ini. Kamar sudah dikembalikan menjadi <em>Tersedia</em>; admin akan memproses refund DP Anda.
        </div>
    @elseif($booking->status === \App\Models\Booking::STATUS_EXPIRED)
        <div class="alert alert-secondary rounded-4 border-0 shadow-sm">
            <i class="fa-solid fa-hourglass-end me-2"></i>
            Batas waktu pembayaran sudah lewat. Booking kedaluwarsa dan kamar dikembalikan menjadi <em>Tersedia</em>.
        </div>
    @elseif($booking->status === \App\Models\Booking::STATUS_REFUNDED)
        <div class="alert alert-info rounded-4 border-0 shadow-sm">
            <i class="fa-solid fa-rotate-left me-2"></i>
            Dana DP sudah dikembalikan melalui Midtrans.
        </div>
    @elseif($booking->status === \App\Models\Booking::STATUS_CANCELLED)
        <div class="alert alert-danger rounded-4 border-0 shadow-sm">
            <i class="fa-solid fa-ban me-2"></i>
            Booking dibatalkan dan kamar dikembalikan menjadi <em>Tersedia</em>.
        </div>
    @endif

    <div class="row g-4">
        <div class="col-lg-7">
            <!-- Detail Booking -->
            <div class="card border-0 shadow-sm rounded-4 p-4 bg-white mb-4">
                <h5 class="fw-bold text-dark mb-3">Detail Booking</h5>
                <div class="row g-3">
                    <div class="col-md-6">
                        <small class="text-muted d-block">Kost</small>
                        <strong class="text-dark">{{ $booking->kost?->nama_kost ?? '-' }}</strong>
                    </div>
                    <div class="col-md-6">
                        <small class="text-muted d-block">Kamar</small>
                        <strong class="text-dark">Kamar {{ $booking->kamar?->kode_kamar ?? '-' }}</strong>
                    </div>
                    <div class="col-md-6">
                        <small class="text-muted d-block">Nama penyewa</small>
                        <strong class="text-dark">{{ $booking->nama_penyewa }}</strong>
                    </div>
                    <div class="col-md-6">
                        <small class="text-muted d-block">Kontak</small>
                        <strong class="text-dark">{{ $booking->whatsapp }}</strong>
                        <div class="small text-muted">{{ $booking->email }}</div>
                    </div>
                    <div class="col-md-6">
                        <small class="text-muted d-block">Tanggal masuk</small>
                        <strong class="text-dark">{{ $booking->tanggal_masuk?->format('d M Y') }}</strong>
                    </div>
                    <div class="col-md-6">
                        <small class="text-muted d-block">Durasi sewa</small>
                        <strong class="text-dark">{{ $booking->durasi_bulan }} bulan</strong>
                    </div>
                    @if($booking->catatan)
                        <div class="col-12">
                            <small class="text-muted d-block">Catatan</small>
                            <span class="text-secondary">{{ $booking->catatan }}</span>
                        </div>
                    @endif
                </div>
            </div>

            <!-- Rincian Pembayaran -->
            <div class="card border-0 shadow-sm rounded-4 p-4 bg-white">
                <h5 class="fw-bold text-dark mb-3">Rincian Pembayaran</h5>
                <div class="d-flex justify-content-between py-2 border-bottom">
                    <span class="text-secondary small">Total harga sewa ({{ $booking->durasi_bulan }} bulan)</span>
                    <strong class="text-dark">Rp {{ number_format($booking->harga_sewa, 0, ',', '.') }}</strong>
                </div>
                <div class="d-flex justify-content-between py-2 border-bottom">
                    <span class="text-secondary small">DP yang dibayar sekarang</span>
                    <strong style="color: #0f766e;">Rp {{ number_format($booking->nominal_dp, 0, ',', '.') }}</strong>
                </div>
                <div class="d-flex justify-content-between py-2">
                    <span class="text-secondary small">Sisa dibayar langsung ke pemilik</span>
                    <strong class="text-dark">Rp {{ number_format($sisaPembayaran, 0, ',', '.') }}</strong>
                </div>

                @if($payment)
                    <hr class="my-3">
                    <div class="row g-3 small">
                        <div class="col-md-6">
                            <span class="text-muted d-block">Order ID Midtrans</span>
                            <strong class="text-dark">{{ $payment->order_id }}</strong>
                        </div>
                        <div class="col-md-6">
                            <span class="text-muted d-block">Status pembayaran</span>
                            <span class="badge {{ $kelasPayment }} badge-status">{{ $labelPayment }}</span>
                        </div>
                        <div class="col-md-6">
                            <span class="text-muted d-block">Metode pembayaran</span>
                            <strong class="text-dark">{{ $payment->method ?: 'Belum dipilih' }}</strong>
                        </div>
                        <div class="col-md-6">
                            <span class="text-muted d-block">Waktu pembayaran</span>
                            <strong class="text-dark">{{ $payment->paid_at?->format('d M Y H:i') ?? '-' }}</strong>
                        </div>
                    </div>
                @endif
            </div>
        </div>

        <div class="col-lg-5">
            <!-- Panel Pembayaran Midtrans -->
            <div class="card border-0 shadow-sm rounded-4 p-4 bg-white mb-4">
                <h5 class="fw-bold text-dark mb-2">Pembayaran DP via Midtrans</h5>
                <p class="text-secondary small mb-3">
                    Metode pembayaran (QRIS, VA, e-wallet, dll.) dipilih di halaman Midtrans Snap.
                    Status pembayaran hanya berubah setelah sistem menerima dan memverifikasi <strong>webhook</strong> Midtrans.
                </p>

                @if($bisaBayar)
                    @if($snapToken)
                        <button type="button" id="pay-button" class="btn btn-kd w-100 py-2 fw-bold mb-2">
                            <i class="fa-solid fa-qrcode me-1"></i> Bayar DP Sekarang (Rp {{ number_format($booking->nominal_dp, 0, ',', '.') }})
                        </button>
                    @else
                        <div class="alert alert-warning small rounded-3 mb-2">
                            Token pembayaran belum tersedia. Muat ulang halaman ini atau hubungi admin.
                        </div>
                    @endif

                    @if($snapRedirectUrl)
                        <a href="{{ $snapRedirectUrl }}" target="_blank" rel="noopener"
                           class="btn btn-outline-teal w-100 py-2 mb-2">
                            <i class="fa-solid fa-arrow-up-right-from-square me-1"></i> Buka Halaman Pembayaran Midtrans
                        </a>
                    @endif

                    <div class="alert alert-warning small rounded-3 mb-0">
                        <i class="fa-solid fa-triangle-exclamation me-1"></i>
                        Jangan menutup halaman sebelum status berubah. Halaman "selesai" Midtrans di browser
                        <strong>bukan bukti pembayaran</strong> — bukti yang sah adalah webhook yang terverifikasi.
                    </div>
                @else
                    <div class="alert alert-light border small rounded-3 mb-0">
                        <i class="fa-solid fa-circle-info me-1"></i>
                        @if($booking->status === \App\Models\Booking::STATUS_PENDING_PAYMENT)
                            Pembayaran untuk booking ini tidak lagi bisa dilakukan.
                        @elseif($booking->status === \App\Models\Booking::STATUS_MENUNGGU_KONFIRMASI)
                            Pembayaran DP sudah diterima. Tidak ada aksi pembayaran lagi.
                        @elseif($booking->status === \App\Models\Booking::STATUS_CONFIRMED)
                            Booking sudah dikonfirmasi pemilik.
                        @else
                            Tidak ada pembayaran yang perlu dilakukan untuk status booking ini.
                        @endif
                    </div>
                @endif
            </div>

            <div class="card border-0 shadow-sm rounded-4 p-4 bg-white">
                <h6 class="fw-bold text-dark mb-3">Langkah Selanjutnya</h6>
                <ol class="small text-secondary ps-3 mb-0" style="line-height: 1.9;">
                    <li>Booking dibuat → kamar berstatus <strong>Dipesan</strong>.</li>
                    <li>Bayar DP {{ (int) config('booking.dp_percent', 20) }}% melalui Midtrans sebelum batas waktu.</li>
                    <li>Webhook Midtrans terverifikasi → status menjadi <strong>menunggu konfirmasi pemilik</strong>.</li>
                    <li>Pemilik mengonfirmasi → kamar menjadi <strong>Penuh</strong>; sisa sewa dibayar langsung ke pemilik.</li>
                    <li>Setelah masa sewa selesai, pemilik menandai booking <strong>selesai</strong> → kamar kembali <strong>Tersedia</strong>.</li>
                </ol>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
@if($bisaBayar && $snapToken)
    <script src="{{ config('midtrans.snap_js_url') }}" data-client-key="{{ config('midtrans.client_key') }}"></script>
    <script>
        document.getElementById('pay-button')?.addEventListener('click', function () {
            if (typeof snap === 'undefined') {
                alert('Skrip Midtrans Snap belum termuat. Periksa koneksi internet lalu muat ulang halaman.');
                return;
            }

            snap.pay(@json($snapToken), {
                onSuccess: function () {
                    // Jangan percaya callback browser sebagai bukti bayar; muat ulang dan tunggu webhook.
                    window.location.reload();
                },
                onPending: function () {
                    window.location.reload();
                },
                onError: function () {
                    alert('Pembayaran gagal diproses oleh Midtrans. Silakan coba lagi.');
                    window.location.reload();
                },
                onClose: function () {
                    // Pengguna menutup popup sebelum selesai; status tetap pending sampai ada pembayaran.
                }
            });
        });
    </script>
@endif

@if($booking->status === \App\Models\Booking::STATUS_PENDING_PAYMENT && $booking->expires_at)
    <script>
        (function () {
            const deadline = new Date(@json($booking->expires_at->toIso8601String())).getTime();
            const el = document.getElementById('countdown');
            if (!el) return;

            let sudahReload = false;
            function tick() {
                const sisa = deadline - Date.now();
                if (sisa <= 0) {
                    el.textContent = 'waktu habis';
                    if (!sudahReload) {
                        sudahReload = true;
                        setTimeout(() => window.location.reload(), 1500);
                    }
                    return;
                }
                const menit = Math.floor(sisa / 60000);
                const detik = Math.floor((sisa % 60000) / 1000);
                el.textContent = menit + ' menit ' + String(detik).padStart(2, '0') + ' detik';
            }
            tick();
            setInterval(tick, 1000);
        })();
    </script>
@endif
@endsection
