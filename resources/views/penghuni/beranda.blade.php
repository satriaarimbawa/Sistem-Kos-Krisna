@extends('layouts.penghuni')

@section('title', 'Info Kamar & Tagihan')
@section('page_title', 'Info Kamar & Tagihan')

@section('content')
@if (! $penempatan)
    <div class="kk-card p-4 text-center text-muted">
        Belum ada data penempatan kamar aktif untuk akun Anda. Silakan hubungi Pemilik Kos.
    </div>
@else
    <div class="row g-3 mb-4">
        {{-- Kartu Info Kamar --}}
        <div class="col-12 col-lg-5">
            <div class="kk-card p-4 h-100">
                <div class="d-flex justify-content-between align-items-start mb-2">
                    <div>
                        <div class="small text-muted">Kamar yang Ditempati</div>
                        <h2 class="h4 fw-bold mb-0">Kamar {{ $penempatan->kamar->nomor_kamar }}</h2>
                    </div>
                    <span class="badge bg-light text-dark border">{{ $penempatan->kamar->lokasi }}</span>
                </div>
                <div class="small text-muted mb-3">Kosongan (KM Dalam + Dapur) • Skema {{ $penempatan->skema_sewa }}</div>
                <div class="small d-flex flex-column gap-1">
                    <div><strong>Penghuni:</strong> {{ $penempatan->jumlah_dewasa }} Dewasa, {{ $penempatan->jumlah_anak }} Anak</div>
                    <div><strong>Tanggal Masuk:</strong> {{ $penempatan->tanggal_masuk->translatedFormat('d F Y') }}</div>
                    <div><strong>Jatuh Tempo Rutin:</strong> Tanggal {{ $penempatan->hari_jatuh_tempo }} setiap bulan</div>
                    @if ($penempatan->sewa_dibayar_sampai)
                        <div class="text-success"><strong>Sewa Lunas s.d.:</strong> {{ $penempatan->sewa_dibayar_sampai->translatedFormat('d F Y') }}</div>
                    @endif
                </div>
            </div>
        </div>

        {{-- Kartu Tagihan Terbaru --}}
        <div class="col-12 col-lg-7">
            <div class="kk-card p-4 h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h2 class="h6 fw-bold mb-0">Tagihan Terbaru</h2>
                    @if ($tagihanTerbaru)
                        <div class="d-flex gap-1">
                            @if ($tagihanTerbaru->isLewatJatuhTempo())
                                <span class="badge bg-danger">Lewat Jatuh Tempo</span>
                            @endif
                            <span class="badge {{ $tagihanTerbaru->status_pembayaran === 'Lunas' ? 'bg-success' : 'bg-warning text-dark' }}">
                                {{ $tagihanTerbaru->status_pembayaran }}
                            </span>
                        </div>
                    @endif
                </div>

                @if (! $tagihanTerbaru)
                    <div class="text-muted small py-3 text-center">Belum ada tagihan diterbitkan untuk periode ini.</div>
                @else
                    <div class="small text-muted mb-2">
                        Periode: {{ $tagihanTerbaru->periode_mulai->translatedFormat('d M Y') }} – {{ $tagihanTerbaru->periode_selesai->translatedFormat('d M Y') }} •
                        <strong class="{{ $tagihanTerbaru->isLewatJatuhTempo() ? 'text-danger' : '' }}">Jatuh Tempo: {{ $tagihanTerbaru->tanggal_jatuh_tempo->translatedFormat('d F Y') }}</strong>
                    </div>
                    <div class="border rounded p-3 small mb-3">
                        <div class="d-flex justify-content-between mb-1">
                            <span>Biaya Sewa Kamar</span>
                            <span>Rp {{ number_format((float) $tagihanTerbaru->biaya_sewa, 0, ',', '.') }}</span>
                        </div>
                        <div class="d-flex justify-content-between mb-1">
                            <span>Listrik ({{ $tagihanTerbaru->kwh_lalu }} → {{ $tagihanTerbaru->kwh_sekarang }} kWh × Rp {{ number_format((float) $tagihanTerbaru->tarif_per_kwh, 0, ',', '.') }})</span>
                            <span>Rp {{ number_format((float) $tagihanTerbaru->biaya_listrik, 0, ',', '.') }}</span>
                        </div>
                        <div class="d-flex justify-content-between mb-1">
                            <span>Biaya Tambahan (&gt;2 Dewasa)</span>
                            <span>Rp {{ number_format((float) $tagihanTerbaru->biaya_tambahan, 0, ',', '.') }}</span>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span>Tunggakan Sebelumnya</span>
                            <span>Rp {{ number_format((float) $tagihanTerbaru->tunggakan, 0, ',', '.') }}</span>
                        </div>
                        <div class="d-flex justify-content-between fw-bold border-top pt-2">
                            <span>Total Tagihan</span>
                            <span class="text-primary">Rp {{ number_format((float) $tagihanTerbaru->total_tagihan, 0, ',', '.') }}</span>
                        </div>
                        <div class="d-flex justify-content-between text-success mt-1">
                            <span>Sudah Dibayar</span>
                            <span>Rp {{ number_format((float) $tagihanTerbaru->jumlah_bayar, 0, ',', '.') }}</span>
                        </div>
                        <div class="d-flex justify-content-between fw-bold {{ $tagihanTerbaru->sisa_tagihan > 0 ? 'text-danger' : 'text-muted' }}">
                            <span>Sisa</span>
                            <span>Rp {{ number_format((float) $tagihanTerbaru->sisa_tagihan, 0, ',', '.') }}</span>
                        </div>
                    </div>
                    <a href="{{ route('penghuni.kuitansi.show', $tagihanTerbaru) }}" class="btn btn-primary btn-sm btn-touch">
                        <i class="bi bi-file-image"></i> Lihat / Unduh Kuitansi
                    </a>
                @endif
            </div>
        </div>
    </div>

    {{-- Rekening Pembayaran Pemilik --}}
    <div class="kk-card p-4">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
            <div>
                <h2 class="h6 fw-bold mb-1">Informasi Rekening Pembayaran</h2>
                <div class="small">
                    {{ $pemilik?->nama_bank ?? '-' }} — <strong id="norekText">{{ $pemilik?->no_rekening ?? '-' }}</strong>
                    a.n. {{ $pemilik?->atas_nama_rekening ?? '-' }}
                </div>
                <div class="small text-muted">Konfirmasi pembayaran via WA Pemilik: {{ $pemilik?->no_whatsapp ?? '-' }}</div>
            </div>
            <div class="d-flex flex-wrap gap-2">
                @if ($pemilik?->no_rekening)
                    <button type="button" class="btn btn-outline-primary btn-sm btn-touch" onclick="navigator.clipboard?.writeText('{{ $pemilik->no_rekening }}').then(() => alert('Nomor rekening disalin!'))">
                        <i class="bi bi-clipboard"></i> Salin No. Rekening
                    </button>
                @endif
                <a href="{{ route('penghuni.kuitansi.index') }}" class="btn btn-outline-secondary btn-sm btn-touch">Arsip Kuitansi</a>
                <a href="{{ route('penghuni.keluhan.index') }}" class="btn btn-outline-danger btn-sm btn-touch">Ajukan Keluhan</a>
            </div>
        </div>
    </div>
@endif
@endsection
