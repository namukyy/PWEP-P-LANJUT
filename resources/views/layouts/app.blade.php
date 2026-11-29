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
            --color-dark: #0f172a;
            --color-slate: #1e293b;
            --color-muted: #475569;
            --color-teal: #0f766e;
            --color-teal-light: #ccfbf1;
            --color-amber: #f59e0b;
            --color-green-light: #dcfce7;
            --color-green-text: #166534;
        }

        body {
            font-family: 'Inter', sans-serif;
            color: #334155;
            background-color: #f8fafc;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        h1, h2, h3, h4, .brand-font {
            font-family: 'Plus Jakarta Sans', sans-serif;
        }

        /* Demo Role Switcher Bar */
        .demo-bar {
            background-color: #0f172a;
            padding: 8px 0;
            font-size: 13px;
            color: #cbd5e1;
        }

        .role-pill {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 2px 14px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: 500;
            text-decoration: none;
            transition: all 0.2s ease;
            border: 1px solid #334155;
            background-color: #1e293b;
            color: #e2e8f0;
        }

        .role-pill:hover {
            color: white;
            border-color: #64748b;
        }

        .role-pill.active {
            background-color: #f59e0b;
            border-color: #f59e0b;
            color: #0f172a;
            font-weight: 700;
        }

        /* Main Navbar */
        .navbar-main {
            background-color: #ffffff;
            border-bottom: 1px solid #e2e8f0;
            padding: 12px 0;
        }

        .navbar-brand {
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-weight: 800;
            font-size: 26px;
            color: #0f172a !important;
            letter-spacing: -0.5px;
        }

        .nav-link {
            font-size: 15px;
            font-weight: 500;
            color: #334155;
            padding: 6px 14px !important;
        }

        .nav-link:hover, .nav-link.active {
            color: #0f766e !important;
        }

        /* Buttons & Badges */
        .btn-amber {
            background-color: #f59e0b;
            color: #0f172a;
            font-weight: 700;
            border: none;
            border-radius: 8px;
            transition: all 0.2s;
        }

        .btn-amber:hover {
            background-color: #d97706;
            color: #0f172a;
        }

        .btn-outline-teal {
            border: 1px solid #0f766e;
            color: #0f766e;
            font-weight: 600;
            border-radius: 8px;
            background: #ffffff;
        }

        .btn-outline-teal:hover {
            background-color: #0f766e;
            color: #ffffff;
        }

        .badge-verified-rt {
            background-color: #ccfbf1;
            color: #0f766e;
            font-weight: 600;
            font-size: 12px;
            padding: 3px 10px;
            border-radius: 20px;
        }

        .badge-tersedia {
            background-color: #dcfce7;
            color: #166534;
            font-weight: 600;
            font-size: 12px;
            padding: 3px 10px;
            border-radius: 20px;
        }

        .badge-penuh {
            background-color: #fee2e2;
            color: #991b1b;
            font-weight: 600;
            font-size: 12px;
            padding: 3px 10px;
            border-radius: 20px;
        }

        /* Hero */
        .hero-section {
            background: linear-gradient(180deg, #ccfbf1 0%, #f8fafc 100%);
            padding: 65px 0 50px;
        }

        .hero-title {
            font-size: 46px;
            font-weight: 800;
            line-height: 1.2;
            letter-spacing: -1px;
            color: #0f172a;
        }

        /* Cards */
        .board-box {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 16px;
            padding: 24px;
        }

        .icon-circle-teal {
            width: 44px;
            height: 44px;
            border-radius: 10px;
            background-color: #ccfbf1;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            color: #0f172a;
            flex-shrink: 0;
        }

        .kost-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            overflow: hidden;
            transition: transform 0.2s, box-shadow 0.2s;
            height: 100%;
            display: flex;
            flex-direction: column;
        }

        .kost-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 12px 24px -10px rgba(0,0,0,0.1);
        }

        .kost-card-hero {
            height: 150px;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            font-size: 48px;
        }

        .fav-btn {
            position: absolute;
            top: 10px;
            right: 10px;
            width: 34px;
            height: 34px;
            background: #ffffff;
            border-radius: 50%;
            border: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            color: #0f172a;
            font-size: 16px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.06);
        }

        /* Floating Action Button */
        .fab-btn {
            position: fixed;
            bottom: 24px;
            right: 24px;
            background: #0f172a;
            color: #ffffff;
            border-radius: 30px;
            padding: 12px 22px;
            font-weight: 600;
            font-size: 14px;
            border: none;
            box-shadow: 0 8px 20px rgba(15, 23, 42, 0.25);
            z-index: 1000;
            display: flex;
            align-items: center;
            gap: 8px;
            text-decoration: none;
        }

        .fab-btn:hover {
            background: #1e293b;
            color: #ffffff;
        }

        footer {
            background: #0f172a;
            color: #94a3b8;
            font-size: 13.5px;
            padding: 30px 0;
            margin-top: auto;
        }
    </style>
</head>
<body>

    <!-- Demo Role Switcher Bar (Figma KEL-5 Component) -->
    <div class="demo-bar">
        <div class="container d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <span class="me-1"><i class="fa-solid fa-eye me-1"></i> Lihat sebagai:</span>
                <a href="{{ route('set.role', 'tamu') }}" class="role-pill {{ session('active_role', 'tamu') === 'tamu' ? 'active' : '' }}">Tamu</a>
                <a href="{{ route('set.role', 'pengguna') }}" class="role-pill {{ session('active_role') === 'pengguna' ? 'active' : '' }}">Pengguna</a>
                <a href="{{ route('set.role', 'pemilik') }}" class="role-pill {{ session('active_role') === 'pemilik' ? 'active' : '' }}">Pemilik kost</a>
                <a href="{{ route('set.role', 'admin') }}" class="role-pill {{ session('active_role') === 'admin' ? 'active' : '' }}">Admin</a>
            </div>
            <div class="small text-white-50 d-none d-md-block">
                <span class="badge bg-secondary bg-opacity-50">Laravel 11 + Bootstrap 5</span>
            </div>
        </div>
    </div>

    <!-- Main Navigation Header -->
    <header class="navbar navbar-expand-lg navbar-main sticky-top">
        <div class="container">
            <a class="navbar-brand" href="{{ route('home') }}">
                Kosdedor
            </a>

            <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#navMain">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="navMain">
                <ul class="navbar-nav me-auto mb-2 mb-lg-0 ms-lg-3">
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('home') ? 'active' : '' }}" href="{{ route('home') }}">Beranda</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('kost.*') ? 'active' : '' }}" href="{{ route('kost.index') }}">Cari kost</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('mitra.*') ? 'active' : '' }}" href="{{ route('mitra.create') }}">Jadi mitra</a>
                    </li>
                    @if(session('active_role') === 'pemilik')
                        <li class="nav-item">
                            <a class="nav-link text-primary fw-semibold" href="{{ route('pemilik.dashboard') }}">
                                <i class="fa-solid fa-house-laptop me-1"></i> Dashboard Pemilik
                            </a>
                        </li>
                    @elseif(session('active_role') === 'admin')
                        <li class="nav-item">
                            <a class="nav-link text-danger fw-semibold" href="{{ route('admin.dashboard') }}">
                                <i class="fa-solid fa-shield-halved me-1"></i> Dashboard Admin
                            </a>
                        </li>
                    @endif
                </ul>

                <div class="d-flex align-items-center gap-2">
                    @if(session('active_role') && session('active_role') !== 'tamu')
                        <span class="badge bg-light text-dark border px-3 py-2 rounded-pill me-1 small">
                            <i class="fa-solid fa-user-circle me-1 text-primary"></i> {{ ucfirst(session('active_role')) }}
                        </span>
                        <a href="{{ route('logout') }}" class="btn btn-outline-secondary btn-sm px-3 rounded-pill">Keluar</a>
                    @else
                        <a href="{{ route('login') }}" class="btn btn-amber px-4 py-2 rounded-3 text-dark">
                            Masuk
                        </a>
                    @endif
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

    <!-- Main Content Injection -->
    <main class="flex-grow-1">
        @yield('content')
    </main>

    <!-- Floating Action Button: Butuh Bantuan? -->
    <a href="https://wa.me/6281234567800?text=Halo%20Admin%20Kosdedor%20RT%2007%20Trini,%20saya%20butuh%20bantuan%20mengenai%20kost." target="_blank" class="fab-btn">
        <i class="fa-regular fa-comment-dots"></i> Butuh bantuan?
    </a>

    <!-- Footer (Figma KEL-5 Component) -->
    <footer>
        <div class="container text-center text-md-start d-md-flex justify-content-between align-items-center">
            <div class="mb-2 mb-md-0">
                Kosdedor, Sistem Informasi Pencarian Kost RT 07 Trini, Sleman, Yogyakarta. Prototype tugas Pemrograman Web Lanjut.
            </div>
            <div class="text-white-50 small">
                &copy; {{ date('Y') }} Kelompok 5
            </div>
        </div>
    </footer>

    <!-- Bootstrap 5 Bundle JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    @yield('scripts')
</body>
</html>
