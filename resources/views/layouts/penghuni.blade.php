<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Portal Penghuni') — Kos Krisna Denpasar</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/kos-krisna.css') }}" rel="stylesheet">
    @stack('styles')
</head>
<body>
    {{-- Desktop Sidebar (1440px) --}}
    <aside class="kk-sidebar">
        <div class="kk-brand">
            <div class="fw-bold text-primary fs-6">KOS KRISNA</div>
            <div class="text-muted small">Portal Penghuni Kos</div>
        </div>
        <nav class="py-3 flex-grow-1">
            <a href="{{ route('penghuni.beranda') }}" class="kk-nav-link {{ request()->routeIs('penghuni.beranda') ? 'active' : '' }}">
                <i class="bi bi-house-door"></i><span>Info Kamar & Tagihan</span>
            </a>
            <a href="{{ route('penghuni.kuitansi.index') }}" class="kk-nav-link {{ request()->routeIs('penghuni.kuitansi.*') ? 'active' : '' }}">
                <i class="bi bi-file-image"></i><span>Arsip Kuitansi</span>
            </a>
            <a href="{{ route('penghuni.keluhan.index') }}" class="kk-nav-link {{ request()->routeIs('penghuni.keluhan.*') ? 'active' : '' }}">
                <i class="bi bi-tools"></i><span>Keluhan Fasilitas</span>
            </a>
            <a href="{{ route('password.edit') }}" class="kk-nav-link {{ request()->routeIs('password.*') ? 'active' : '' }}">
                <i class="bi bi-shield-lock"></i><span>Ubah Password</span>
            </a>
        </nav>
        <div class="p-3 border-top">
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="btn btn-outline-danger w-100 btn-sm btn-touch">
                    <i class="bi bi-box-arrow-left"></i> Keluar (Logout)
                </button>
            </form>
        </div>
    </aside>

    <div class="kk-main">
        <header class="kk-topbar">
            <div class="d-flex align-items-center gap-2">
                <button class="btn btn-sm btn-outline-secondary d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#mobileTenantMenu" aria-label="Menu">
                    <i class="bi bi-list fs-5"></i>
                </button>
                <h1 class="h6 mb-0 fw-semibold">@yield('page_title', 'Info Kamar & Tagihan')</h1>
            </div>
            <span class="small fw-medium text-muted">
                {{ auth()->user()->penghuni?->nama_lengkap ?? auth()->user()->username }}
            </span>
        </header>

        <main class="kk-content">
            @includeWhen(session('success') || session('error') || session('status'), 'partials.flash')
            @yield('content')
        </main>
    </div>

    {{-- Mobile Bottom Nav (390px, 3 item) --}}
    <nav class="kk-bottom-nav" aria-label="Navigasi bawah penghuni">
        <a href="{{ route('penghuni.beranda') }}" class="kk-bottom-item {{ request()->routeIs('penghuni.beranda') ? 'active' : '' }}">
            <i class="bi bi-house-door"></i><span>Beranda</span>
        </a>
        <a href="{{ route('penghuni.kuitansi.index') }}" class="kk-bottom-item {{ request()->routeIs('penghuni.kuitansi.*') ? 'active' : '' }}">
            <i class="bi bi-file-image"></i><span>Kuitansi</span>
        </a>
        <a href="{{ route('penghuni.keluhan.index') }}" class="kk-bottom-item {{ request()->routeIs('penghuni.keluhan.*') ? 'active' : '' }}">
            <i class="bi bi-tools"></i><span>Keluhan</span>
        </a>
    </nav>

    {{-- Mobile Drawer Menu --}}
    <div class="offcanvas offcanvas-end" tabindex="-1" id="mobileTenantMenu">
        <div class="offcanvas-header border-bottom">
            <h5 class="offcanvas-title fw-bold text-primary">Menu Penghuni</h5>
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Tutup"></button>
        </div>
        <div class="offcanvas-body d-flex flex-column gap-2">
            <a href="{{ route('penghuni.beranda') }}" class="btn btn-light text-start btn-touch"><i class="bi bi-house-door me-2"></i>Info Kamar & Tagihan</a>
            <a href="{{ route('penghuni.kuitansi.index') }}" class="btn btn-light text-start btn-touch"><i class="bi bi-file-image me-2"></i>Arsip Kuitansi</a>
            <a href="{{ route('penghuni.keluhan.index') }}" class="btn btn-light text-start btn-touch"><i class="bi bi-tools me-2"></i>Keluhan Fasilitas</a>
            <a href="{{ route('password.edit') }}" class="btn btn-light text-start btn-touch"><i class="bi bi-shield-lock me-2"></i>Ubah Password</a>
            <hr>
            <form method="POST" action="{{ route('logout') }}" class="mt-auto">
                @csrf
                <button type="submit" class="btn btn-outline-danger w-100 btn-touch"><i class="bi bi-box-arrow-left me-1"></i>Keluar (Logout)</button>
            </form>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    @stack('scripts')
</body>
</html>
