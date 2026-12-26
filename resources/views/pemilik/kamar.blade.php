@extends('layouts.pemilik')

@section('title', 'Kamar & Tarif')
@section('page_title', 'Kelola Data Kamar & Tarif Dinamis')

@section('content')
@if ($errors->any())
    <div class="alert alert-danger small py-2 mb-3">
        <ul class="mb-0 ps-3">
            @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
        </ul>
    </div>
@endif

{{-- Panel Pengaturan Tarif Dinamis --}}
<div class="kk-card p-3 p-md-4 mb-4">
    <h2 class="h6 fw-bold mb-1">Pengaturan Tarif Dinamis</h2>
    <p class="text-muted small mb-3">Perubahan tarif hanya berlaku untuk tagihan baru (snapshot lama tetap aman).</p>

    <form method="POST" action="{{ route('pemilik.tarif.store') }}" class="row g-3 align-items-end">
        @csrf
        <div class="col-md-4">
            <label class="form-label small fw-semibold">Tarif Listrik / kWh</label>
            <div class="input-group">
                <span class="input-group-text">Rp</span>
                <input type="text" inputmode="numeric" name="tarif_listrik_per_kwh" class="form-control js-rupiah" value="{{ old('tarif_listrik_per_kwh', (int) ($tarifAktif?->tarif_listrik_per_kwh ?? 2500)) }}" required>
            </div>
        </div>
        <div class="col-md-4">
            <label class="form-label small fw-semibold">Biaya Tambahan &gt;2 Dewasa / Org</label>
            <div class="input-group">
                <span class="input-group-text">Rp</span>
                <input type="text" inputmode="numeric" name="biaya_tambahan_per_orang" class="form-control js-rupiah" value="{{ old('biaya_tambahan_per_orang', (int) ($tarifAktif?->biaya_tambahan_per_orang ?? 150000)) }}" required>
            </div>
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold">Berlaku Mulai</label>
            <input type="date" name="berlaku_mulai" class="form-control" value="{{ old('berlaku_mulai', now()->toDateString()) }}" required>
        </div>
        <div class="col-md-2">
            <button type="submit" class="btn btn-primary w-100 btn-touch">Simpan Tarif</button>
        </div>
    </form>
</div>

{{-- Header & Filter Kamar --}}
<div class="kk-card p-3 p-md-4">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-3">
        <h2 class="h6 fw-bold mb-0">Master Data Kamar ({{ $kamarList->total() }} Unit)</h2>
        <div class="d-flex flex-wrap align-items-center gap-2">
            <form method="GET" action="{{ route('pemilik.kamar.index') }}" class="d-flex flex-wrap gap-2">
                <select name="lokasi" class="form-select form-select-sm w-auto" style="min-width: 140px;" onchange="this.form.submit()">
                    <option value="">Semua Lokasi</option>
                    <option value="Lokasi 1" @selected(request('lokasi') === 'Lokasi 1')>Lokasi 1</option>
                    <option value="Lokasi 2" @selected(request('lokasi') === 'Lokasi 2')>Lokasi 2</option>
                </select>
                <select name="status" class="form-select form-select-sm w-auto" style="min-width: 140px;" onchange="this.form.submit()">
                    <option value="">Semua Status</option>
                    <option value="Kosong" @selected(request('status') === 'Kosong')>Kosong</option>
                    <option value="Terisi" @selected(request('status') === 'Terisi')>Terisi</option>
                </select>
            </form>
            <button type="button" class="btn btn-primary btn-sm text-nowrap" data-bs-toggle="modal" data-bs-target="#modalTambahKamar">
                <i class="bi bi-plus-lg"></i> Tambah Kamar
            </button>
        </div>
    </div>

    {{-- Desktop Table --}}
    <div class="table-responsive d-none d-md-block">
        <table class="table align-middle mb-0">
            <thead class="table-light small">
                <tr>
                    <th>Nomor Kamar</th>
                    <th>Lokasi</th>
                    <th>Tarif Sewa / Bulan</th>
                    <th>Kapasitas Maks.</th>
                    <th>Status</th>
                    <th>Penghuni Aktif</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($kamarList as $kamar)
                    <tr>
                        <td class="fw-semibold">Kamar {{ $kamar->nomor_kamar }}</td>
                        <td><span class="badge bg-light text-dark border">{{ $kamar->lokasi }}</span></td>
                        <td>Rp {{ number_format((float) $kamar->tarif_sewa, 0, ',', '.') }}</td>
                        <td>{{ $kamar->kapasitas_maks }} Dewasa</td>
                        <td>
                            <span class="badge {{ $kamar->status_kamar === 'Terisi' ? 'bg-primary' : 'bg-secondary' }}">
                                {{ $kamar->status_kamar }}
                            </span>
                        </td>
                        <td class="small text-muted">{{ $kamar->penempatanAktif?->penghuni?->nama_lengkap ?? '-' }}</td>
                        <td class="text-end">
                            <div class="d-inline-flex align-items-center justify-content-end gap-2">
                                <button type="button" class="btn btn-sm btn-outline-primary text-nowrap" data-bs-toggle="modal" data-bs-target="#modalEditKamar{{ $kamar->id }}">Ubah</button>
                                <form method="POST" action="{{ route('pemilik.kamar.destroy', $kamar) }}" class="m-0" onsubmit="return confirm('Hapus Kamar {{ $kamar->nomor_kamar }}?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger text-nowrap" @disabled($kamar->status_kamar === 'Terisi')>Hapus</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-3">Tidak ada data kamar.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Mobile Cards (390px) --}}
    <div class="d-md-none d-flex flex-column gap-2">
        @foreach ($kamarList as $kamar)
            <div class="border rounded p-3">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <span class="fw-bold">Kamar {{ $kamar->nomor_kamar }} <span class="badge bg-light text-dark border ms-1">{{ $kamar->lokasi }}</span></span>
                    <span class="badge {{ $kamar->status_kamar === 'Terisi' ? 'bg-primary' : 'bg-secondary' }}">{{ $kamar->status_kamar }}</span>
                </div>
                <div class="small text-muted mb-2">
                    Rp {{ number_format((float) $kamar->tarif_sewa, 0, ',', '.') }}/bln • Maks. {{ $kamar->kapasitas_maks }} Dewasa
                </div>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-sm btn-outline-primary flex-grow-1" data-bs-toggle="modal" data-bs-target="#modalEditKamar{{ $kamar->id }}">Ubah</button>
                    <form method="POST" action="{{ route('pemilik.kamar.destroy', $kamar) }}" onsubmit="return confirm('Hapus Kamar {{ $kamar->nomor_kamar }}?')">
                        @csrf @method('DELETE')
                        <button type="submit" class="btn btn-sm btn-outline-danger" @disabled($kamar->status_kamar === 'Terisi')>Hapus</button>
                    </form>
                </div>
            </div>
        @endforeach
    </div>

    {{-- Pagination Bootstrap 5 (Bahasa Indonesia bersih) --}}
    {{ $kamarList->onEachSide(1)->links('partials.pagination') }}
</div>

{{-- Modal Tambah Kamar --}}
<div class="modal fade" id="modalTambahKamar" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" action="{{ route('pemilik.kamar.store') }}" class="modal-content">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title h6 fw-bold">Tambah Kamar Baru</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body d-flex flex-column gap-3">
                <div>
                    <label class="form-label small fw-semibold">Nomor Kamar</label>
                    <input type="text" name="nomor_kamar" class="form-control" placeholder="Contoh: 21" required>
                </div>
                <div>
                    <label class="form-label small fw-semibold">Lokasi Bangunan</label>
                    <select name="lokasi" class="form-select" required>
                        <option value="Lokasi 1">Lokasi 1</option>
                        <option value="Lokasi 2">Lokasi 2</option>
                    </select>
                </div>
                <div>
                    <label class="form-label small fw-semibold">Tarif Sewa / Bulan</label>
                    <div class="input-group">
                        <span class="input-group-text">Rp</span>
                        <input type="text" inputmode="numeric" name="tarif_sewa" class="form-control js-rupiah" value="600000" required>
                    </div>
                </div>
                <div>
                    <label class="form-label small fw-semibold">Kapasitas Maks. (Dewasa)</label>
                    <input type="number" name="kapasitas_maks" class="form-control" min="1" value="2" required>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan Kamar</button>
            </div>
        </form>
    </div>
</div>

{{-- Modal Edit per Kamar --}}
@foreach ($kamarList as $kamar)
<div class="modal fade" id="modalEditKamar{{ $kamar->id }}" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" action="{{ route('pemilik.kamar.update', $kamar) }}" class="modal-content">
            @csrf @method('PUT')
            <div class="modal-header">
                <h5 class="modal-title h6 fw-bold">Ubah Kamar {{ $kamar->nomor_kamar }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body d-flex flex-column gap-3">
                <div>
                    <label class="form-label small fw-semibold">Nomor Kamar</label>
                    <input type="text" name="nomor_kamar" class="form-control" value="{{ $kamar->nomor_kamar }}" required>
                </div>
                <div>
                    <label class="form-label small fw-semibold">Lokasi Bangunan</label>
                    <select name="lokasi" class="form-select" required>
                        <option value="Lokasi 1" @selected($kamar->lokasi === 'Lokasi 1')>Lokasi 1</option>
                        <option value="Lokasi 2" @selected($kamar->lokasi === 'Lokasi 2')>Lokasi 2</option>
                    </select>
                </div>
                <div>
                    <label class="form-label small fw-semibold">Tarif Sewa / Bulan</label>
                    <div class="input-group">
                        <span class="input-group-text">Rp</span>
                        <input type="text" inputmode="numeric" name="tarif_sewa" class="form-control js-rupiah" value="{{ (int) $kamar->tarif_sewa }}" required>
                    </div>
                </div>
                <div>
                    <label class="form-label small fw-semibold">Kapasitas Maks. (Dewasa)</label>
                    <input type="number" name="kapasitas_maks" class="form-control" min="1" value="{{ $kamar->kapasitas_maks }}" required>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>
@endforeach
@endsection
