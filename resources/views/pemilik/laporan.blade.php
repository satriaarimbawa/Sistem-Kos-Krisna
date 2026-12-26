@extends('layouts.pemilik')

@section('title', 'Laporan Rekapitulasi')
@section('page_title', 'Laporan Rekapitulasi Berkala')

@section('content')
<div class="kk-card p-3 mb-4 no-print">
    <form method="GET" action="{{ route('pemilik.laporan.index') }}" class="row g-2 align-items-end">
        <div class="col-6 col-md-2">
            <label class="form-label small fw-semibold">Jenis</label>
            <select name="jenis" class="form-select form-select-sm" onchange="this.form.submit()">
                <option value="bulanan" @selected($jenis === 'bulanan')>Bulanan</option>
                <option value="tahunan" @selected($jenis === 'tahunan')>Tahunan</option>
            </select>
        </div>
        @if ($jenis === 'tahunan')
            <div class="col-6 col-md-2">
                <label class="form-label small fw-semibold">Tahun</label>
                <input type="number" name="tahun" class="form-control form-control-sm" value="{{ $tahun }}" min="2020" max="2035">
            </div>
        @else
            <div class="col-6 col-md-3">
                <label class="form-label small fw-semibold">Bulan</label>
                <input type="month" name="bulan" class="form-control form-control-sm" value="{{ $bulan }}">
            </div>
        @endif
        <div class="col-6 col-md-2">
            <label class="form-label small fw-semibold">Lokasi</label>
            <select name="lokasi" class="form-select form-select-sm">
                <option value="">Semua Lokasi</option>
                <option value="Lokasi 1" @selected($lokasi === 'Lokasi 1')>Lokasi 1</option>
                <option value="Lokasi 2" @selected($lokasi === 'Lokasi 2')>Lokasi 2</option>
            </select>
        </div>
        <div class="col-6 col-md-2">
            <button type="submit" class="btn btn-primary btn-sm w-100">Tampilkan</button>
        </div>
        <div class="col-12 col-md-3 text-md-end">
            <button type="button" onclick="window.print()" class="btn btn-outline-dark btn-sm">
                <i class="bi bi-printer"></i> Cetak / Export PDF
            </button>
        </div>
    </form>
</div>

<div class="mb-3">
    <h2 class="h5 fw-bold mb-0">Laporan Rekapitulasi — {{ $labelPeriode }} {{ $lokasi ? "({$lokasi})" : '' }}</h2>
    <div class="small text-muted">Total pemasukan dihitung dari <code>SUM(pembayaran.nominal)</code> berdasarkan tanggal bayar (tunggakan tidak dihitung ganda).</div>
</div>

{{-- Ringkasan KPI --}}
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="kk-card p-3">
            <div class="small text-muted">Total Pemasukan Kas</div>
            <div class="h4 fw-bold text-success mb-0">Rp {{ number_format($totalPemasukan, 0, ',', '.') }}</div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="kk-card p-3">
            <div class="small text-muted">Total Tunggakan Aktif</div>
            <div class="h4 fw-bold text-danger mb-0">Rp {{ number_format($totalTunggakan, 0, ',', '.') }}</div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="kk-card p-3">
            <div class="small text-muted">Total Laporan Keluhan</div>
            <div class="h4 fw-bold mb-0">{{ $keluhanList->count() }} Keluhan</div>
        </div>
    </div>
</div>

{{-- Tabel Pemasukan --}}
<div class="kk-card p-3 p-md-4 mb-4">
    <h3 class="h6 fw-bold mb-3">1. Rekapitulasi Pemasukan Pembayaran</h3>
    <div class="table-responsive">
        <table class="table table-sm align-middle mb-0">
            <thead class="table-light small">
                <tr>
                    <th>Tanggal Bayar</th>
                    <th>Kamar / Lokasi</th>
                    <th>Penghuni</th>
                    <th>Metode</th>
                    <th class="text-end">Nominal</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($pembayaranList as $b)
                    <tr>
                        <td>{{ $b->tanggal_bayar->translatedFormat('d M Y') }}</td>
                        <td>Kamar {{ $b->tagihanSewa->penempatanKamar->kamar->nomor_kamar }} ({{ $b->tagihanSewa->penempatanKamar->kamar->lokasi }})</td>
                        <td>{{ $b->tagihanSewa->penempatanKamar->penghuni->nama_lengkap }}</td>
                        <td>{{ $b->metode_pembayaran }}</td>
                        <td class="text-end fw-semibold">Rp {{ number_format((float) $b->nominal, 0, ',', '.') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted py-2">Tidak ada transaksi pembayaran pada periode ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

{{-- Tabel Keluhan --}}
<div class="kk-card p-3 p-md-4 mb-4">
    <h3 class="h6 fw-bold mb-3">2. Rekapitulasi Keluhan Fasilitas</h3>
    <div class="table-responsive">
        <table class="table table-sm align-middle mb-0">
            <thead class="table-light small">
                <tr>
                    <th>Tgl. Lapor</th>
                    <th>Kamar</th>
                    <th>Judul</th>
                    <th>Sumber</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($keluhanList as $k)
                    <tr>
                        <td>{{ $k->tanggal_lapor->translatedFormat('d M Y') }}</td>
                        <td>Kamar {{ $k->kamar->nomor_kamar }}</td>
                        <td>{{ $k->judul_keluhan }}</td>
                        <td>{{ $k->sumber_laporan }}</td>
                        <td>{{ $k->status_penanganan }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted py-2">Tidak ada keluhan pada periode ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

{{-- Tabel Keluar-Masuk Penghuni --}}
<div class="kk-card p-3 p-md-4">
    <h3 class="h6 fw-bold mb-3">3. Rekapitulasi Penghuni Masuk & Keluar</h3>
    <div class="row g-3">
        <div class="col-md-6">
            <div class="small fw-semibold text-success mb-1">Penghuni Masuk ({{ $penghuniMasuk->count() }})</div>
            <ul class="small mb-0 ps-3">
                @forelse ($penghuniMasuk as $m)
                    <li>{{ $m->tanggal_masuk->translatedFormat('d M Y') }} — Kamar {{ $m->kamar->nomor_kamar }} ({{ $m->penghuni->nama_lengkap }})</li>
                @empty
                    <li class="text-muted">Tidak ada penghuni masuk.</li>
                @endforelse
            </ul>
        </div>
        <div class="col-md-6">
            <div class="small fw-semibold text-danger mb-1">Penghuni Keluar ({{ $penghuniKeluar->count() }})</div>
            <ul class="small mb-0 ps-3">
                @forelse ($penghuniKeluar as $kl)
                    <li>{{ $kl->tanggal_keluar->translatedFormat('d M Y') }} — Kamar {{ $kl->kamar->nomor_kamar }} ({{ $kl->penghuni->nama_lengkap }})</li>
                @empty
                    <li class="text-muted">Tidak ada penghuni keluar.</li>
                @endforelse
            </ul>
        </div>
    </div>
</div>
@endsection
