@extends('layouts.pemilik')

@section('title', 'Dasbor Pemilik')
@section('page_title', 'Dasbor Pemilik & Notifikasi')

@section('content')
{{-- Greeting Header --}}
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-4">
    <div>
        <h2 class="h4 fw-bold mb-1">Halo, {{ auth()->user()->pemilik?->nama_pemilik ?? auth()->user()->username }}</h2>
        <div class="text-muted small">Ringkasan operasional Kos Krisna Denpasar • {{ now()->translatedFormat('l, d F Y') }}</div>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('pemilik.tagihan.index') }}" class="btn btn-primary btn-sm btn-touch px-3">
            <i class="bi bi-plus-circle"></i> Buat Tagihan
        </a>
        <a href="{{ route('pemilik.penghuni.index') }}" class="btn btn-outline-primary btn-sm btn-touch px-3">
            <i class="bi bi-person-plus"></i> Penghuni Baru
        </a>
        <a href="{{ route('pemilik.keluhan.index') }}" class="btn btn-outline-secondary btn-sm btn-touch px-3">
            <i class="bi bi-whatsapp text-success"></i> Catat WA
        </a>
    </div>
</div>

{{-- Banner peringatan keluhan baru dari portal penghuni --}}
@if ($notifKeluhanBaru->isNotEmpty())
    <div class="kk-card border-danger-subtle bg-danger bg-opacity-10 p-3 d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-2 mb-4">
        <div class="d-flex align-items-start gap-2 text-danger-emphasis">
            <i class="bi bi-bell-fill text-danger fs-5"></i>
            <div>
                <div class="fw-bold small">{{ $notifKeluhanBaru->count() }} Keluhan Baru Masuk dari Sistem</div>
                <div class="small">
                    {{ $notifKeluhanBaru->map(fn ($n) => 'Kamar '.($n->keluhan?->kamar?->nomor_kamar ?? '-').' ('.($n->keluhan?->judul_keluhan ?? '-').')')->implode(' · ') }}
                </div>
            </div>
        </div>
        <a href="{{ route('pemilik.keluhan.index') }}" class="btn btn-sm btn-danger text-nowrap px-3">Buka Logbook</a>
    </div>
@endif

{{-- 4 KPI Cards dengan Icon Tile & tinggi sejajar --}}
<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3">
        <div class="kk-card kk-kpi-card p-3 p-md-4 h-100 d-flex flex-column">
            <div class="d-flex justify-content-between align-items-start mb-3">
                <span class="kk-kpi-icon kk-kpi-teal"><i class="bi bi-door-open-fill"></i></span>
                <span class="badge rounded-pill bg-light text-secondary border text-nowrap">{{ $kamarKosong }} Kosong</span>
            </div>
            <div class="text-muted small fw-medium mb-1">Total Kamar</div>
            <div class="h4 fw-bold mb-0 text-nowrap">{{ $totalKamar }} <span class="fs-6 fw-normal text-muted">Unit</span></div>
            <div class="small text-muted mt-auto pt-1">{{ $kamarTerisi }} kamar sedang terisi</div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="kk-card kk-kpi-card p-3 p-md-4 h-100 d-flex flex-column">
            <div class="d-flex justify-content-between align-items-start mb-3">
                <span class="kk-kpi-icon kk-kpi-amber"><i class="bi bi-hourglass-split"></i></span>
                @if ($jumlahLewatJatuhTempo > 0)
                    <span class="badge rounded-pill bg-danger text-nowrap">{{ $jumlahLewatJatuhTempo }} Lewat</span>
                @else
                    <span class="badge rounded-pill bg-success-subtle text-success text-nowrap">Aman</span>
                @endif
            </div>
            <div class="text-muted small fw-medium mb-1">Belum Lunas</div>
            <div class="h4 fw-bold mb-0 text-nowrap">{{ $jumlahBelumLunas }} <span class="fs-6 fw-normal text-muted">Tagihan</span></div>
            <div class="small text-muted mt-auto pt-1">
                {{ $jumlahLewatJatuhTempo > 0 ? "{$jumlahLewatJatuhTempo} melewati jatuh tempo" : 'Semua dalam tempo' }}
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="kk-card kk-kpi-card p-3 p-md-4 h-100 d-flex flex-column">
            <div class="d-flex justify-content-between align-items-start mb-3">
                <span class="kk-kpi-icon kk-kpi-emerald"><i class="bi bi-wallet2"></i></span>
                <span class="badge rounded-pill bg-success-subtle text-success text-nowrap">{{ now()->translatedFormat('M') }}</span>
            </div>
            <div class="text-muted small fw-medium mb-1">Pemasukan Bulan Ini</div>
            <div class="h5 h4-xl fw-bold text-success mb-0 text-nowrap" style="font-size: clamp(1rem, 3.8vw, 1.35rem);">Rp {{ number_format((float) $pemasukanBulanIni, 0, ',', '.') }}</div>
            <div class="small text-muted mt-auto pt-1">Basis tanggal bayar</div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="kk-card kk-kpi-card p-3 p-md-4 h-100 d-flex flex-column">
            <div class="d-flex justify-content-between align-items-start mb-3">
                <span class="kk-kpi-icon kk-kpi-rose"><i class="bi bi-tools"></i></span>
                <span class="badge rounded-pill text-nowrap {{ $keluhanAktif > 0 ? 'bg-danger-subtle text-danger' : 'bg-success-subtle text-success' }}">
                    {{ $keluhanAktif > 0 ? 'Perlu Cek' : 'Beres' }}
                </span>
            </div>
            <div class="text-muted small fw-medium mb-1">Keluhan Aktif</div>
            <div class="h4 fw-bold mb-0 text-nowrap">{{ $keluhanAktif }} <span class="fs-6 fw-normal text-muted">Laporan</span></div>
            <div class="small text-muted mt-auto pt-1">Pending & Diproses</div>
        </div>
    </div>
</div>

{{-- Daftar Tagihan Belum Lunas --}}
<div class="kk-card p-3 p-md-4">
    <div class="d-flex align-items-center justify-content-between gap-2 mb-3">
        <div>
            <h2 class="h6 fw-bold mb-0">Tagihan Belum Lunas Terbaru</h2>
            <div class="small text-muted">Menampilkan maksimal 5 data per halaman agar ringkas.</div>
        </div>
        <a href="{{ route('pemilik.tagihan.index', ['status' => 'Belum Lunas']) }}" class="btn btn-sm btn-outline-primary text-nowrap flex-shrink-0">
            Lihat Semua
        </a>
    </div>

    @if ($tagihanBelumLunas->isEmpty())
        <div class="text-center text-muted py-5">
            <i class="bi bi-check-circle-fill fs-1 text-success d-block mb-2"></i>
            <div class="fw-semibold">Semua tagihan saat ini sudah lunas!</div>
        </div>
    @else
        {{-- Desktop Table --}}
        <div class="table-responsive d-none d-md-block">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Kamar / Penghuni</th>
                        <th>Jatuh Tempo</th>
                        <th>Total</th>
                        <th>Dibayar</th>
                        <th>Sisa</th>
                        <th>Status</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($tagihanBelumLunas as $t)
                        <tr>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <span class="badge bg-light text-dark border fw-bold px-2 py-2">{{ $t->penempatanKamar->kamar->nomor_kamar }}</span>
                                    <div>
                                        <div class="fw-semibold">{{ $t->penempatanKamar->penghuni->nama_lengkap }}</div>
                                        <div class="small text-muted">{{ $t->penempatanKamar->kamar->lokasi }}</div>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div class="small fw-medium">{{ $t->tanggal_jatuh_tempo->translatedFormat('d M Y') }}</div>
                                @if ($t->isLewatJatuhTempo())
                                    <span class="badge rounded-pill bg-danger">Lewat Jatuh Tempo</span>
                                @endif
                            </td>
                            <td class="small">Rp {{ number_format((float) $t->total_tagihan, 0, ',', '.') }}</td>
                            <td class="small text-success">Rp {{ number_format((float) $t->jumlah_bayar, 0, ',', '.') }}</td>
                            <td class="fw-bold text-danger">Rp {{ number_format((float) $t->sisa_tagihan, 0, ',', '.') }}</td>
                            <td><span class="badge rounded-pill bg-warning-subtle text-warning-emphasis border border-warning-subtle">{{ $t->status_pembayaran }}</span></td>
                            <td class="text-end">
                                <button type="button" class="btn btn-sm btn-outline-primary text-nowrap" data-bs-toggle="modal" data-bs-target="#modalKuitansi{{ $t->id }}">
                                    <i class="bi bi-file-image me-1"></i>Kuitansi
                                </button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{-- Mobile Cards (390px) --}}
        <div class="d-md-none d-flex flex-column gap-2">
            @foreach ($tagihanBelumLunas as $t)
                <div class="border rounded-3 p-3 bg-white">
                    <div class="d-flex justify-content-between align-items-start mb-1">
                        <div>
                            <div class="fw-bold">Kamar {{ $t->penempatanKamar->kamar->nomor_kamar }} <span class="badge bg-light text-dark border ms-1">{{ $t->penempatanKamar->kamar->lokasi }}</span></div>
                            <div class="small text-muted">{{ $t->penempatanKamar->penghuni->nama_lengkap }}</div>
                        </div>
                        @if ($t->isLewatJatuhTempo())
                            <span class="badge rounded-pill bg-danger">Lewat Tempo</span>
                        @else
                            <span class="badge rounded-pill bg-warning-subtle text-warning-emphasis">Belum Lunas</span>
                        @endif
                    </div>
                    <div class="small text-muted mb-2">Jatuh tempo: {{ $t->tanggal_jatuh_tempo->translatedFormat('d M Y') }}</div>
                    <div class="d-flex justify-content-between align-items-center pt-2 border-top">
                        <span class="fw-bold text-danger">Sisa Rp {{ number_format((float) $t->sisa_tagihan, 0, ',', '.') }}</span>
                        <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#modalKuitansi{{ $t->id }}">Kuitansi</button>
                    </div>
                </div>
            @endforeach
        </div>

        @foreach ($tagihanBelumLunas as $t)
            @include('partials.receipt-modal', ['t' => $t, 'pemilik' => $pemilik, 'isOwner' => true])
        @endforeach
        {{-- Pagination Bootstrap 5 (Bahasa Indonesia bersih) --}}
        {{ $tagihanBelumLunas->onEachSide(1)->links('partials.pagination') }}
    @endif
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/html2canvas@1.4.1/dist/html2canvas.min.js"></script>
<script src="{{ asset('js/receipt-export.js') }}"></script>
@endpush
