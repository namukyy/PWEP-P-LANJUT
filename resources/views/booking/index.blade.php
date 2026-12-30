@extends('layouts.app')

@section('title', 'Booking Saya - Kosdedor')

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
@endphp

<div class="container py-4 py-lg-5">
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-4">
        <div>
            <h2 class="fw-bold text-dark mb-1">Booking saya</h2>
            <p class="text-secondary mb-0">Pantau status booking kamar dan pembayaran DP Anda di sini.</p>
        </div>
        <a href="{{ route('kost.index') }}" class="btn btn-kd px-3 py-2">
            <i class="fa-solid fa-magnifying-glass me-1"></i> Cari kost lain
        </a>
    </div>

    <div class="card border-0 shadow-sm rounded-4 overflow-hidden bg-white">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light small text-muted">
                    <tr>
                        <th class="ps-4">Kode booking</th>
                        <th>Kost &amp; kamar</th>
                        <th>Tanggal masuk</th>
                        <th>Durasi</th>
                        <th>Total sewa / DP</th>
                        <th>Status</th>
                        <th class="text-end pe-4">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($bookings as $booking)
                        @php
                            [$labelStatus, $kelasStatus] = $statusBooking[$booking->status] ?? [$booking->status, 'bg-secondary'];
                        @endphp
                        <tr>
                            <td class="ps-4 fw-bold text-dark">
                                {{ $booking->kode_booking }}
                                <div class="small text-muted fw-normal">{{ $booking->created_at?->format('d M Y H:i') }}</div>
                            </td>
                            <td>
                                <span class="fw-semibold text-dark">{{ $booking->kost?->nama_kost ?? '-' }}</span>
                                <div class="small text-muted">Kamar {{ $booking->kamar?->kode_kamar ?? '-' }}</div>
                            </td>
                            <td class="small">{{ $booking->tanggal_masuk?->format('d M Y') }}</td>
                            <td class="small">{{ $booking->durasi_bulan }} bulan</td>
                            <td class="small">
                                <div class="fw-semibold">Rp {{ number_format($booking->harga_sewa, 0, ',', '.') }}</div>
                                <div class="text-muted">DP: Rp {{ number_format($booking->nominal_dp, 0, ',', '.') }}</div>
                            </td>
                            <td>
                                <span class="badge {{ $kelasStatus }} badge-status">{{ $labelStatus }}</span>
                            </td>
                            <td class="text-end pe-4">
                                <a href="{{ route('booking.show', $booking) }}" class="btn btn-sm btn-outline-teal px-3">
                                    {{ $booking->status === 'pending_payment' ? 'Bayar / Detail' : 'Lihat Detail' }}
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-5 text-muted">
                                <i class="fa-regular fa-calendar-xmark fs-3 d-block mb-2"></i>
                                Belum ada booking. Buka detail kost dan pilih kamar yang berstatus Tersedia untuk booking.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
