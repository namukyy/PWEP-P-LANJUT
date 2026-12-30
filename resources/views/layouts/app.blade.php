<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Kosdedor - Pencarian Kost RT 07 Trini Sleman')</title>

    <!-- Google Fonts: Plus Jakarta Sans & Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">

    <!-- Bootstrap 5.3 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- FontAwesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

    <style>
        :root {
            --kd-brown: #7A5535;       /* tombol, tab aktif */
            --kd-brown-dark: #3D2A1E;  /* footer */
            --kd-cream: #FAF6F1;       /* latar halaman */
            --kd-tab-bg: #E8DED3;      /* latar segmented tab */
            --kd-amber: #F0A63A;       /* chip aktif & tombol bantuan */
            --kd-border: #E5DDD3;

            /* Variabel kompatibilitas halaman lain */
            --color-dark: #3D2A1E;
            --color-slate: #1e293b;
            --color-muted: #475569;
            --color-teal: #0f766e;
            --color-teal-light: #ccfbf1;
            --color-amber: #F0A63A;
            --color-green-light: #dcfce7;
            --color-green-text: #166534;
        }

        body {
            background: var(--kd-cream);
            font-family: 'Inter', sans-serif;
            font-size: 14px;
            color: #3D2A1E;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        h1, h2, h3, h4, .brand-font {
            font-family: 'Plus Jakarta Sans', sans-serif;
        }

        /* ===== Navbar ===== */
        .kd-navbar {
            background: #fff;
            border-bottom: 1px solid var(--kd-border);
            padding: 10px 0;
        }

        .kd-navbar .nav-link {
            color: #3D2A1E;
            font-size: 14px;
            font-weight: 500;
            padding: 6px 14px !important;
        }

        .kd-navbar .nav-link:hover {
            color: var(--kd-brown) !important;
        }

        .kd-navbar .nav-link.active {
            color: #3D2A1E !important;
            font-weight: 600;
            border-bottom: 2px solid #3D2A1E;
        }

        .kd-logo {
            font-weight: 700;
            font-size: 15px;
            color: #3D2A1E !important;
            display: flex;
            align-items: center;
            gap: 8px;
            text-decoration: none;
        }

        .kd-logo svg {
            height: 28px;
            width: auto;
        }

        /* ===== Tombol coklat (dipakai navbar & form) ===== */
        .btn-kd {
            background: var(--kd-brown);
            color: #fff;
            border: none;
            border-radius: 6px;
            font-weight: 600;
            font-size: 14px;
            padding: 8px 18px;
            transition: background 0.2s ease;
        }

        .btn-kd:hover,
        .btn-kd:focus {
            background: #654429;
            color: #fff;
        }

        /* ===== Card login ===== */
        .kd-auth-card {
            max-width: 400px;
            width: 100%;
            background: #fff;
            border: 1px solid var(--kd-border);
            border-radius: 12px;
            padding: 20px;
        }

        .kd-auth-card .form-label {
            font-weight: 600;
            font-size: 13px;
            color: #3D2A1E;
            margin-bottom: 6px;
        }

        .kd-auth-card .form-control,
        .kd-auth-card .form-select {
            font-size: 13px;
            border-color: var(--kd-border);
            border-radius: 8px;
            padding: 8px 12px;
        }

        .kd-auth-card .form-control:focus,
        .kd-auth-card .form-select:focus {
            border-color: var(--kd-brown);
            box-shadow: 0 0 0 .2rem rgba(122, 85, 53, .15);
        }

        /* ===== Segmented tab Masuk / Daftar ===== */
        .kd-tabs {
            background: var(--kd-tab-bg);
            border-radius: 8px;
            padding: 4px;
            display: flex;
        }

        .kd-tabs .kd-tab {
            flex: 1;
            text-align: center;
            padding: 6px;
            border-radius: 6px;
            border: none;
            background: transparent;
            color: #3D2A1E;
            font-weight: 600;
            font-size: 13px;
            text-decoration: none;
            transition: all 0.2s ease;
        }

        .kd-tabs .kd-tab.active {
            background: #fff;
            color: var(--kd-brown);
            box-shadow: 0 1px 2px rgba(0, 0, 0, .08);
        }

        /* ===== Footer ===== */
        .kd-footer {
            background: var(--kd-brown-dark);
            color: #d9cfc4;
            font-size: 12px;
            padding: 24px 0;
            margin-top: auto;
        }

        /* ===== Tombol bantuan melayang ===== */
        .kd-help {
            position: fixed;
            right: 24px;
            bottom: 24px;
            background: var(--kd-amber);
            color: #3D2A1E;
            font-weight: 700;
            font-size: 14px;
            border-radius: 999px;
            padding: 10px 20px;
            border: none;
            box-shadow: 0 4px 12px rgba(0, 0, 0, .2);
            text-decoration: none;
            z-index: 1000;
            display: inline-flex;
            align-items: center;
        }

        .kd-help:hover {
            background: #e09525;
            color: #3D2A1E;
        }

        /* Buttons & Badges untuk halaman lain */
        .btn-amber {
            background-color: var(--kd-amber);
            color: #3D2A1E;
            font-weight: 700;
            border: none;
            border-radius: 8px;
            transition: all 0.2s;
        }

        .btn-amber:hover {
            background-color: #d97706;
            color: #3D2A1E;
        }

        .btn-outline-teal {
            border: 1px solid #D6CBBF;
            color: #3D2A1E;
            font-weight: 600;
            font-size: 13px;
            border-radius: 6px;
            background: #ffffff;
            transition: all 0.2s;
        }

        .btn-outline-teal:hover {
            background-color: var(--kd-brown);
            border-color: var(--kd-brown);
            color: #ffffff;
        }

        .badge-verified-rt {
            background-color: #F3EAE0;
            color: #7A5535;
            font-weight: 600;
            font-size: 11.5px;
            padding: 4px 10px;
            border-radius: 6px;
            display: inline-block;
        }

        .badge-tersedia {
            background-color: #DCFCE7;
            color: #166534;
            font-weight: 600;
            font-size: 11.5px;
            padding: 3px 10px;
            border-radius: 999px;
        }

        .badge-penuh {
            background-color: #fee2e2;
            color: #991b1b;
            font-weight: 600;
            font-size: 11.5px;
            padding: 3px 10px;
            border-radius: 999px;
        }

        .badge-dipesan {
            background-color: #fef3c7;
            color: #92400e;
            font-weight: 600;
            font-size: 11.5px;
            padding: 3px 10px;
            border-radius: 999px;
        }

        .badge-status {
            font-weight: 600;
            font-size: 11.5px;
            padding: 4px 10px;
            border-radius: 999px;
            display: inline-block;
        }

        /* Hero */
        .hero-section {
            background: linear-gradient(180deg, #F3E4D3 0%, var(--kd-cream) 100%);
            padding: 52px 0 44px;
            border-bottom: 1px solid var(--kd-border);
        }

        .hero-title {
            font-size: 44px;
            font-weight: 800;
            line-height: 1.15;
            letter-spacing: -0.8px;
            color: #1E1611;
        }

        /* Cards */
        .board-box {
            background: #ffffff;
            border: 1px solid var(--kd-border);
            border-radius: 12px;
            padding: 20px 24px;
        }

        .icon-circle-teal {
            width: 36px;
            height: 36px;
            border-radius: 8px;
            background-color: #F5EFE8;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 15px;
            color: #7A5535;
            flex-shrink: 0;
        }

        .kost-card {
            background: #ffffff;
            border: 1px solid var(--kd-border);
            border-radius: 12px;
            overflow: hidden;
            transition: transform 0.2s, box-shadow 0.2s;
            height: 100%;
            display: flex;
            flex-direction: column;
            position: relative;
        }

        .kost-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 22px -10px rgba(61, 42, 30, 0.16);
        }

        .kost-card-hero {
            height: 135px;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            font-size: 44px;
        }

        .fav-btn {
            position: absolute;
            top: 10px;
            right: 10px;
            width: 30px;
            height: 30px;
            background: #ffffff;
            border-radius: 50%;
            border: 1px solid rgba(61, 42, 30, 0.08);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            color: #3D2A1E;
            font-size: 14px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.06);
            z-index: 2;
            cursor: pointer;
        }

        .fav-btn.is-fav {
            color: #991b1b;
        }

        /* Kenapa Kosdedor & CTA */
        .kd-why-item {
            border-left: 2px solid #D6CBBF;
            padding-left: 14px;
            height: 100%;
        }

        .kd-cta-box {
            background: #ffffff;
            border: 1px solid var(--kd-border);
            border-radius: 12px;
            padding: 24px 28px;
        }
    </style>
</head>
<body>

    <!-- Main Navigation Header -->
    <header class="navbar navbar-expand-lg kd-navbar sticky-top">
        <div class="container">
            <a class="kd-logo" href="{{ route('home') }}">
                <svg viewBox="0 0 36 32" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                    <rect x="4" y="2" width="18" height="28" rx="1" stroke="#3D2A1E" stroke-width="2" fill="#FFFFFF"/>
                    <path d="M5 3L16 1V31L5 29V3Z" fill="#7A5535" stroke="#3D2A1E" stroke-width="1.5" stroke-linejoin="round"/>
                    <circle cx="13.5" cy="16" r="1.4" fill="#F0A63A"/>
                    <line x1="2" y1="30" x2="25" y2="30" stroke="#3D2A1E" stroke-width="2" stroke-linecap="round"/>
                </svg>
                <span>Kosdedor</span>
            </a>

            <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#navMain">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="navMain">
                <ul class="navbar-nav ms-auto mb-2 mb-lg-0 align-items-lg-center gap-lg-1 me-lg-3">
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('home') ? 'active' : '' }}" href="{{ route('home') }}">Beranda</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('kost.*') ? 'active' : '' }}" href="{{ route('kost.index') }}">Cari kost</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('mitra.*') ? 'active' : '' }}" href="{{ route('mitra.create') }}">Jadi mitra</a>
                    </li>
                    @auth
                        @if(auth()->user()->role === 'pemilik')
                            <li class="nav-item">
                                <a class="nav-link text-primary fw-semibold" href="{{ route('pemilik.dashboard') }}">
                                    <i class="fa-solid fa-house-laptop me-1"></i> Dashboard Pemilik
                                </a>
                            </li>
                        @elseif(auth()->user()->role === 'admin')
                            <li class="nav-item">
                                <a class="nav-link text-danger fw-semibold" href="{{ route('admin.dashboard') }}">
                                    <i class="fa-solid fa-shield-halved me-1"></i> Dashboard Admin
                                </a>
                            </li>
                        @elseif(auth()->user()->role === 'pengguna')
                            <li class="nav-item">
                                <a class="nav-link {{ request()->routeIs('booking.*') ? 'active' : '' }}" href="{{ route('booking.index') }}">
                                    <i class="fa-regular fa-calendar-check me-1"></i> Booking Saya
                                </a>
                            </li>
                        @endif
                    @endauth
                </ul>

                <div class="d-flex align-items-center gap-2">
                    @auth
                        <span class="badge bg-light text-dark border px-3 py-2 rounded-pill me-1 small">
                            <i class="fa-solid fa-user-circle me-1" style="color: var(--kd-brown);"></i> {{ auth()->user()->name }}
                        </span>
                        <form action="{{ route('logout') }}" method="POST" class="d-inline">
                            @csrf
                            <button type="submit" class="btn btn-outline-secondary btn-sm px-3 rounded-pill">Keluar</button>
                        </form>
                    @else
                        <a href="{{ route('login') }}" class="btn btn-kd px-3 py-1">
                            Masuk
                        </a>
                    @endauth
                </div>
            </div>
        </div>
    </header>

    <!-- Flash Message Notification -->
    @if(session('success'))
        <div class="container mt-3">
            <div class="alert alert-success alert-dismissible fade show rounded-3 shadow-sm" role="alert">
                <i class="fa-solid fa-circle-check me-2"></i> {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        </div>
    @endif

    @if(session('error'))
        <div class="container mt-3">
            <div class="alert alert-danger alert-dismissible fade show rounded-3 shadow-sm" role="alert">
                <i class="fa-solid fa-circle-exclamation me-2"></i> {{ session('error') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        </div>
    @endif

    @if($errors->any())
        <div class="container mt-3">
            <div class="alert alert-danger alert-dismissible fade show rounded-3 shadow-sm" role="alert">
                <strong class="d-block mb-1"><i class="fa-solid fa-triangle-exclamation me-2"></i>Periksa kembali isian Anda:</strong>
                <ul class="mb-0 ps-3 small">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        </div>
    @endif

    <!-- Main Content Injection -->
    <main class="flex-grow-1">
        @yield('content')
    </main>

    <!-- Floating Action Button: Butuh Bantuan? -->
    <a href="https://wa.me/6281234567800?text=Halo%20Admin%20Kosdedor%20RT%2007%20Trini,%20saya%20butuh%20bantuan%20mengenai%20kost." target="_blank" class="kd-help">
        Butuh bantuan?
    </a>

    <!-- Footer (Figma KEL-5 Component) -->
    <footer class="kd-footer">
        <div class="container">
            <div>
                Kosdedor, Sistem Informasi Pencarian Kost RT 07 Trini, Sleman, Yogyakarta. Prototype tugas Pemrograman Web Lanjut.
            </div>
        </div>
    </footer>

    <!-- Bootstrap 5 Bundle JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    @yield('scripts')
</body>
</html>
