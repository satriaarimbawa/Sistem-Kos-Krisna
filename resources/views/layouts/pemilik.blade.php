<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dasbor Pemilik') — Kos Krisna Denpasar</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/kos-krisna.css') }}" rel="stylesheet">
    @stack('styles')
</head>
<body>
    @php
        $unreadKeluhan = 0;
        if (auth()->check()) {
            $unreadKeluhan = \App\Models\NotifikasiKeluhan::where('user_id', auth()->id())
                ->where('status_baca', false)
                ->count();
        }
    @endphp

    {{-- Desktop Sidebar (1440px) --}}
    <aside class="kk-sidebar">
        <div class="kk-brand">
            <div class="fw-bold text-primary fs-6">KOS KRISNA</div>
            <div class="text-muted small">Panel Pemilik Kos (Admin)</div>
        </div>
        <nav class="py-3 flex-grow-1 overflow-auto">
            <a href="{{ route('pemilik.dasbor') }}" class="kk-nav-link {{ request()->routeIs('pemilik.dasbor') ? 'active' : '' }}">
                <i class="bi bi-speedometer2"></i><span>Dasbor</span>
            </a>
            <a href="{{ route('pemilik.kamar.index') }}" class="kk-nav-link {{ request()->routeIs('pemilik.kamar.*') ? 'active' : '' }}">
                <i class="bi bi-door-open"></i><span>Kamar & Tarif</span>
            </a>
            <a href="{{ route('pemilik.penghuni.index') }}" class="kk-nav-link {{ request()->routeIs('pemilik.penghuni.*') ? 'active' : '' }}">
                <i class="bi bi-people"></i><span>Penghuni & KTP</span>
            </a>
            <a href="{{ route('pemilik.tagihan.index') }}" class="kk-nav-link {{ request()->routeIs('pemilik.tagihan.*') ? 'active' : '' }}">
                <i class="bi bi-receipt"></i><span>Transaksi & Tagihan</span>
            </a>
            <a href="{{ route('pemilik.keluhan.index') }}" class="kk-nav-link {{ request()->routeIs('pemilik.keluhan.*') ? 'active' : '' }} justify-content-between">
                <span class="d-flex align-items-center gap-2"><i class="bi bi-tools"></i><span>Keluhan (Logbook)</span></span>
                @if ($unreadKeluhan > 0)
                    <span class="badge bg-danger rounded-pill">{{ $unreadKeluhan }}</span>
                @endif
            </a>
            <a href="{{ route('pemilik.laporan.index') }}" class="kk-nav-link {{ request()->routeIs('pemilik.laporan.*') ? 'active' : '' }}">
                <i class="bi bi-file-earmark-bar-graph"></i><span>Laporan Rekap</span>
            </a>
            <a href="{{ route('pemilik.profil.edit') }}" class="kk-nav-link {{ request()->routeIs('pemilik.profil.*') ? 'active' : '' }}">
                <i class="bi bi-bank"></i><span>Profil & Rekening</span>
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
                <button class="btn btn-sm btn-outline-secondary d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#mobileOwnerMenu" aria-label="Menu">
                    <i class="bi bi-list fs-5"></i>
                </button>
                <h1 class="h6 mb-0 fw-semibold">@yield('page_title', 'Dasbor Pemilik')</h1>
            </div>
            <div class="d-flex align-items-center gap-3">
                <a href="{{ route('pemilik.keluhan.index') }}" class="position-relative text-secondary text-decoration-none" title="Notifikasi Keluhan Baru">
                    <i class="bi bi-bell fs-5"></i>
                    @if ($unreadKeluhan > 0)
                        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style="font-size: 0.65rem;">
                            {{ $unreadKeluhan }}
                        </span>
                    @endif
                </a>
                <span class="small fw-medium d-none d-sm-inline">
                    {{ auth()->user()->pemilik?->nama_pemilik ?? auth()->user()->username }}
                </span>
            </div>
        </header>

        <main class="kk-content">
            @includeWhen(session('success') || session('error') || session('status'), 'partials.flash')
            @yield('content')
        </main>
    </div>

    {{-- Mobile Bottom Nav (390px, 5 item) --}}
    <nav class="kk-bottom-nav" aria-label="Navigasi bawah pemilik">
        <a href="{{ route('pemilik.dasbor') }}" class="kk-bottom-item {{ request()->routeIs('pemilik.dasbor') ? 'active' : '' }}">
            <i class="bi bi-speedometer2"></i><span>Dasbor</span>
        </a>
        <a href="{{ route('pemilik.kamar.index') }}" class="kk-bottom-item {{ request()->routeIs('pemilik.kamar.*') ? 'active' : '' }}">
            <i class="bi bi-door-open"></i><span>Kamar</span>
        </a>
        <a href="{{ route('pemilik.tagihan.index') }}" class="kk-bottom-item {{ request()->routeIs('pemilik.tagihan.*') ? 'active' : '' }}">
            <i class="bi bi-receipt"></i><span>Tagihan</span>
        </a>
        <a href="{{ route('pemilik.keluhan.index') }}" class="kk-bottom-item {{ request()->routeIs('pemilik.keluhan.*') ? 'active' : '' }} position-relative">
            <i class="bi bi-tools"></i><span>Keluhan</span>
            @if ($unreadKeluhan > 0)
                <span class="position-absolute top-0 end-0 translate-middle badge rounded-pill bg-danger" style="font-size: 0.55rem;">{{ $unreadKeluhan }}</span>
            @endif
        </a>
        <button type="button" class="kk-bottom-item" data-bs-toggle="offcanvas" data-bs-target="#mobileOwnerMenu">
            <i class="bi bi-grid"></i><span>Lainnya</span>
        </button>
    </nav>

    {{-- Mobile Drawer Menu --}}
    <div class="offcanvas offcanvas-end" tabindex="-1" id="mobileOwnerMenu">
        <div class="offcanvas-header border-bottom">
            <h5 class="offcanvas-title fw-bold text-primary">Menu Pemilik</h5>
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Tutup"></button>
        </div>
        <div class="offcanvas-body d-flex flex-column gap-2">
            <a href="{{ route('pemilik.dasbor') }}" class="btn btn-light text-start btn-touch"><i class="bi bi-speedometer2 me-2"></i>Dasbor</a>
            <a href="{{ route('pemilik.kamar.index') }}" class="btn btn-light text-start btn-touch"><i class="bi bi-door-open me-2"></i>Kamar & Tarif</a>
            <a href="{{ route('pemilik.penghuni.index') }}" class="btn btn-light text-start btn-touch"><i class="bi bi-people me-2"></i>Penghuni & KTP</a>
            <a href="{{ route('pemilik.tagihan.index') }}" class="btn btn-light text-start btn-touch"><i class="bi bi-receipt me-2"></i>Transaksi & Tagihan</a>
            <a href="{{ route('pemilik.keluhan.index') }}" class="btn btn-light text-start btn-touch"><i class="bi bi-tools me-2"></i>Keluhan (Logbook)</a>
            <a href="{{ route('pemilik.laporan.index') }}" class="btn btn-light text-start btn-touch"><i class="bi bi-file-earmark-bar-graph me-2"></i>Laporan Rekap</a>
            <a href="{{ route('pemilik.profil.edit') }}" class="btn btn-light text-start btn-touch"><i class="bi bi-bank me-2"></i>Profil & Rekening</a>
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
