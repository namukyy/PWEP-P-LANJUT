@extends('layouts.app')

@section('title', 'Ajukan Jadi Mitra Pemilik Kost - Kosdedor RT 07')

@section('content')
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-6 col-md-8">
            <div class="card border-0 shadow-sm rounded-4 p-4 p-md-5 bg-white">
                <div class="mb-4">
                    <span class="badge-verified-rt mb-2 d-inline-block">Kemitraan RT 07 Trini</span>
                    <h3 class="fw-bold text-dark mb-2">Ajukan jadi mitra pemilik kost</h3>
                    <p class="text-secondary small mb-0">
                        Admin akan memeriksa data Anda sesuai SOP, lalu menghubungi lewat WhatsApp.
                    </p>
                </div>

                <form action="{{ route('mitra.store') }}" method="POST">
                    @csrf
                    <!-- Nama Pemilik -->
                    <div class="mb-3">
                        <label class="form-label small fw-bold text-dark">Nama pemilik</label>
                        <input type="text" name="nama_pemilik" class="form-control py-2 rounded-3 bg-light" placeholder="Nama lengkap pemilik kost" value="{{ old('nama_pemilik') }}" required>
                    </div>

                    <!-- Nama Kost -->
                    <div class="mb-3">
                        <label class="form-label small fw-bold text-dark">Nama kost</label>
                        <input type="text" name="nama_kost" class="form-control py-2 rounded-3 bg-light" placeholder="Contoh: Kos Melati, Kos Teratai" value="{{ old('nama_kost') }}" required>
                    </div>

                    <!-- Alamat -->
                    <div class="mb-3">
                        <label class="form-label small fw-bold text-dark">Alamat (RT 07 Trini)</label>
                        <input type="text" name="alamat" class="form-control py-2 rounded-3 bg-light" placeholder="Jl. Trini / Gang / No. Rumah" value="{{ old('alamat') }}" required>
                    </div>

                    <!-- Nomor WhatsApp -->
                    <div class="mb-3">
                        <label class="form-label small fw-bold text-dark">Nomor WhatsApp</label>
                        <input type="text" name="whatsapp" class="form-control py-2 rounded-3 bg-light" placeholder="08xxxxxxxxxx" value="{{ old('whatsapp') }}" required>
                    </div>

                    <!-- Email akun pemilik -->
                    <div class="mb-3">
                        <label class="form-label small fw-bold text-dark">Email</label>
                        <input type="email" name="email" class="form-control py-2 rounded-3 bg-light" placeholder="email@contoh.com" value="{{ old('email') }}" required>
                        <div class="form-text">Dipakai admin untuk membuat akun pemilik setelah pengajuan disetujui.</div>
                    </div>

                    <!-- Tipe & Harga -->
                    <div class="row g-3 mb-3">
                        <div class="col-sm-6">
                            <label class="form-label small fw-bold text-dark">Tipe kost</label>
                            <select name="tipe" class="form-select py-2 rounded-3 bg-light" required>
                                <option value="Putra" {{ old('tipe', 'Putra') === 'Putra' ? 'selected' : '' }}>Putra</option>
                                <option value="Putri" {{ old('tipe') === 'Putri' ? 'selected' : '' }}>Putri</option>
                                <option value="Campur" {{ old('tipe') === 'Campur' ? 'selected' : '' }}>Campur</option>
                            </select>
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label small fw-bold text-dark">Harga sewa / bulan (Rp)</label>
                            <input type="number" name="harga_per_bulan" class="form-control py-2 rounded-3 bg-light" placeholder="Contoh: 850000" min="100000" value="{{ old('harga_per_bulan') }}" required>
                        </div>
                    </div>

                    <!-- Jumlah Kamar -->
                    <div class="mb-4">
                        <label class="form-label small fw-bold text-dark">Jumlah kamar</label>
                        <input type="number" name="jumlah_kamar" class="form-control py-2 rounded-3 bg-light" placeholder="Contoh: 10" min="1" max="100" value="{{ old('jumlah_kamar') }}" required>
                    </div>

                    <button type="submit" class="btn btn-amber w-100 py-3 fw-bold rounded-3 shadow-sm">
                        Kirim pengajuan
                    </button>
                </form>

                <div class="text-center mt-3">
                    <a href="{{ route('home') }}" class="text-decoration-none small text-muted">
                        &larr; Kembali ke Beranda
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
