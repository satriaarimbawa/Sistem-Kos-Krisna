@php
    $penghuniModal = $t->penempatanKamar->penghuni;
    $kamarModal = $t->penempatanKamar->kamar;
    $isLunasModal = $t->status_pembayaran === 'Lunas';
    $noKwtModal = $t->kuitansi?->nomor_kuitansi ?? 'kuitansi';
    $safeFilenameModal = str_replace('/', '-', $noKwtModal).'.png';
    $captureIdModal = 'receipt-capture-'.$t->id;
    $captionWaModal = $isLunasModal
        ? "Halo {$penghuniModal->nama_lengkap}, berikut Bukti Pembayaran LUNAS Kamar {$kamarModal->nomor_kamar} ({$noKwtModal}) sebesar Rp ".number_format((float) $t->total_tagihan, 0, ',', '.').'. Terima kasih!'
        : "Halo {$penghuniModal->nama_lengkap}, berikut Kuitansi Tagihan Kamar {$kamarModal->nomor_kamar} ({$noKwtModal}). Total: Rp ".number_format((float) $t->total_tagihan, 0, ',', '.').", Jatuh Tempo: ".$t->tanggal_jatuh_tempo->translatedFormat('d F Y').". Transfer ke ".($pemilik?->nama_bank ?? '')." ".($pemilik?->no_rekening ?? '')." a.n. ".($pemilik?->atas_nama_rekening ?? '').'.';
@endphp

<div class="modal fade" id="modalKuitansi{{ $t->id }}" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title h6 fw-bold">
                    <i class="bi bi-file-image text-primary me-1"></i>
                    Pratinjau Kuitansi {{ $noKwtModal }}
                    <span class="badge ms-1 {{ $isLunasModal ? 'bg-success' : 'bg-danger' }}">
                        {{ $isLunasModal ? 'LUNAS' : 'BELUM LUNAS' }}
                    </span>
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body bg-light">
                @include('partials.receipt-card', [
                    'tagihan' => $t,
                    'pemilik' => $pemilik,
                    'captureId' => $captureIdModal,
                ])
            </div>
            <div class="modal-footer flex-column align-items-stretch gap-2">
                @if ($isOwner ?? false)
                    <button type="button" class="btn btn-success btn-touch fw-semibold"
                            onclick="bagikanKuitansiWa('{{ $captureIdModal }}', '{{ $safeFilenameModal }}', {{ \Illuminate\Support\Js::from($captionWaModal) }})">
                        <i class="bi bi-whatsapp"></i> Bagikan Gambar ke WhatsApp Penghuni
                    </button>
                @endif
                <div class="row g-2 w-100 m-0">
                    <div class="col-6 ps-0">
                        <button type="button" class="btn btn-outline-primary w-100 btn-touch"
                                onclick="unduhKuitansi('{{ $captureIdModal }}', '{{ $safeFilenameModal }}', 'png')">
                            <i class="bi bi-download"></i> Unduh PNG
                        </button>
                    </div>
                    <div class="col-6 pe-0">
                        <button type="button" class="btn btn-outline-primary w-100 btn-touch"
                                onclick="unduhKuitansi('{{ $captureIdModal }}', '{{ $safeFilenameModal }}', 'jpg')">
                            <i class="bi bi-download"></i> Unduh JPG
                        </button>
                    </div>
                </div>
                @if ($isOwner ?? false)
                    <a target="_blank" class="btn btn-outline-success btn-touch"
                       href="https://wa.me/{{ $penghuniModal->no_whatsapp }}?text={{ urlencode($captionWaModal) }}">
                        <i class="bi bi-chat-dots"></i> Buka Chat WA (Cadangan Desktop)
                    </a>
                @endif
            </div>
        </div>
    </div>
</div>
