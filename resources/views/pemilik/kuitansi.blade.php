@extends('layouts.receipt')

@section('title', 'Pratinjau Kuitansi & Kirim WA')

@section('content')
@php
    $penghuni = $tagihan->penempatanKamar->penghuni;
    $kamar = $tagihan->penempatanKamar->kamar;
    $isLunas = $tagihan->status_pembayaran === 'Lunas';
    $noKwt = $tagihan->kuitansi?->nomor_kuitansi ?? 'kuitansi';
    $safeFilename = str_replace('/', '-', $noKwt).'.png';
    $captionWa = $isLunas
        ? "Halo {$penghuni->nama_lengkap}, berikut Bukti Pembayaran LUNAS Kamar {$kamar->nomor_kamar} ({$noKwt}) sebesar Rp ".number_format((float) $tagihan->total_tagihan, 0, ',', '.').'. Terima kasih!'
        : "Halo {$penghuni->nama_lengkap}, berikut Kuitansi Tagihan Kamar {$kamar->nomor_kamar} ({$noKwt}). Total: Rp ".number_format((float) $tagihan->total_tagihan, 0, ',', '.').", Jatuh Tempo: ".$tagihan->tanggal_jatuh_tempo->translatedFormat('d F Y').". Transfer ke ".($pemilik?->nama_bank ?? '')." ".($pemilik?->no_rekening ?? '')." a.n. ".($pemilik?->atas_nama_rekening ?? '').'.';
@endphp

<div class="d-flex justify-content-between align-items-center mb-3 no-print">
    <a href="{{ route('pemilik.tagihan.index') }}" class="btn btn-sm btn-outline-secondary">
        <i class="bi bi-arrow-left"></i> Kembali ke Tagihan
    </a>
    <span class="badge {{ $isLunas ? 'bg-success' : 'bg-danger' }}">{{ $isLunas ? 'Tahap 2: Bukti Lunas' : 'Tahap 1: Tagihan' }}</span>
</div>

@include('partials.flash')
@include('partials.receipt-card')

<div class="kk-card p-3 mt-3 no-print">
    <div class="d-grid gap-2">
        <button type="button" id="btnShareWa" class="btn btn-success btn-touch fw-semibold">
            <i class="bi bi-whatsapp"></i> Bagikan Gambar ke WhatsApp Penghuni
        </button>
        <div class="row g-2">
            <div class="col-6">
                <button type="button" id="btnDownloadPng" class="btn btn-outline-primary w-100 btn-touch">
                    <i class="bi bi-download"></i> Unduh PNG
                </button>
            </div>
            <div class="col-6">
                <button type="button" id="btnDownloadJpg" class="btn btn-outline-primary w-100 btn-touch">
                    <i class="bi bi-download"></i> Unduh JPG
                </button>
            </div>
        </div>
        <a target="_blank" class="btn btn-outline-success btn-touch"
           href="https://wa.me/{{ $penghuni->no_whatsapp }}?text={{ urlencode($captionWa) }}">
            <i class="bi bi-chat-dots"></i> Buka Chat WA (Cadangan Desktop)
        </a>
    </div>
    <div class="form-text text-center mt-2">
        Di HP, tombol <strong>Bagikan Gambar</strong> memakai Web Share API gratis. Di laptop, unduh gambar lalu lampirkan di tab WhatsApp.
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/html2canvas@1.4.1/dist/html2canvas.min.js"></script>
<script>
    const receiptFilename = @json($safeFilename);
    const shareCaption = @json($captionWa);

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
        const canvas = await renderCanvas();
        downloadCanvas(canvas, 'image/png', 'png');
    });

    document.getElementById('btnDownloadJpg')?.addEventListener('click', async () => {
        const canvas = await renderCanvas();
        downloadCanvas(canvas, 'image/jpeg', 'jpg');
    });

    document.getElementById('btnShareWa')?.addEventListener('click', async () => {
        const canvas = await renderCanvas();
        canvas.toBlob(async (blob) => {
            if (!blob) return;
            const file = new File([blob], receiptFilename, { type: 'image/png' });
            if (navigator.canShare && navigator.canShare({ files: [file] })) {
                try {
                    await navigator.share({ files: [file], title: receiptFilename, text: shareCaption });
                    return;
                } catch (e) {
                    // User membatalkan share atau browser menolak.
                }
            }
            downloadCanvas(canvas, 'image/png', 'png');
            alert('Perangkat/browser ini tidak mendukung lampiran file langsung. Gambar sudah diunduh — silakan lampirkan lewat tombol "Buka Chat WA".');
        }, 'image/png');
    });
</script>
@endpush
