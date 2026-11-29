@extends('layouts.app')

@section('title', 'Masuk ke Kosdedor - RT 07 Trini')

@section('content')
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-5 col-md-7">
            <div class="card border-0 shadow-sm rounded-4 p-4 p-md-5 bg-white">
                <!-- Tabs: Masuk & Daftar (Figma: div#auth-tabs) -->
                <ul class="nav nav-pills nav-fill bg-light p-1 rounded-3 mb-4" id="authTab" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active fw-bold py-2 rounded-3 text-dark" id="tab-masuk" data-bs-toggle="pill" data-bs-target="#content-masuk" type="button" role="tab">
                            Masuk
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link fw-bold py-2 rounded-3 text-muted" id="tab-daftar" data-bs-toggle="pill" data-bs-target="#content-daftar" type="button" role="tab">
                            Daftar
                        </button>
                    </li>
                </ul>

                <div class="tab-content" id="authTabContent">
                    <!-- Tab Pane: Masuk -->
                    <div class="tab-pane fade show active" id="content-masuk" role="tabpanel">
                        <form action="{{ route('login.post') }}" method="POST">
                            @csrf
                            <!-- Email -->
                            <div class="mb-3">
                                <label class="form-label small fw-bold text-dark">Email</label>
                                <input type="email" name="email" class="form-control py-2 rounded-3 bg-light" placeholder="nama@email.com" value="user@trini.ac.id" required>
                            </div>

                            <!-- Kata Sandi -->
                            <div class="mb-3">
                                <label class="form-label small fw-bold text-dark">Kata sandi</label>
                                <input type="password" name="password" class="form-control py-2 rounded-3 bg-light" placeholder="Minimal 8 karakter" value="password123" required>
                            </div>

                            <!-- Masuk Sebagai Role Dropdown (Figma: select#l-role) -->
                            <div class="mb-4">
                                <label class="form-label small fw-bold text-dark">Masuk sebagai</label>
                                <select name="role" class="form-select py-2 rounded-3 bg-light">
                                    <option value="pengguna">Pengguna (Pencari Kost)</option>
                                    <option value="pemilik">Pemilik kost</option>
                                    <option value="admin">Admin RT 07</option>
                                </select>
                            </div>

                            <!-- Tombol Masuk -->
                            <button type="submit" class="btn btn-amber w-100 py-3 fw-bold rounded-3 mb-3 shadow-sm">
                                Masuk
                            </button>

                            <p class="text-muted small text-center mb-0" style="font-size: 12.5px;">
                                Pemilik kost belum punya akun? Akun dibuat admin setelah pengajuan disetujui.
                            </p>
                        </form>
                    </div>

                    <!-- Tab Pane: Daftar -->
                    <div class="tab-pane fade" id="content-daftar" role="tabpanel">
                        <form action="{{ route('login.post') }}" method="POST">
                            @csrf
                            <input type="hidden" name="role" value="pengguna">
                            <div class="mb-3">
                                <label class="form-label small fw-bold text-dark">Nama lengkap</label>
                                <input type="text" name="name" class="form-control py-2 rounded-3 bg-light" placeholder="Nama Anda" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label small fw-bold text-dark">Email</label>
                                <input type="email" name="email" class="form-control py-2 rounded-3 bg-light" placeholder="nama@email.com" required>
                            </div>
                            <div class="mb-4">
                                <label class="form-label small fw-bold text-dark">Kata sandi baru</label>
                                <input type="password" name="password" class="form-control py-2 rounded-3 bg-light" placeholder="Minimal 8 karakter" required>
                            </div>
                            <button type="submit" class="btn btn-amber w-100 py-3 fw-bold rounded-3 mb-2 shadow-sm">
                                Buat Akun Pengguna
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
