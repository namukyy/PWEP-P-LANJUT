@extends('layouts.app')

@section('title', 'Dashboard Admin RT 07 - Kosdedor')

@section('content')
@php
    $labelPayment = [
        \App\Models\Payment::STATUS_PENDING => ['Menunggu', 'bg-warning text-dark'],
        \App\Models\Payment::STATUS_PAID => ['Paid', 'bg-success'],
        \App\Models\Payment::STATUS_FAILED => ['Gagal', 'bg-danger'],
        \App\Models\Payment::STATUS_EXPIRED => ['Kedaluwarsa', 'bg-secondary'],
        \App\Models\Payment::STATUS_REFUNDED => ['Refunded', 'bg-info text-dark'],
    ];
    $labelBookingAdmin = [
        \App\Models\Booking::STATUS_PENDING_PAYMENT => ['Menunggu pembayaran', 'bg-warning text-dark'],
        \App\Models\Booking::STATUS_MENUNGGU_KONFIRMASI => ['Menunggu konfirmasi', 'bg-primary'],
        \App\Models\Booking::STATUS_CONFIRMED => ['Confirmed', 'bg-success'],
        \App\Models\Booking::STATUS_COMPLETED => ['Selesai', 'bg-secondary'],
        \App\Models\Booking::STATUS_EXPIRED => ['Expired', 'bg-secondary'],
        \App\Models\Booking::STATUS_CANCELLED => ['Dibatalkan', 'bg-danger'],
        \App\Models\Booking::STATUS_REJECTED => ['Ditolak pemilik', 'bg-danger'],
        \App\Models\Booking::STATUS_REFUNDED => ['Refunded', 'bg-info text-dark'],
    ];
@endphp

<div class="container py-5">
    <!-- Header Admin -->
    <div class="mb-4">
        <h2 class="fw-bold text-dark mb-1">Dashboard admin</h2>
        <p class="text-secondary">Kelola verifikasi kost RT 07 Trini, kemitraan warga, dan laporan kendala pengguna.</p>
    </div>

    <!-- 4 Stats Cards (Figma: div.stats) -->
    <div class="row g-3 mb-5">
        <!-- Kost Terdaftar -->
        <div class="col-lg-3 col-6">
            <div class="card border-0 shadow-sm rounded-4 p-4 bg-white">
                <span class="text-secondary small d-block mb-1">Kost terdaftar</span>
                <h2 class="fw-bold text-dark mb-0">{{ $kostTerdaftar }}</h2>
            </div>
        </div>
        <!-- Menunggu Verifikasi -->
        <div class="col-lg-3 col-6">
            <div class="card border-0 shadow-sm rounded-4 p-4 bg-white">
                <span class="text-secondary small d-block mb-1">Menunggu verifikasi</span>
                <h2 class="fw-bold mb-0 text-warning">{{ $menungguVerifikasi }}</h2>
            </div>
        </div>
        <!-- Pengguna -->
        <div class="col-lg-3 col-6">
            <div class="card border-0 shadow-sm rounded-4 p-4 bg-white">
                <span class="text-secondary small d-block mb-1">Pengguna</span>
                <h2 class="fw-bold text-dark mb-0">{{ $totalPengguna }}</h2>
            </div>
        </div>
        <!-- Kendala Masuk -->
        <div class="col-lg-3 col-6">
            <div class="card border-0 shadow-sm rounded-4 p-4 bg-white">
                <span class="text-secondary small d-block mb-1">Kendala masuk</span>
                <h2 class="fw-bold text-danger mb-0">{{ $kendalaMasuk }}</h2>
            </div>
        </div>
    </div>

    <!-- Section: Pengajuan Pemilik Kost (Figma: div.sec-h & table#tb-ap) -->
    <div class="card border-0 shadow-sm rounded-4 overflow-hidden bg-white mb-5">
        <div class="p-4 border-bottom">
            <h4 class="fw-bold text-dark mb-0">Pengajuan pemilik kost</h4>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light small text-muted">
                    <tr>
                        <th class="ps-4">Pemilik</th>
                        <th>Kost</th>
                        <th>Alamat</th>
                        <th>Status</th>
                        <th class="text-end pe-4">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($pengajuan as $p)
                        <tr>
                            <td class="ps-4 fw-bold text-dark">
                                {{ $p->nama_pemilik }}
                                <div class="small text-muted fw-normal"><i class="fa-brands fa-whatsapp text-success"></i> {{ $p->whatsapp }}</div>
                                <div class="small text-muted fw-normal"><i class="fa-regular fa-envelope"></i> {{ $p->email ?: 'Email belum diisi' }}</div>
                            </td>
                            <td class="fw-semibold">{{ $p->nama_kost }} ({{ $p->jumlah_kamar }} kamar)</td>
                            <td class="small text-muted">{{ $p->alamat }}</td>
                            <td>
                                @if($p->status === 'Menunggu')
                                    <span class="badge bg-warning text-dark px-3 py-2 rounded-pill">Menunggu</span>
                                @elseif($p->status === 'Disetujui')
                                    <span class="badge bg-success px-3 py-2 rounded-pill">Disetujui</span>
                                @else
                                    <span class="badge bg-danger px-3 py-2 rounded-pill">Ditolak</span>
                                @endif
                            </td>
                            <td class="text-end pe-4">
                                @if($p->status === 'Menunggu')
                                    <div class="btn-group btn-group-sm">
                                        <form action="{{ route('admin.pengajuan.setujui', $p->id) }}" method="POST" class="d-inline">
                                            @csrf
                                            <button type="submit" class="btn btn-teal fw-semibold rounded-pill px-3 me-1" style="background: #0f766e; color: white;">
                                                Setujui
                                            </button>
                                        </form>
                                        <form action="{{ route('admin.pengajuan.tolak', $p->id) }}" method="POST" class="d-inline">
                                            @csrf
                                            <button type="submit" class="btn btn-outline-danger rounded-pill px-3">
                                                Tolak
                                            </button>
                                        </form>
                                    </div>
                                @else
                                    <span class="text-muted small">Selesai</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center py-4 text-muted">Tidak ada pengajuan pemilik kost.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Section: Transaksi & Refund -->
    <div class="card border-0 shadow-sm rounded-4 overflow-hidden bg-white mb-5">
        <div class="p-4 border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2">
            <h4 class="fw-bold text-dark mb-0">
                Transaksi &amp; refund
                @if(($refundMenunggu ?? 0) > 0)
                    <span class="badge bg-danger rounded-pill ms-2">{{ $refundMenunggu }} perlu refund</span>
                @endif
            </h4>
            <small class="text-muted">Refund diproses untuk booking yang ditolak pemilik atau pembayaran yang masuk setelah booking kedaluwarsa/dibatalkan.</small>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light small text-muted">
                    <tr>
                        <th class="ps-4">Order ID</th>
                        <th>Booking / Kost</th>
                        <th>Penyewa</th>
                        <th>Nominal</th>
                        <th>Metode</th>
                        <th>Status</th>
                        <th class="text-end pe-4">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($payments ?? [] as $payment)
                        @php
                            $bookingPayment = $payment->booking;
                            [$labelPay, $kelasPay] = $labelPayment[$payment->status] ?? [$payment->status, 'bg-secondary'];
                            [$labelBook, $kelasBook] = $labelBookingAdmin[$bookingPayment?->status ?? ''] ?? ['-', 'bg-secondary'];
                            $bisaRefund = $payment->status === \App\Models\Payment::STATUS_PAID
                                && in_array($bookingPayment?->status, [
                                    \App\Models\Booking::STATUS_REJECTED,
                                    \App\Models\Booking::STATUS_EXPIRED,
                                    \App\Models\Booking::STATUS_CANCELLED,
                                ], true);
                        @endphp
                        <tr>
                            <td class="ps-4">
                                <div class="fw-bold text-dark small">{{ $payment->order_id }}</div>
                                <div class="text-muted small">{{ $payment->created_at?->format('d M Y H:i') }}</div>
                            </td>
                            <td class="small">
                                <div class="fw-semibold">{{ $bookingPayment?->kode_booking ?? '-' }}</div>
                                <div class="text-muted">
                                    {{ $bookingPayment?->kost?->nama_kost ?? '-' }} &middot; Kamar {{ $bookingPayment?->kamar?->kode_kamar ?? '-' }}
                                </div>
                            </td>
                            <td class="small">
                                {{ $bookingPayment?->nama_penyewa ?? '-' }}
                                <div class="text-muted">{{ $bookingPayment?->email }}</div>
                            </td>
                            <td class="small fw-semibold">Rp {{ number_format($payment->amount, 0, ',', '.') }}</td>
                            <td class="small">{{ $payment->method ?: '-' }}</td>
                            <td>
                                <span class="badge {{ $kelasPay }} badge-status">{{ $labelPay }}</span>
                                <div class="mt-1">
                                    <span class="badge {{ $kelasBook }} badge-status">{{ $labelBook }}</span>
                                </div>
                            </td>
                            <td class="text-end pe-4">
                                @if($bisaRefund)
                                    <form action="{{ route('admin.payment.refund', $payment->id) }}" method="POST" class="d-inline"
                                          onsubmit="return confirm('Proses refund Rp {{ number_format($payment->amount, 0, ',', '.') }} untuk {{ $payment->order_id }} melalui Midtrans?');">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-danger rounded-pill px-3">
                                            Proses Refund
                                        </button>
                                    </form>
                                @else
                                    <span class="text-muted small">-</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-4 text-muted">Belum ada transaksi pembayaran.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Section: Kendala dari Pengguna (Figma: div.sec-h & div.box) -->
    <div class="mb-5">
        <h4 class="fw-bold text-dark mb-3">Kendala dari pengguna</h4>
        @forelse($kendala as $k)
            <div class="card border-0 shadow-sm rounded-4 p-4 mb-3 bg-white" style="border-left: 4px solid #f59e0b !important;">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <strong class="text-dark">{{ $k->nama_pelapor }} melaporkan:</strong>
                        <p class="text-secondary mb-0 mt-1">{{ $k->laporan }}</p>
                    </div>
                    <span class="badge bg-light text-muted border">Laporan Masuk</span>
                </div>
            </div>
        @empty
            <div class="card border-0 shadow-sm rounded-4 p-4 text-center text-muted">
                Tidak ada laporan kendala dari pengguna.
            </div>
        @endforelse
    </div>
</div>
@endsection
