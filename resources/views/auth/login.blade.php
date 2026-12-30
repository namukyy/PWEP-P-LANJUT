@extends('layouts.app')

@section('title', 'Masuk ke Kosdedor - RT 07 Trini')

@section('content')
@php
    $isRegisterTab = old('form_type') === 'register' || session('auth_tab') === 'daftar';
@endphp
<div class="container py-5 d-flex justify-content-center align-items-center">
    <div class="kd-auth-card">
        <!-- Segmented Tabs: Masuk & Daftar -->
        <div class="kd-tabs mb-3" id="authTab" role="tablist">
            <button class="kd-tab {{ !$isRegisterTab ? 'active' : '' }}" id="tab-masuk" data-bs-toggle="tab" data-bs-target="#content-masuk" type="button" role="tab" aria-controls="content-masuk" aria-selected="{{ !$isRegisterTab ? 'true' : 'false' }}">
                Masuk
            </button>
            <button class="kd-tab {{ $isRegisterTab ? 'active' : '' }}" id="tab-daftar" data-bs-toggle="tab" data-bs-target="#content-daftar" type="button" role="tab" aria-controls="content-daftar" aria-selected="{{ $isRegisterTab ? 'true' : 'false' }}">
                Daftar
            </button>
        </div>

        @if($errors->any())
            <div class="alert alert-danger py-2 px-3 small rounded-3 mb-3">
                <ul class="mb-0 ps-3">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="tab-content" id="authTabContent">
            <!-- Tab Pane: Masuk -->
            <div class="tab-pane fade {{ !$isRegisterTab ? 'show active' : '' }}" id="content-masuk" role="tabpanel" aria-labelledby="tab-masuk">
                <form action="{{ route('login.post') }}" method="POST">
                    @csrf
                    <input type="hidden" name="form_type" value="login">

                    <div class="mb-3">
                        <label for="login-email" class="form-label">Email</label>
                        <input id="login-email" type="email" name="email" class="form-control" placeholder="nama@email.com" value="{{ old('form_type') === 'login' ? old('email') : '' }}" required>
                    </div>

                    <div class="mb-3">
                        <label for="login-password" class="form-label">Kata sandi</label>
                        <input id="login-password" type="password" name="password" class="form-control" placeholder="Minimal 8 karakter" minlength="8" required>
                    </div>

                    <div class="mb-3">
                        <label for="login-role" class="form-label">Masuk sebagai</label>
                        <select id="login-role" name="role" class="form-select">
                            <option value="pengguna" {{ old('role', 'pengguna') === 'pengguna' ? 'selected' : '' }}>Pengguna</option>
                            <option value="pemilik" {{ old('role') === 'pemilik' ? 'selected' : '' }}>Pemilik kost</option>
                            <option value="admin" {{ old('role') === 'admin' ? 'selected' : '' }}>Admin</option>
                        </select>
                    </div>

                    <button type="submit" class="btn btn-kd w-100">
                        Masuk
                    </button>

                    <p class="text-muted mt-3 mb-0" style="font-size: 12px; line-height: 1.5;">
                        Pemilik kost belum punya akun? Akun dibuat admin setelah pengajuan disetujui.
                    </p>
                </form>
            </div>

            <!-- Tab Pane: Daftar -->
            <div class="tab-pane fade {{ $isRegisterTab ? 'show active' : '' }}" id="content-daftar" role="tabpanel" aria-labelledby="tab-daftar">
                <form action="{{ route('register.post') }}" method="POST">
                    @csrf
                    <input type="hidden" name="form_type" value="register">

                    <div class="mb-3">
                        <label for="register-name" class="form-label">Nama lengkap</label>
                        <input id="register-name" type="text" name="name" class="form-control" placeholder="Nama lengkap" value="{{ old('form_type') === 'register' ? old('name') : '' }}" required>
                    </div>

                    <div class="mb-3">
                        <label for="register-email" class="form-label">Email</label>
                        <input id="register-email" type="email" name="email" class="form-control" placeholder="nama@email.com" value="{{ old('form_type') === 'register' ? old('email') : '' }}" required>
                    </div>

                    <div class="mb-3">
                        <label for="register-password" class="form-label">Kata sandi</label>
                        <input id="register-password" type="password" name="password" class="form-control" placeholder="Minimal 8 karakter" minlength="8" required>
                    </div>

                    <button type="submit" class="btn btn-kd w-100">
                        Daftar
                    </button>

                    <p class="text-muted mt-3 mb-0" style="font-size: 12px; line-height: 1.5;">
                        Pendaftaran ini khusus untuk pencari kost (Pengguna). Pemilik kost mendaftar lewat menu Jadi mitra.
                    </p>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
