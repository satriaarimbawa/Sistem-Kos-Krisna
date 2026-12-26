@extends('layouts.penghuni')

@section('title', 'Keluhan Fasilitas')
@section('page_title', 'Pengajuan & Status Keluhan Fasilitas')

@section('content')
@if ($errors->any())
    <div class="alert alert-danger small py-2 mb-3">
        <ul class="mb-0 ps-3">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
    </div>
@endif

<div class="kk-card p-3 p-md-4 mb-4">
    <h2 class="h6 fw-bold mb-1">Ajukan Keluhan Kerusakan Fasilitas</h2>
    <p class="text-muted small mb-3">Laporan yang dikirim akan langsung memicu notifikasi ke dasbor Pemilik Kos (status awal: <strong>Pending</strong>).</p>

    @if (! $penempatan)
        <div class="alert alert-warning small mb-0">Anda belum memiliki kamar aktif untuk mengajukan keluhan.</div>
    @else
        <form method="POST" action="{{ route('penghuni.keluhan.store') }}" enctype="multipart/form-data">
            @csrf
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Kamar (Otomatis)</label>
                    <input type="text" class="form-control" value="Kamar {{ $penempatan->kamar->nomor_kamar }} ({{ $penempatan->kamar->lokasi }})" readonly disabled>
                </div>
                <div class="col-md-8">
                    <label for="judul_keluhan" class="form-label small fw-semibold">Judul Keluhan</label>
                    <input type="text" id="judul_keluhan" name="judul_keluhan" class="form-control" value="{{ old('judul_keluhan') }}" placeholder="Contoh: Keran kamar mandi bocor" required>
                </div>
                <div class="col-12">
                    <label for="deskripsi" class="form-label small fw-semibold">Deskripsi Kerusakan</label>
                    <textarea id="deskripsi" name="deskripsi" class="form-control" rows="3" placeholder="Jelaskan detail kerusakan fasilitas di kamar..." required>{{ old('deskripsi') }}</textarea>
                </div>
                <div class="col-12">
                    <label for="foto_bukti" class="form-label small fw-semibold">Foto Bukti Kerusakan <span class="text-danger">*</span></label>
                    <input type="file" id="foto_bukti" name="foto_bukti" class="form-control" accept="image/*" capture="environment" required>
                    <div class="form-text">Di HP bisa langsung ambil foto dari kamera belakang atau pilih dari galeri (JPG/PNG/WEBP, maks. 2 MB).</div>
                </div>
            </div>
            <button type="submit" class="btn btn-primary mt-3 btn-touch fw-semibold">
                <i class="bi bi-send"></i> Kirim Laporan Keluhan
            </button>
        </form>
    @endif
</div>

<div class="kk-card p-3 p-md-4">
    <h2 class="h6 fw-bold mb-3">Riwayat & Status Tindak Lanjut Keluhan Saya</h2>

    @if ($riwayatKeluhan->isEmpty())
        <div class="text-center text-muted py-4">Belum ada riwayat keluhan fasilitas.</div>
    @else
        <div class="d-flex flex-column gap-3">
            @foreach ($riwayatKeluhan as $k)
                @php
                    $badgeStatus = match($k->status_penanganan) {
                        'Selesai' => 'bg-success',
                        'Sedang Diproses' => 'bg-warning text-dark',
                        default => 'bg-danger',
                    };
                @endphp
                <div class="border rounded p-3">
                    <div class="d-flex flex-column flex-sm-row justify-content-between gap-2 mb-1">
                        <div class="fw-bold">{{ $k->judul_keluhan }}</div>
                        <div class="d-flex gap-1">
                            <span class="badge {{ $k->sumber_laporan === 'Sistem' ? 'bg-info text-dark' : 'bg-success' }}">{{ $k->sumber_laporan }}</span>
                            <span class="badge {{ $badgeStatus }}">{{ $k->status_penanganan }}</span>
                        </div>
                    </div>
                    <div class="small text-muted mb-2">
                        Dilaporkan: {{ $k->tanggal_lapor->translatedFormat('d M Y') }}
                        @if ($k->tanggal_selesai) • Selesai: {{ $k->tanggal_selesai->translatedFormat('d M Y') }} @endif
                    </div>
                    <div class="small">{{ $k->deskripsi }}</div>
                    @if ($k->foto_bukti)
                        <div class="mt-2 d-flex align-items-center gap-3">
                            <a href="#" data-bs-toggle="modal" data-bs-target="#modalFotoTenant{{ $k->id }}" title="Klik untuk perbesar foto">
                                <img src="{{ route('keluhan.foto', $k) }}"
                                     alt="Bukti kerusakan {{ $k->judul_keluhan }}"
                                     class="rounded-3 border shadow-sm"
                                     style="width: 120px; height: 85px; object-fit: cover; cursor: zoom-in;">
                            </a>
                            <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#modalFotoTenant{{ $k->id }}">
                                <i class="bi bi-zoom-in me-1"></i>Perbesar
                            </button>
                        </div>

                        <div class="modal fade" id="modalFotoTenant{{ $k->id }}" tabindex="-1" aria-hidden="true">
                            <div class="modal-dialog modal-dialog-centered modal-lg">
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <h5 class="modal-title h6 fw-bold">Foto Bukti — {{ $k->judul_keluhan }}</h5>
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
                            <strong>Catatan Pemilik:</strong> {{ $k->catatan_perbaikan }}
                        </div>
                    @endif
                </div>
            @endforeach
        </div>
    @endif
</div>
@endsection
