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
        <form method="POST" action="{{ route('penghuni.keluhan.store') }}">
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
