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
            --surface-bg: #F4F7FA;
        }
        body {
            background-color: var(--surface-bg);
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
            color: #1E293B;
        }
        .sidebar {
            width: 260px;
            min-height: 100vh;
            background: linear-gradient(180deg, var(--navy-primary) 0%, var(--navy-dark) 100%);
            color: #fff;
            position: fixed;
            top: 0;
            left: 0;
            z-index: 1030;
            transition: transform 0.25s ease;
        }
        .sidebar .brand {
            padding: 1.35rem 1.25rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }
        .sidebar .nav-link {
            color: rgba(255, 255, 255, 0.78);
            padding: 0.65rem 1.1rem;
            margin: 0.15rem 0.75rem;
            border-radius: 0.5rem;
            display: flex;
            align-items: center;
            gap: 0.65rem;
            font-weight: 500;
            font-size: 0.92rem;
        }
        .sidebar .nav-link:hover {
            background-color: rgba(255, 255, 255, 0.1);
            color: #fff;
        }
        .sidebar .nav-link.active {
            background-color: var(--emerald-accent);
            color: #fff;
            box-shadow: 0 4px 12px rgba(16, 185, 129, 0.35);
        }
        .sidebar-heading {
            font-size: 0.72rem;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            color: rgba(255, 255, 255, 0.45);
            padding: 1rem 1.35rem 0.35rem;
        }
        .main-wrapper {
            margin-left: 260px;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }
        .topbar {
            background: #fff;
            border-bottom: 1px solid #E2E8F0;
            padding: 0.85rem 1.5rem;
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
        .btn-navy:hover {
            background-color: var(--navy-dark);
            border-color: var(--navy-dark);
            color: #fff;
        }
        .text-navy { color: var(--navy-primary); }
        .text-emerald { color: var(--emerald-dark); }
        .card {
            border: 1px solid #E2E8F0;
            border-radius: 0.75rem;
            box-shadow: 0 1px 3px rgba(15, 41, 66, 0.05);
        }
        @media (max-width: 991.98px) {
            .sidebar { transform: translateX(-100%); }
            .sidebar.show { transform: translateX(0); }
            .main-wrapper { margin-left: 0; }
        }
    </style>
    @stack('styles')
</head>
<body>
    <aside class="sidebar d-flex flex-column" id="appSidebar">
        <div class="brand d-flex align-items-center justify-content-between">
            <a href="{{ route('dashboard') }}" class="text-decoration-none text-white d-flex align-items-center gap-2">
                <span class="rounded-3 d-inline-flex align-items-center justify-content-center" style="width:38px;height:38px;background:var(--emerald-accent);">
                    <i class="bi bi-box-seam-fill fs-5"></i>
                </span>
                <div>
                    <div class="fw-bold lh-1 fs-5">SwiftTrack</div>
                    <small class="text-white-50" style="font-size:0.72rem;">LogiTrack System</small>
                </div>
            </a>
            <button class="btn btn-sm btn-outline-light d-lg-none" onclick="document.getElementById('appSidebar').classList.remove('show')">
                <i class="bi bi-x-lg"></i>
            </button>
        </div>

        <nav class="flex-grow-1 overflow-auto pb-3">
            <div class="sidebar-heading">Menu Utama</div>
            <a href="{{ route('dashboard') }}" class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                <i class="bi bi-speedometer2"></i> Dashboard
            </a>
            <a href="{{ route('tracker.index') }}" class="nav-link {{ request()->routeIs('tracker.index') ? 'active' : '' }}">
                <i class="bi bi-geo-alt"></i> Lacak Resi Publik
            </a>

            <div class="sidebar-heading">Pengiriman</div>
            <a href="{{ route('shipments.index') }}" class="nav-link {{ request()->routeIs('shipments.index') || request()->routeIs('shipments.show') || request()->routeIs('shipments.edit') ? 'active' : '' }}">
                <i class="bi bi-truck"></i> Daftar Pengiriman
            </a>
            <a href="{{ route('shipments.create') }}" class="nav-link {{ request()->routeIs('shipments.create') ? 'active' : '' }}">
                <i class="bi bi-plus-circle"></i> Buat Pengiriman
            </a>
            <a href="{{ route('packages.index') }}" class="nav-link {{ request()->routeIs('packages.*') ? 'active' : '' }}">
                <i class="bi bi-boxes"></i> Detail Paket
            </a>

            @if(auth()->user()->isAdmin())
                <div class="sidebar-heading">Operasional Admin</div>
                <a href="{{ route('couriers.index') }}" class="nav-link {{ request()->routeIs('couriers.*') ? 'active' : '' }}">
                    <i class="bi bi-person-badge"></i> Manajemen Kurir
                </a>
                <a href="{{ route('tracking-logs.index') }}" class="nav-link {{ request()->routeIs('tracking-logs.*') ? 'active' : '' }}">
                    <i class="bi bi-qr-code-scan"></i> Log Pelacakan
                </a>
                <a href="{{ route('incidents.index') }}" class="nav-link {{ request()->routeIs('incidents.*') ? 'active' : '' }}">
                    <i class="bi bi-exclamation-triangle"></i> Kendala Pengiriman
                </a>
                <a href="{{ route('reports.index') }}" class="nav-link {{ request()->routeIs('reports.*') ? 'active' : '' }}">
                    <i class="bi bi-file-earmark-bar-graph"></i> Laporan & Rekap
                </a>
            @endif
        </nav>

        <div class="p-3 border-top border-white border-opacity-10">
            <div class="d-flex align-items-center gap-2 mb-2">
                <div class="rounded-circle bg-white bg-opacity-10 d-flex align-items-center justify-content-center" style="width:36px;height:36px;">
                    <i class="bi bi-person-fill"></i>
                </div>
                <div class="overflow-hidden">
                    <div class="fw-semibold text-truncate" style="font-size:0.88rem;">{{ auth()->user()->name }}</div>
                    <span class="badge {{ auth()->user()->isAdmin() ? 'bg-success' : 'bg-info text-dark' }}" style="font-size:0.68rem;">
                        {{ strtoupper(auth()->user()->role) }}
                    </span>
                </div>
            </div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="btn btn-sm btn-outline-light w-100">
                    <i class="bi bi-box-arrow-right me-1"></i> Keluar
                </button>
            </form>
        </div>
    </aside>

    <div class="main-wrapper">
        <header class="topbar d-flex align-items-center justify-content-between">
            <div class="d-flex align-items-center gap-3">
                <button class="btn btn-sm btn-outline-secondary d-lg-none" onclick="document.getElementById('appSidebar').classList.add('show')">
                    <i class="bi bi-list fs-5"></i>
                </button>
                <h1 class="h5 mb-0 fw-bold text-navy">@yield('page-title', 'Dashboard')</h1>
            </div>
            <div class="d-flex align-items-center gap-2 text-muted small">
                <i class="bi bi-calendar3"></i>
                <span>{{ now()->translatedFormat('d M Y') }}</span>
            </div>
        </header>

        <main class="p-4 flex-grow-1">
            @if(session('success'))
                <div class="alert alert-success alert-dismissible fade show shadow-sm" role="alert">
                    <i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif

            @if(session('error'))
                <div class="alert alert-danger alert-dismissible fade show shadow-sm" role="alert">
                    <i class="bi bi-exclamation-octagon-fill me-2"></i>{{ session('error') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif

            @if($errors->any())
                <div class="alert alert-danger alert-dismissible fade show shadow-sm" role="alert">
                    <strong>Terjadi kesalahan input:</strong>
                    <ul class="mb-0 mt-1">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif

            @yield('content')
        </main>

        <footer class="px-4 py-3 bg-white border-top text-muted small d-flex flex-wrap justify-content-between gap-2">
            <span><strong>SwiftTrack</strong> — Sistem Pelacakan Pengiriman Barang (PBO-A UMPRI)</span>
            <span>Bika Ma'ruf Sabarudin (2025606601037)</span>
        </footer>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    @stack('scripts')
</body>
</html>
