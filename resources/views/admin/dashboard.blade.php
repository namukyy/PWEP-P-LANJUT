@extends('layouts.app')

@section('title', 'Dashboard Admin RT 07 - Kosdedor')

@section('content')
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
