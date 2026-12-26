@php
    $isLunas = $tagihan->status_pembayaran === 'Lunas';
    $penempatan = $tagihan->penempatanKamar;
    $kamar = $penempatan->kamar;
    $penghuni = $penempatan->penghuni;
    $kuitansi = $tagihan->kuitansi;
    $captureId = $captureId ?? 'receipt-capture';
@endphp

<div class="kk-receipt-stage">
    <div id="{{ $captureId }}" class="kk-receipt-card">
        {{-- Header Kuitansi --}}
        <div class="d-flex justify-content-between align-items-start pb-3 border-bottom border-2">
            <div>
                <div class="fw-bold fs-5 text-primary">KOS KRISNA DENPASAR</div>
                <div class="small text-muted">{{ $pemilik?->alamat_kos ?? 'Jl. Tegal Dukuh III No.25, Padangsambian Kaja, Denpasar Barat' }}</div>
            </div>
            <span class="badge fs-6 {{ $isLunas ? 'bg-success' : 'bg-danger' }}">
                {{ $isLunas ? 'LUNAS' : 'BELUM LUNAS' }}
            </span>
        </div>

        <div class="text-center my-3">
            <div class="fw-bold text-uppercase small" style="letter-spacing: 0.05em;">
                {{ $isLunas ? 'Bukti Pembayaran Sewa & Listrik' : 'Kuitansi Tagihan Sewa & Listrik' }}
            </div>
        </div>

        {{-- Info Metadata --}}
        <table class="table table-sm table-borderless small mb-3">
            <tr>
                <td class="text-muted ps-0" style="width: 40%;">No. Kuitansi</td>
                <td class="fw-semibold text-end pe-0">{{ $kuitansi?->nomor_kuitansi ?? '-' }}</td>
            </tr>
            <tr>
                <td class="text-muted ps-0">Tanggal Terbit</td>
                <td class="text-end pe-0">{{ $kuitansi?->tanggal_terbit?->translatedFormat('d F Y') ?? now()->translatedFormat('d F Y') }}</td>
            </tr>
            <tr>
                <td class="text-muted ps-0">Nama Penghuni</td>
                <td class="fw-semibold text-end pe-0">{{ $penghuni->nama_lengkap }}</td>
            </tr>
            <tr>
                <td class="text-muted ps-0">Nomor Kamar</td>
                <td class="fw-semibold text-end pe-0">Kamar {{ $kamar->nomor_kamar }} ({{ $kamar->lokasi }})</td>
            </tr>
            <tr>
                <td class="text-muted ps-0">Periode Sewa</td>
                <td class="text-end pe-0">{{ $tagihan->periode_mulai->translatedFormat('d M Y') }} – {{ $tagihan->periode_selesai->translatedFormat('d M Y') }} ({{ $penempatan->skema_sewa }})</td>
            </tr>
            @if (! $isLunas)
                <tr>
                    <td class="text-muted ps-0">Jatuh Tempo</td>
                    <td class="fw-bold text-danger text-end pe-0">{{ $tagihan->tanggal_jatuh_tempo->translatedFormat('d F Y') }}</td>
                </tr>
            @endif
        </table>

        {{-- Rincian Tagihan --}}
        <div class="border rounded p-2 mb-3">
            <div class="small fw-bold text-uppercase text-muted border-bottom pb-1 mb-2">Rincian Tagihan</div>
            <div class="d-flex justify-content-between small mb-1">
                <span>Biaya Sewa Kamar</span>
                <span>Rp {{ number_format((float) $tagihan->biaya_sewa, 0, ',', '.') }}</span>
            </div>
            <div class="d-flex justify-content-between small mb-1">
                <span>Biaya Tambahan (&gt;2 Dewasa)</span>
                <span>Rp {{ number_format((float) $tagihan->biaya_tambahan, 0, ',', '.') }}</span>
            </div>
            <div class="d-flex justify-content-between small mb-1">
                <span>Listrik ({{ $tagihan->kwh_lalu }} → {{ $tagihan->kwh_sekarang }} kWh × Rp {{ number_format((float) $tagihan->tarif_per_kwh, 0, ',', '.') }})</span>
                <span>Rp {{ number_format((float) $tagihan->biaya_listrik, 0, ',', '.') }}</span>
            </div>
            <div class="d-flex justify-content-between small mb-2">
                <span>Tunggakan Sebelumnya</span>
                <span>Rp {{ number_format((float) $tagihan->tunggakan, 0, ',', '.') }}</span>
            </div>
            <div class="d-flex justify-content-between fw-bold border-top pt-2">
                <span>TOTAL TAGIHAN</span>
                <span class="text-primary">Rp {{ number_format((float) $tagihan->total_tagihan, 0, ',', '.') }}</span>
            </div>
            @if (! $isLunas && $tagihan->jumlah_bayar > 0)
                <div class="d-flex justify-content-between small text-success mt-1">
                    <span>Sudah Dibayar</span>
                    <span>Rp {{ number_format((float) $tagihan->jumlah_bayar, 0, ',', '.') }}</span>
                </div>
                <div class="d-flex justify-content-between small fw-bold text-danger">
                    <span>Sisa Tagihan</span>
                    <span>Rp {{ number_format((float) $tagihan->sisa_tagihan, 0, ',', '.') }}</span>
                </div>
            @endif
        </div>

        {{-- Tahap 1: Info Rekening Transfer | Tahap 2: Detail Pelunasan --}}
        @if (! $isLunas)
            <div class="bg-light border rounded p-3 small">
                <div class="fw-bold mb-1">INFORMASI PEMBAYARAN TRANSFER</div>
                <div>{{ $pemilik?->nama_bank ?? '-' }} — <strong>{{ $pemilik?->no_rekening ?? '-' }}</strong></div>
                <div>a.n. {{ $pemilik?->atas_nama_rekening ?? '-' }}</div>
                <div class="text-muted mt-1">Konfirmasi via WhatsApp: {{ $pemilik?->no_whatsapp ?? '-' }}</div>
            </div>
        @else
            <div class="bg-success bg-opacity-10 border border-success rounded p-3 small">
                <div class="fw-bold text-success mb-1">DETAIL PELUNASAN</div>
                @foreach ($tagihan->pembayaran as $bayar)
                    <div class="d-flex justify-content-between">
                        <span>{{ $bayar->tanggal_bayar->translatedFormat('d M Y') }} ({{ $bayar->metode_pembayaran }})</span>
                        <strong>Rp {{ number_format((float) $bayar->nominal, 0, ',', '.') }}</strong>
                    </div>
                @endforeach
                <div class="text-success fw-semibold mt-2 text-end">✓ LUNAS — Terima kasih</div>
            </div>
        @endif
    </div>
</div>
