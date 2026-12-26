@extends('layouts.pemilik')

@section('title', 'Maintenance Logbook Keluhan')
@section('page_title', 'Maintenance Logbook Keluhan Fasilitas')

@section('content')
@if ($errors->any())
    <div class="alert alert-danger small py-2 mb-3">
        <ul class="mb-0 ps-3">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
    </div>
@endif

<div class="kk-card p-3 p-md-4">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-3">
        <h2 class="h6 fw-bold mb-0">Riwayat Keluhan Fasilitas (Sistem & WhatsApp)</h2>
        <div class="d-flex flex-wrap align-items-center gap-2">
            <form method="GET" action="{{ route('pemilik.keluhan.index') }}" class="d-flex flex-wrap gap-2">
                <select name="status" class="form-select form-select-sm w-auto" style="min-width: 140px;" onchange="this.form.submit()">
                    <option value="">Semua Status</option>
                    <option value="Pending" @selected(request('status') === 'Pending')>Pending</option>
                    <option value="Sedang Diproses" @selected(request('status') === 'Sedang Diproses')>Sedang Diproses</option>
                    <option value="Selesai" @selected(request('status') === 'Selesai')>Selesai</option>
                </select>
                <select name="sumber" class="form-select form-select-sm w-auto" style="min-width: 140px;" onchange="this.form.submit()">
                    <option value="">Semua Sumber</option>
                    <option value="Sistem" @selected(request('sumber') === 'Sistem')>Sistem</option>
                    <option value="WhatsApp" @selected(request('sumber') === 'WhatsApp')>WhatsApp</option>
                </select>
            </form>
            <button type="button" class="btn btn-success btn-sm text-nowrap" data-bs-toggle="modal" data-bs-target="#modalKeluhanWa">
                <i class="bi bi-whatsapp me-1"></i>Catat Keluhan WA
            </button>
        </div>
    </div>

    <div class="d-flex flex-column gap-3">
        @forelse ($keluhanList as $k)
            @php
                $badgeStatus = match($k->status_penanganan) {
                    'Selesai' => 'bg-success',
                    'Sedang Diproses' => 'bg-warning text-dark',
                    default => 'bg-danger',
                };
            @endphp
            <div id="keluhan-{{ $k->id }}" class="border rounded-3 p-3 bg-white">
                <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-2">
                    <div>
                        <div class="fw-bold">
                            Kamar {{ $k->kamar->nomor_kamar }} — {{ $k->judul_keluhan }}
                            <span class="badge {{ $k->sumber_laporan === 'Sistem' ? 'bg-info text-dark' : 'bg-success' }} ms-1">{{ $k->sumber_laporan }}</span>
                            <span class="badge {{ $badgeStatus }} ms-1">{{ $k->status_penanganan }}</span>
                        </div>
                        <div class="small text-muted">
                            Tgl. Lapor: {{ $k->tanggal_lapor->translatedFormat('d M Y') }}
                            @if ($k->tanggal_selesai) • Selesai: {{ $k->tanggal_selesai->translatedFormat('d M Y') }} @endif
                        </div>
                    </div>
                    <button type="button" class="btn btn-sm btn-outline-primary text-nowrap flex-shrink-0" data-bs-toggle="modal" data-bs-target="#modalUpdateKeluhan{{ $k->id }}">
                        Perbarui Status
                    </button>
                </div>
                <div class="small mb-1">{{ $k->deskripsi }}</div>
                @if ($k->foto_bukti)
                    <div class="mt-2 d-flex align-items-center gap-3">
                        <a href="#" data-bs-toggle="modal" data-bs-target="#modalFotoKeluhan{{ $k->id }}" class="d-inline-block text-decoration-none" title="Klik untuk perbesar foto">
                            <img src="{{ route('keluhan.foto', $k) }}"
                                 alt="Bukti kerusakan {{ $k->judul_keluhan }}"
                                 class="rounded-3 border shadow-sm"
                                 style="width: 140px; height: 100px; object-fit: cover; cursor: zoom-in;">
                        </a>
                        <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#modalFotoKeluhan{{ $k->id }}">
                            <i class="bi bi-zoom-in me-1"></i>Perbesar Foto
                        </button>
                    </div>

                    {{-- Modal Lightbox Foto Bukti Kerusakan --}}
                    <div class="modal fade" id="modalFotoKeluhan{{ $k->id }}" tabindex="-1" aria-hidden="true">
                        <div class="modal-dialog modal-dialog-centered modal-lg">
                            <div class="modal-content">
                                <div class="modal-header">
                                    <h5 class="modal-title h6 fw-bold">Foto Bukti — Kamar {{ $k->kamar->nomor_kamar }} ({{ $k->judul_keluhan }})</h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                                </div>
                                <div class="modal-body text-center bg-light">
                                    <img src="{{ route('keluhan.foto', $k) }}" alt="Bukti kerusakan {{ $k->judul_keluhan }}" class="img-fluid rounded">
                                </div>
                            </div>
                        </div>
                    </div>
                @endif
                @if ($k->catatan_perbaikan)
                    <div class="small text-success bg-light rounded p-2 mt-2">
                        <strong>Catatan Perbaikan:</strong> {{ $k->catatan_perbaikan }}
                    </div>
                @endif
            </div>

            <div class="modal fade" id="modalUpdateKeluhan{{ $k->id }}" tabindex="-1">
                <div class="modal-dialog">
                    <form method="POST" action="{{ route('pemilik.keluhan.status', $k) }}" class="modal-content">
                        @csrf @method('PUT')
                        <div class="modal-header">
                            <h5 class="modal-title h6 fw-bold">Perbarui Status Keluhan</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body d-flex flex-column gap-3">
                            <div>
                                <label class="form-label small fw-semibold">Status Penanganan</label>
                                <select name="status_penanganan" class="form-select" required>
                                    <option value="Pending" @selected($k->status_penanganan === 'Pending')>Pending</option>
                                    <option value="Sedang Diproses" @selected($k->status_penanganan === 'Sedang Diproses')>Sedang Diproses</option>
                                    <option value="Selesai" @selected($k->status_penanganan === 'Selesai')>Selesai</option>
                                </select>
                            </div>
                            <div>
                                <label class="form-label small fw-semibold">Tanggal Selesai (Opsional)</label>
                                <input type="date" name="tanggal_selesai" class="form-control" value="{{ $k->tanggal_selesai?->toDateString() }}">
                            </div>
                            <div>
                                <label class="form-label small fw-semibold">Catatan Perbaikan</label>
                                <textarea name="catatan_perbaikan" class="form-control" rows="3" placeholder="Tindakan yang sudah dilakukan...">{{ $k->catatan_perbaikan }}</textarea>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                            <button type="submit" class="btn btn-primary">Simpan Status</button>
                        </div>
                    </form>
                </div>
            </div>
        @empty
            <div class="text-center text-muted py-4">Belum ada data keluhan pada filter ini.</div>
        @endforelse
    </div>
</div>

{{-- Modal Input Rekap Keluhan dari WhatsApp --}}
<div class="modal fade" id="modalKeluhanWa" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" action="{{ route('pemilik.keluhan.whatsapp') }}" enctype="multipart/form-data" class="modal-content">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title h6 fw-bold">Catat Keluhan dari WhatsApp</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body d-flex flex-column gap-3">
                <div>
                    <label class="form-label small fw-semibold">Kamar</label>
                    <select name="kamar_id" class="form-select" required>
                        @foreach ($kamarList as $km)
                            <option value="{{ $km->id }}">Kamar {{ $km->nomor_kamar }} ({{ $km->lokasi }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="form-label small fw-semibold">Tanggal Lapor</label>
                    <input type="date" name="tanggal_lapor" class="form-control" value="{{ now()->toDateString() }}" required>
                </div>
                <div>
                    <label class="form-label small fw-semibold">Judul Keluhan</label>
                    <input type="text" name="judul_keluhan" class="form-control" placeholder="Contoh: Lampu kamar mandi mati" required>
                </div>
                <div>
                    <label class="form-label small fw-semibold">Deskripsi Kerusakan</label>
                    <textarea name="deskripsi" class="form-control" rows="3" required></textarea>
                </div>
                <div>
                    <label class="form-label small fw-semibold">Foto Bukti Kerusakan (Opsional)</label>
                    <input type="file" name="foto_bukti" class="form-control" accept="image/*" capture="environment">
                    <div class="form-text">Bisa foto langsung atau unggah dari galeri (maks. 2 MB).</div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-success">Simpan Keluhan</button>
            </div>
        </form>
    </div>
</div>
@endsection
