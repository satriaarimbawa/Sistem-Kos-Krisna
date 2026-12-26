@extends('layouts.receipt')

@section('title', 'Unduh Kuitansi Digital')

@section('content')
@php
    $noKwt = $tagihan->kuitansi?->nomor_kuitansi ?? 'kuitansi';
    $safeFilename = str_replace('/', '-', $noKwt).'.png';
@endphp

<div class="d-flex justify-content-between align-items-center mb-3 no-print">
    <a href="{{ route('penghuni.kuitansi.index') }}" class="btn btn-sm btn-outline-secondary">
        <i class="bi bi-arrow-left"></i> Kembali ke Arsip
    </a>
    <span class="badge {{ $tagihan->status_pembayaran === 'Lunas' ? 'bg-success' : 'bg-danger' }}">
        {{ $tagihan->status_pembayaran }}
    </span>
</div>

@include('partials.receipt-card')

<div class="kk-card p-3 mt-3 no-print">
    <div class="row g-2">
        <div class="col-6">
            <button type="button" id="btnDownloadPng" class="btn btn-primary w-100 btn-touch fw-semibold">
                <i class="bi bi-download"></i> Unduh PNG
            </button>
        </div>
        <div class="col-6">
            <button type="button" id="btnDownloadJpg" class="btn btn-outline-primary w-100 btn-touch fw-semibold">
                <i class="bi bi-download"></i> Unduh JPG
            </button>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/html2canvas@1.4.1/dist/html2canvas.min.js"></script>
<script>
    const receiptFilename = @json($safeFilename);

    async function renderCanvas() {
        await document.fonts.ready;
        const target = document.getElementById('receipt-capture');
        return html2canvas(target, { scale: 2, backgroundColor: '#ffffff', useCORS: true });
    }

    function downloadCanvas(canvas, mime, ext) {
        const link = document.createElement('a');
        link.download = receiptFilename.replace(/\.png$/, '.' + ext);
        link.href = canvas.toDataURL(mime, 0.95);
        link.click();
    }

    document.getElementById('btnDownloadPng')?.addEventListener('click', async () => {
        downloadCanvas(await renderCanvas(), 'image/png', 'png');
    });

    document.getElementById('btnDownloadJpg')?.addEventListener('click', async () => {
        downloadCanvas(await renderCanvas(), 'image/jpeg', 'jpg');
    });
</script>
@endpush
