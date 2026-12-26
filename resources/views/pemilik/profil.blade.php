@extends('layouts.pemilik')

@section('title', 'Profil & Rekening')
@section('page_title', 'Profil Pemilik & Rekening Kuitansi')

@section('content')
<div class="row justify-content-center">
    <div class="col-12 col-lg-8">
        <div class="kk-card p-4">
            <h2 class="h6 fw-bold mb-1">Informasi Profil Pemilik & Rekening Kuitansi</h2>
            <p class="text-muted small mb-4">Nomor rekening bank dan nomor WhatsApp di bawah ditampilkan otomatis pada cetakan kuitansi tagihan digital (PNG/JPG).</p>

            @if ($errors->any())
                <div class="alert alert-danger small py-2">
                    <ul class="mb-0 ps-3">
                        @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('pemilik.profil.update') }}">
                @csrf
                @method('PUT')

                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="nama_pemilik" class="form-label small fw-semibold">Nama Pemilik Kos</label>
                        <input type="text" id="nama_pemilik" name="nama_pemilik" class="form-control" value="{{ old('nama_pemilik', $pemilik?->nama_pemilik) }}" required>
                    </div>
                    <div class="col-md-6">
                        <label for="no_whatsapp" class="form-label small fw-semibold">Nomor WhatsApp Aktif</label>
                        <input type="text" id="no_whatsapp" name="no_whatsapp" class="form-control" value="{{ old('no_whatsapp', $pemilik?->no_whatsapp) }}" placeholder="6281234567890" required>
                        <div class="form-text">Otomatis dinormalisasi ke awalan <code>62</code>.</div>
                    </div>
                    <div class="col-md-4">
                        <label for="nama_bank" class="form-label small fw-semibold">Nama Bank</label>
                        <input type="text" id="nama_bank" name="nama_bank" class="form-control" value="{{ old('nama_bank', $pemilik?->nama_bank) }}" placeholder="Bank BCA" required>
                    </div>
                    <div class="col-md-4">
                        <label for="no_rekening" class="form-label small fw-semibold">Nomor Rekening</label>
                        <input type="text" id="no_rekening" name="no_rekening" class="form-control" value="{{ old('no_rekening', $pemilik?->no_rekening) }}" required>
                    </div>
                    <div class="col-md-4">
                        <label for="atas_nama_rekening" class="form-label small fw-semibold">Atas Nama Rekening</label>
                        <input type="text" id="atas_nama_rekening" name="atas_nama_rekening" class="form-control" value="{{ old('atas_nama_rekening', $pemilik?->atas_nama_rekening) }}" required>
                    </div>
                    <div class="col-12">
                        <label for="alamat_kos" class="form-label small fw-semibold">Alamat Kos (Header Kuitansi)</label>
                        <input type="text" id="alamat_kos" name="alamat_kos" class="form-control" value="{{ old('alamat_kos', $pemilik?->alamat_kos) }}" required>
                    </div>
                </div>

                <div class="mt-4 d-flex flex-wrap gap-2">
                    <button type="submit" class="btn btn-primary btn-touch fw-semibold">
                        <i class="bi bi-save"></i> Simpan Profil & Rekening
                    </button>
                    <a href="{{ route('password.edit') }}" class="btn btn-outline-secondary btn-touch">
                        <i class="bi bi-shield-lock"></i> Ubah Password
                    </a>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
