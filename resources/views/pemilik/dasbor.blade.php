@extends('layouts.pemilik')

@section('title', 'Dasbor Pemilik')
@section('page_title', 'Dasbor Pemilik & Notifikasi')

@section('content')
{{-- Banner peringatan keluhan baru dari portal penghuni --}}
@if ($notifKeluhanBaru->isNotEmpty())
    <div class="alert alert-danger d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-2 mb-4">
        <div>
            <i class="bi bi-exclamation-triangle-fill me-1"></i>
            <strong>{{ $notifKeluhanBaru->count() }} Laporan Keluhan Baru Masuk dari Sistem:</strong>
            {{ $notifKeluhanBaru->map(fn ($n) => 'Kamar '.($n->keluhan?->kamar?->nomor_kamar ?? '-').' ('.($n->keluhan?->judul_keluhan ?? '-').')')->implode(', ') }}
        </div>
        <a href="{{ route('pemilik.keluhan.index') }}" class="btn btn-sm btn-danger text-nowrap">Buka Logbook</a>
    </div>
@endif

{{-- 4 KPI Cards --}}
<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3">
        <div class="kk-card p-3 h-100">
            <div class="text-muted small mb-1">Total Kamar Terdata</div>
            <div class="h4 fw-bold mb-1">{{ $totalKamar }} Unit</div>
            <div class="small text-secondary">{{ $kamarTerisi }} Terisi • {{ $kamarKosong }} Kosong</div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="kk-card p-3 h-100">
            <div class="text-muted small mb-1">Tagihan Belum Lunas</div>
            <div class="h4 fw-bold mb-1 text-warning">{{ $jumlahBelumLunas }} Tagihan</div>
            @if ($jumlahLewatJatuhTempo > 0)
                <span class="badge bg-danger">{{ $jumlahLewatJatuhTempo }} Lewat Jatuh Tempo</span>
            @else
                <div class="small text-success">Tidak ada lewat tempo</div>
            @endif
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="kk-card p-3 h-100">
            <div class="text-muted small mb-1">Pemasukan Bulan Ini</div>
            <div class="h4 fw-bold mb-1 text-success">Rp {{ number_format((float) $pemasukanBulanIni, 0, ',', '.') }}</div>
            <div class="small text-muted">Basis tanggal bayar</div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="kk-card p-3 h-100">
            <div class="text-muted small mb-1">Keluhan Aktif</div>
            <div class="h4 fw-bold mb-1 {{ $keluhanAktif > 0 ? 'text-danger' : 'text-success' }}">{{ $keluhanAktif }} Laporan</div>
            <div class="small text-muted">Pending / Sedang Diproses</div>
        </div>
    </div>
</div>

{{-- Akses Cepat (sangat membantu di mobile 390px) --}}
<div class="kk-card p-3 mb-4">
    <div class="small fw-semibold text-muted mb-2">Akses Cepat</div>
    <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('pemilik.tagihan.index') }}" class="btn btn-primary btn-sm btn-touch">
            <i class="bi bi-receipt"></i> + Buat Tagihan & Kuitansi
        </a>
        <a href="{{ route('pemilik.penghuni.index') }}" class="btn btn-outline-primary btn-sm btn-touch">
            <i class="bi bi-person-plus"></i> + Tambah Penghuni Baru
        </a>
        <a href="{{ route('pemilik.keluhan.index') }}" class="btn btn-outline-secondary btn-sm btn-touch">
            <i class="bi bi-whatsapp"></i> + Catat Keluhan WA
        </a>
    </div>
</div>

{{-- Daftar Tagihan Belum Lunas --}}
<div class="kk-card p-3 p-md-4">
    <div class="d-flex align-items-center justify-content-between mb-3">
        <h2 class="h6 fw-bold mb-0">Tagihan Belum Lunas Terbaru</h2>
        <a href="{{ route('pemilik.tagihan.index', ['status' => 'Belum Lunas']) }}" class="small text-decoration-none">Lihat Semua</a>
    </div>

    @if ($tagihanBelumLunas->isEmpty())
        <div class="text-center text-muted py-4">
            <i class="bi bi-check-circle fs-2 text-success d-block mb-1"></i>
            Semua tagihan saat ini sudah lunas.
        </div>
    @else
        {{-- Desktop Table --}}
        <div class="table-responsive d-none d-md-block">
            <table class="table align-middle mb-0">
                <thead class="table-light small">
                    <tr>
                        <th>Kamar / Penghuni</th>
                        <th>Jatuh Tempo</th>
                        <th>Total Tagihan</th>
                        <th>Sudah Dibayar</th>
                        <th>Sisa</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($tagihanBelumLunas as $t)
                        <tr>
                            <td>
                                <div class="fw-semibold">Kamar {{ $t->penempatanKamar->kamar->nomor_kamar }}</div>
                                <div class="small text-muted">{{ $t->penempatanKamar->penghuni->nama_lengkap }}</div>
                            </td>
                            <td>
                                <div>{{ $t->tanggal_jatuh_tempo->translatedFormat('d M Y') }}</div>
                                @if ($t->isLewatJatuhTempo())
                                    <span class="badge bg-danger">Lewat Jatuh Tempo</span>
                                @endif
                            </td>
                            <td>Rp {{ number_format((float) $t->total_tagihan, 0, ',', '.') }}</td>
                            <td class="text-success">Rp {{ number_format((float) $t->jumlah_bayar, 0, ',', '.') }}</td>
                            <td class="fw-semibold text-danger">Rp {{ number_format((float) $t->sisa_tagihan, 0, ',', '.') }}</td>
                            <td><span class="badge bg-warning text-dark">{{ $t->status_pembayaran }}</span></td>
                            <td>
                                <a href="{{ route('pemilik.tagihan.kuitansi', $t) }}" class="btn btn-sm btn-outline-primary">Kuitansi</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{-- Mobile Cards (390px) --}}
        <div class="d-md-none d-flex flex-column gap-2">
            @foreach ($tagihanBelumLunas as $t)
                <div class="border rounded p-3">
                    <div class="d-flex justify-content-between align-items-start mb-1">
                        <div>
                            <div class="fw-semibold">Kamar {{ $t->penempatanKamar->kamar->nomor_kamar }}</div>
                            <div class="small text-muted">{{ $t->penempatanKamar->penghuni->nama_lengkap }}</div>
                        </div>
                        @if ($t->isLewatJatuhTempo())
                            <span class="badge bg-danger">Lewat Tempo</span>
                        @else
                            <span class="badge bg-warning text-dark">Belum Lunas</span>
                        @endif
                    </div>
                    <div class="small text-muted mb-2">Jatuh tempo: {{ $t->tanggal_jatuh_tempo->translatedFormat('d M Y') }}</div>
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="fw-bold text-danger">Sisa Rp {{ number_format((float) $t->sisa_tagihan, 0, ',', '.') }}</span>
                        <a href="{{ route('pemilik.tagihan.kuitansi', $t) }}" class="btn btn-sm btn-outline-primary">Kuitansi</a>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>
@endsection
