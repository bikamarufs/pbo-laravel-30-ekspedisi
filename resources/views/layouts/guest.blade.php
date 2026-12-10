<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'SwiftTrack - Sistem Pelacakan Pengiriman Barang')</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        :root {
            --navy-primary: #0F2942;
            --navy-dark: #0A1D30;
            --emerald-accent: #10B981;
            --emerald-dark: #059669;
        }
        body {
            background-color: #F4F7FA;
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
            color: #1E293B;
        }
        .navbar-navy {
            background: linear-gradient(90deg, var(--navy-dark) 0%, var(--navy-primary) 100%);
        }
        .hero-banner {
            background: linear-gradient(135deg, var(--navy-dark) 0%, var(--navy-primary) 65%, #164E63 100%);
            color: #fff;
        }
        .btn-emerald {
            background-color: var(--emerald-accent);
            border-color: var(--emerald-accent);
            color: #fff;
        }
        .btn-emerald:hover {
            background-color: var(--emerald-dark);
            border-color: var(--emerald-dark);
            color: #fff;
        }
        .btn-navy {
            background-color: var(--navy-primary);
            border-color: var(--navy-primary);
            color: #fff;
        }
        .text-navy { color: var(--navy-primary); }
        .text-emerald { color: var(--emerald-dark); }
        .card {
            border: 1px solid #E2E8F0;
            border-radius: 0.85rem;
            box-shadow: 0 2px 10px rgba(15, 41, 66, 0.05);
        }
    </style>
    @stack('styles')
</head>
<body class="d-flex flex-column min-vh-100">
    <nav class="navbar navbar-expand-lg navbar-dark navbar-navy shadow-sm">
        <div class="container">
            <a class="navbar-brand fw-bold d-flex align-items-center gap-2" href="{{ route('tracker.index') }}">
                <span class="rounded-3 d-inline-flex align-items-center justify-content-center" style="width:34px;height:34px;background:var(--emerald-accent);">
                    <i class="bi bi-box-seam-fill"></i>
                </span>
                <span>SwiftTrack</span>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#publicNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="publicNav">
                <ul class="navbar-nav ms-auto align-items-lg-center gap-2">
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('tracker.index') ? 'active fw-semibold' : '' }}" href="{{ route('tracker.index') }}">
                            <i class="bi bi-search me-1"></i>Lacak Resi & Kalkulator
                        </a>
                    </li>
                    @auth
                        <li class="nav-item">
                            <a class="btn btn-emerald btn-sm px-3" href="{{ route('dashboard') }}">
                                <i class="bi bi-speedometer2 me-1"></i>Dashboard
                            </a>
                        </li>
                    @else
                        <li class="nav-item">
                            <a class="nav-link" href="{{ route('login') }}">Masuk</a>
                        </li>
                        <li class="nav-item">
                            <a class="btn btn-emerald btn-sm px-3" href="{{ route('register') }}">Daftar Pengirim</a>
                        </li>
                    @endauth
                </ul>
            </div>
        </div>
    </nav>

    <main class="flex-grow-1">
        @if(session('success'))
            <div class="container mt-3">
                <div class="alert alert-success alert-dismissible fade show">
                    {{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            </div>
        @endif

        @yield('content')
    </main>

    <footer class="py-4 bg-white border-top text-center text-muted small mt-5">
        <div class="container">
            <strong>SwiftTrack (LogiTrack)</strong> — Sistem Pelacakan Pengiriman Barang | Bika Ma'ruf Sabarudin (2025606601037) — PBO A UMPRI
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    @stack('scripts')
</body>
</html>
