<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dasbor Pemilik') — Kos Krisna Denpasar</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/kos-krisna.css') }}" rel="stylesheet">
    @stack('styles')
</head>
<body>
    @php
        $unreadKeluhan = 0;
        $notifList = collect();
        $ownerName = auth()->user()?->pemilik?->nama_pemilik ?? auth()->user()?->username ?? 'Pemilik';
        $ownerInitial = strtoupper(mb_substr($ownerName, 0, 1));
        if (auth()->check()) {
            $notifList = \App\Models\NotifikasiKeluhan::with(['keluhan.kamar'])
                ->where('user_id', auth()->id())
                ->orderBy('status_baca')
                ->latest('waktu_kirim')
                ->limit(6)
                ->get();
            $unreadKeluhan = \App\Models\NotifikasiKeluhan::where('user_id', auth()->id())
                ->where('status_baca', false)
                ->count();
        }
    @endphp

    {{-- Desktop Dark Slate Sidebar (1440px) --}}
    <aside class="kk-sidebar">
        <div class="kk-brand">
            <div class="kk-brand-badge"><i class="bi bi-houses-fill"></i></div>
            <div>
                <div class="fw-bold text-white" style="letter-spacing: 0.02em; font-size: 0.95rem;">KOS KRISNA</div>
                <div class="text-white-50" style="font-size: 0.72rem;">Panel Admin Pemilik</div>
            </div>
        </div>
        <nav class="py-2 flex-grow-1 overflow-auto">
            <div class="kk-nav-section">Utama</div>
            <a href="{{ route('pemilik.dasbor') }}" class="kk-nav-link {{ request()->routeIs('pemilik.dasbor') ? 'active' : '' }}">
                <i class="bi bi-grid-1x2-fill"></i><span>Dasbor</span>
            </a>

            <div class="kk-nav-section">Hunian & Operasional</div>
            <a href="{{ route('pemilik.kamar.index') }}" class="kk-nav-link {{ request()->routeIs('pemilik.kamar.*') ? 'active' : '' }}">
                <i class="bi bi-door-open-fill"></i><span>Kamar & Tarif</span>
            </a>
            <a href="{{ route('pemilik.penghuni.index') }}" class="kk-nav-link {{ request()->routeIs('pemilik.penghuni.*') ? 'active' : '' }}">
                <i class="bi bi-people-fill"></i><span>Penghuni & KTP</span>
            </a>
            <a href="{{ route('pemilik.tagihan.index') }}" class="kk-nav-link {{ request()->routeIs('pemilik.tagihan.*') ? 'active' : '' }}">
                <i class="bi bi-receipt-cutoff"></i><span>Transaksi & Tagihan</span>
            </a>
            <a href="{{ route('pemilik.keluhan.index') }}" class="kk-nav-link {{ request()->routeIs('pemilik.keluhan.*') ? 'active' : '' }} justify-content-between">
                <span class="d-flex align-items-center gap-2"><i class="bi bi-tools"></i><span>Keluhan (Logbook)</span></span>
                @if ($unreadKeluhan > 0)
                    <span class="badge bg-danger rounded-pill">{{ $unreadKeluhan }}</span>
                @endif
            </a>

            <div class="kk-nav-section">Laporan & Akun</div>
            <a href="{{ route('pemilik.laporan.index') }}" class="kk-nav-link {{ request()->routeIs('pemilik.laporan.*') ? 'active' : '' }}">
                <i class="bi bi-file-earmark-bar-graph-fill"></i><span>Laporan Rekap</span>
            </a>
            <a href="{{ route('pemilik.profil.edit') }}" class="kk-nav-link {{ request()->routeIs('pemilik.profil.*') ? 'active' : '' }}">
                <i class="bi bi-bank2"></i><span>Profil & Rekening</span>
            </a>
            <a href="{{ route('password.edit') }}" class="kk-nav-link {{ request()->routeIs('password.*') ? 'active' : '' }}">
                <i class="bi bi-shield-lock-fill"></i><span>Ubah Password</span>
            </a>
        </nav>
        <div class="p-3" style="border-top: 1px solid rgba(255,255,255,0.08);">
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="btn btn-outline-light w-100 btn-sm btn-touch" style="border-color: rgba(255,255,255,0.2);">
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
                <div>
                    <h1 class="h6 mb-0 fw-bold">@yield('page_title', 'Dasbor Pemilik')</h1>
                </div>
            </div>
            <div class="d-flex align-items-center gap-3">
                {{-- Dropdown Notifikasi seperti kotak pesan (tanpa redirect langsung) --}}
                <div class="dropdown">
                    <button type="button"
                            class="btn btn-sm btn-light position-relative rounded-circle d-inline-flex align-items-center justify-content-center"
                            style="width: 36px; height: 36px;"
                            data-bs-toggle="dropdown"
                            data-bs-auto-close="outside"
                            aria-expanded="false"
                            aria-label="Notifikasi Keluhan">
                        <i class="bi bi-bell-fill text-secondary"></i>
                        @if ($unreadKeluhan > 0)
                            <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style="font-size: 0.62rem;">
                                {{ $unreadKeluhan }}
                            </span>
                        @endif
                    </button>
                    <div class="dropdown-menu dropdown-menu-end p-0 kk-notif-dropdown">
                        <div class="d-flex justify-content-between align-items-center px-3 py-2 border-bottom bg-light">
                            <span class="small fw-bold">Notifikasi Keluhan</span>
                            <span class="badge rounded-pill {{ $unreadKeluhan > 0 ? 'bg-danger' : 'bg-secondary' }}">{{ $unreadKeluhan }} Baru</span>
                        </div>
                        <div style="max-height: 300px; overflow-y: auto;">
                            @forelse ($notifList as $n)
                                <div class="kk-notif-item px-3 py-2 {{ $n->status_baca ? '' : 'unread' }}">
                                    <div class="d-flex justify-content-between align-items-start gap-2">
                                        <a href="{{ route('pemilik.notifikasi.buka', $n) }}" class="small text-decoration-none text-dark flex-grow-1">
                                            <div class="fw-semibold">
                                                Kamar {{ $n->keluhan?->kamar?->nomor_kamar ?? '-' }} — {{ $n->keluhan?->judul_keluhan ?? 'Keluhan' }}
                                            </div>
                                            <div class="text-muted" style="font-size: 0.76rem;">
                                                {{ \Illuminate\Support\Str::limit($n->keluhan?->deskripsi ?? '', 70) }}
                                            </div>
                                            <div class="text-muted mt-1" style="font-size: 0.7rem;">
                                                <i class="bi bi-clock me-1"></i>{{ $n->waktu_kirim?->diffForHumans() }}
                                            </div>
                                        </a>
                                        @if (! $n->status_baca)
                                            <form method="POST" action="{{ route('pemilik.notifikasi.baca', $n) }}">
                                                @csrf
                                                <button type="submit" class="btn btn-sm btn-outline-primary py-0 px-2" style="font-size: 0.7rem;" title="Tandai Dibaca">
                                                    <i class="bi bi-check2"></i>
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </div>
                            @empty
                                <div class="px-3 py-4 text-center small text-muted">
                                    Belum ada notifikasi keluhan masuk.
                                </div>
                            @endforelse
                        </div>
                        <div class="px-3 py-2 border-top text-center bg-light">
                            <a href="{{ route('pemilik.keluhan.index') }}" class="small fw-semibold text-primary text-decoration-none">
                                Buka Semua di Logbook <i class="bi bi-arrow-right ms-1"></i>
                            </a>
                        </div>
                    </div>
                </div>
                <div class="kk-user-pill d-none d-sm-inline-flex">
                    <span class="kk-avatar">{{ $ownerInitial }}</span>
                    <span class="small fw-semibold">{{ $ownerName }}</span>
                </div>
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
            <i class="bi bi-grid-1x2-fill"></i><span>Dasbor</span>
        </a>
        <a href="{{ route('pemilik.kamar.index') }}" class="kk-bottom-item {{ request()->routeIs('pemilik.kamar.*') ? 'active' : '' }}">
            <i class="bi bi-door-open-fill"></i><span>Kamar</span>
        </a>
        <a href="{{ route('pemilik.tagihan.index') }}" class="kk-bottom-item {{ request()->routeIs('pemilik.tagihan.*') ? 'active' : '' }}">
            <i class="bi bi-receipt-cutoff"></i><span>Tagihan</span>
        </a>
        <a href="{{ route('pemilik.keluhan.index') }}" class="kk-bottom-item {{ request()->routeIs('pemilik.keluhan.*') ? 'active' : '' }} position-relative">
            <i class="bi bi-tools"></i><span>Keluhan</span>
            @if ($unreadKeluhan > 0)
                <span class="position-absolute top-0 end-0 translate-middle badge rounded-pill bg-danger" style="font-size: 0.55rem;">{{ $unreadKeluhan }}</span>
            @endif
        </a>
        <button type="button" class="kk-bottom-item" data-bs-toggle="offcanvas" data-bs-target="#mobileOwnerMenu">
            <i class="bi bi-grid-fill"></i><span>Lainnya</span>
        </button>
    </nav>

    {{-- Mobile Drawer Menu --}}
    <div class="offcanvas offcanvas-end" tabindex="-1" id="mobileOwnerMenu">
        <div class="offcanvas-header border-bottom">
            <h5 class="offcanvas-title fw-bold text-primary">Menu Pemilik</h5>
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Tutup"></button>
        </div>
        <div class="offcanvas-body d-flex flex-column gap-2">
            <a href="{{ route('pemilik.dasbor') }}" class="btn btn-light text-start btn-touch"><i class="bi bi-grid-1x2-fill me-2 text-primary"></i>Dasbor</a>
            <a href="{{ route('pemilik.kamar.index') }}" class="btn btn-light text-start btn-touch"><i class="bi bi-door-open-fill me-2 text-primary"></i>Kamar & Tarif</a>
            <a href="{{ route('pemilik.penghuni.index') }}" class="btn btn-light text-start btn-touch"><i class="bi bi-people-fill me-2 text-primary"></i>Penghuni & KTP</a>
            <a href="{{ route('pemilik.tagihan.index') }}" class="btn btn-light text-start btn-touch"><i class="bi bi-receipt-cutoff me-2 text-primary"></i>Transaksi & Tagihan</a>
            <a href="{{ route('pemilik.keluhan.index') }}" class="btn btn-light text-start btn-touch"><i class="bi bi-tools me-2 text-primary"></i>Keluhan (Logbook)</a>
            <a href="{{ route('pemilik.laporan.index') }}" class="btn btn-light text-start btn-touch"><i class="bi bi-file-earmark-bar-graph-fill me-2 text-primary"></i>Laporan Rekap</a>
            <a href="{{ route('pemilik.profil.edit') }}" class="btn btn-light text-start btn-touch"><i class="bi bi-bank2 me-2 text-primary"></i>Profil & Rekening</a>
            <a href="{{ route('password.edit') }}" class="btn btn-light text-start btn-touch"><i class="bi bi-shield-lock-fill me-2 text-primary"></i>Ubah Password</a>
            <hr>
            <form method="POST" action="{{ route('logout') }}" class="mt-auto">
                @csrf
                <button type="submit" class="btn btn-outline-danger w-100 btn-touch"><i class="bi bi-box-arrow-left me-1"></i>Keluar (Logout)</button>
            </form>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="{{ asset('js/rupiah-input.js') }}"></script>
    @stack('scripts')
</body>
</html>
