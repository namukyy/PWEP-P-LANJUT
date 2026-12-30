@extends('layouts.app')

@section('title', 'Booking Kamar '.$kamar->kode_kamar.' - '.$kamar->kost->nama_kost)

@section('content')
@php
    $dpPersen = (int) config('booking.dp_percent', 20);
    $maxDurasi = (int) config('booking.max_duration_months', 12);
    $expiryMenit = (int) config('booking.payment_expiry_minutes', 30);
@endphp

<div class="container py-4 py-lg-5">
    <nav aria-label="breadcrumb" class="mb-4">
        <ol class="breadcrumb small">
            <li class="breadcrumb-item"><a href="{{ route('home') }}" class="text-decoration-none">Beranda</a></li>
            <li class="breadcrumb-item"><a href="{{ route('kost.index') }}" class="text-decoration-none">Cari Kost</a></li>
            <li class="breadcrumb-item"><a href="{{ route('kost.show', $kamar->kost_id) }}" class="text-decoration-none">{{ $kamar->kost->nama_kost }}</a></li>
            <li class="breadcrumb-item active" aria-current="page">Booking Kamar {{ $kamar->kode_kamar }}</li>
        </ol>
    </nav>

    <div class="row g-4">
        <!-- Ringkasan Kamar & Biaya -->
        <div class="col-lg-5">
            <div class="card border-0 shadow-sm rounded-4 overflow-hidden bg-white mb-4">
                <div class="d-flex align-items-center justify-content-center p-4" style="background-color: {{ $kamar->kost->bg_color ?? '#ccfbf1' }};">
                    <span style="font-size: 56px;">{{ $kamar->kost->icon_emoji ?? '🏠' }}</span>
                </div>
                <div class="card-body p-4">
                    <span class="badge-verified-rt mb-2 d-inline-block">Terverifikasi RT 07 Trini</span>
                    <h5 class="fw-bold text-dark mb-1">{{ $kamar->kost->nama_kost }}</h5>
                    <p class="text-muted small mb-3">
                        <i class="fa-solid fa-location-dot text-danger me-1"></i> {{ $kamar->kost->alamat }}
                    </p>
                    <div class="d-flex justify-content-between align-items-center p-3 bg-light rounded-3 mb-2">
                        <span class="text-secondary small">Kamar dipilih</span>
                        <strong class="text-dark">Kamar {{ $kamar->kode_kamar }}</strong>
                    </div>
                    <div class="d-flex justify-content-between align-items-center p-3 bg-light rounded-3">
                        <span class="text-secondary small">Harga per bulan</span>
                        <strong style="color: #0f766e;">Rp {{ number_format($kamar->harga, 0, ',', '.') }}</strong>
                    </div>
                </div>
            </div>

            <div class="card border-0 shadow-sm rounded-4 p-4 bg-white">
                <h6 class="fw-bold text-dark mb-3"><i class="fa-solid fa-calculator me-1" style="color: var(--kd-brown);"></i> Rincian Biaya</h6>
                <div class="d-flex justify-content-between mb-2">
                    <span class="text-secondary small">Total sewa (<span id="summary-durasi">1</span> bulan)</span>
                    <strong id="summary-harga" class="text-dark">Rp {{ number_format($kamar->harga, 0, ',', '.') }}</strong>
                </div>
                <div class="d-flex justify-content-between mb-2">
                    <span class="text-secondary small">DP yang dibayar sekarang ({{ $dpPersen }}%)</span>
                    <strong id="summary-dp" style="color: #0f766e;">Rp {{ number_format(round($kamar->harga * $dpPersen / 100), 0, ',', '.') }}</strong>
                </div>
                <div class="d-flex justify-content-between pt-2 border-top">
                    <span class="text-secondary small">Sisa dibayar ke pemilik</span>
                    <strong id="summary-sisa" class="text-dark">Rp {{ number_format($kamar->harga - round($kamar->harga * $dpPersen / 100), 0, ',', '.') }}</strong>
                </div>
                <p class="text-muted small mt-3 mb-0">
                    Nominal final dihitung ulang oleh sistem di server. Batas waktu pembayaran DP adalah
                    <strong>{{ $expiryMenit }} menit</strong> setelah booking dibuat. Kamar akan dikunci sementara
                    dengan status <em>Dipesan</em> sampai pembayaran diverifikasi.
                </p>
            </div>
        </div>

        <!-- Form Booking -->
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm rounded-4 p-4 p-md-5 bg-white">
                <h4 class="fw-bold text-dark mb-1">Form Booking Kamar</h4>
                <p class="text-secondary small mb-4">
                    Isi data penyewa. Setelah booking dibuat, Anda akan diarahkan ke halaman pembayaran DP melalui Midtrans.
                </p>

                <form action="{{ route('booking.store') }}" method="POST" id="formBooking">
                    @csrf
                    <input type="hidden" name="kamar_id" value="{{ $kamar->id }}">

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="nama_penyewa" class="form-label small fw-semibold">Nama penyewa <span class="text-danger">*</span></label>
                            <input type="text" id="nama_penyewa" name="nama_penyewa"
                                   value="{{ old('nama_penyewa', auth()->user()->name) }}"
                                   class="form-control @error('nama_penyewa') is-invalid @enderror"
                                   placeholder="Nama lengkap calon penghuni" required>
                        </div>
                        <div class="col-md-6">
                            <label for="whatsapp" class="form-label small fw-semibold">Nomor WhatsApp <span class="text-danger">*</span></label>
                            <input type="text" id="whatsapp" name="whatsapp" value="{{ old('whatsapp') }}"
                                   class="form-control @error('whatsapp') is-invalid @enderror"
                                   placeholder="Contoh: 081234567890" required>
                        </div>
                        <div class="col-12">
                            <label for="email" class="form-label small fw-semibold">Email <span class="text-danger">*</span></label>
                            <input type="email" id="email" name="email" value="{{ old('email', auth()->user()->email) }}"
                                   class="form-control @error('email') is-invalid @enderror"
                                   placeholder="nama@email.com" required>
                        </div>
                        <div class="col-md-6">
                            <label for="tanggal_masuk" class="form-label small fw-semibold">Tanggal masuk <span class="text-danger">*</span></label>
                            <input type="date" id="tanggal_masuk" name="tanggal_masuk"
                                   value="{{ old('tanggal_masuk', now()->addDay()->format('Y-m-d')) }}"
                                   min="{{ now()->format('Y-m-d') }}"
                                   class="form-control @error('tanggal_masuk') is-invalid @enderror" required>
                        </div>
                        <div class="col-md-6">
                            <label for="durasi_bulan" class="form-label small fw-semibold">Durasi sewa (bulan) <span class="text-danger">*</span></label>
                            <input type="number" id="durasi_bulan" name="durasi_bulan"
                                   value="{{ old('durasi_bulan', 1) }}" min="1" max="{{ $maxDurasi }}"
                                   class="form-control @error('durasi_bulan') is-invalid @enderror" required>
                        </div>
                        <div class="col-12">
                            <label for="catatan" class="form-label small fw-semibold">Catatan <span class="text-muted fw-normal">(opsional)</span></label>
                            <textarea id="catatan" name="catatan" rows="3"
                                      class="form-control @error('catatan') is-invalid @enderror"
                                      placeholder="Contoh: minta kamar dekat jendela">{{ old('catatan') }}</textarea>
                        </div>
                    </div>

                    <div class="alert alert-light border rounded-3 small mt-4 mb-4">
                        <i class="fa-solid fa-circle-info me-1" style="color: var(--kd-brown);"></i>
                        Dengan menekan tombol di bawah, kamar <strong>{{ $kamar->kode_kamar }}</strong> langsung dikunci
                        (status <strong>Dipesan</strong>) dan Anda diarahkan untuk membayar DP sebesar
                        <strong>{{ $dpPersen }}%</strong> melalui Midtrans.
                    </div>

                    <div class="d-flex flex-wrap gap-2">
                        <button type="submit" class="btn btn-kd px-4 py-2 fw-bold" id="tombolBooking">
                            <i class="fa-solid fa-credit-card me-1"></i> Lanjut Bayar DP
                        </button>
                        <a href="{{ route('kost.show', $kamar->kost_id) }}" class="btn btn-outline-secondary px-4 py-2">
                            Batal
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
(function () {
    const hargaPerBulan = @json((int) $kamar->harga);
    const dpPersen = @json($dpPersen);
    const durasiInput = document.getElementById('durasi_bulan');
    const durasiLabel = document.getElementById('summary-durasi');
    const formatRupiah = (angka) => 'Rp ' + new Intl.NumberFormat('id-ID').format(angka);

    function perbaruiRingkasan() {
        const durasi = Math.max(1, parseInt(durasiInput?.value || '1', 10) || 1);
        const total = hargaPerBulan * durasi;
        const dp = Math.round(total * dpPersen / 100);

        if (durasiLabel) durasiLabel.textContent = durasi;
        document.getElementById('summary-harga').textContent = formatRupiah(total);
        document.getElementById('summary-dp').textContent = formatRupiah(dp);
        document.getElementById('summary-sisa').textContent = formatRupiah(total - dp);
    }

    durasiInput?.addEventListener('input', perbaruiRingkasan);
    perbaruiRingkasan();

    document.getElementById('formBooking')?.addEventListener('submit', function () {
        const tombol = document.getElementById('tombolBooking');
        if (tombol) {
            tombol.disabled = true;
            tombol.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-1"></i> Memproses booking...';
        }
    });
})();
</script>
@endsection
