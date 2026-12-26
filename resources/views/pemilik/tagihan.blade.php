@extends('layouts.pemilik')

@section('title', 'Transaksi & Tagihan')
@section('page_title', 'Transaksi Tagihan & Konfirmasi Bayar')

@section('content')
@if ($errors->any())
    <div class="alert alert-danger small py-2 mb-3">
        <ul class="mb-0 ps-3">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
    </div>
@endif

{{-- Panel Laporan Meteran Mandiri dari Penghuni (D10) --}}
@if ($laporanMeteranPending->isNotEmpty())
    <div class="kk-card border-primary-subtle p-3 p-md-4 mb-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <div>
                <h2 class="h6 fw-bold mb-0"><i class="bi bi-camera-fill text-primary me-1"></i>Laporan Meteran Masuk dari Penghuni ({{ $laporanMeteranPending->count() }})</h2>
                <div class="small text-muted">Cocokkan angka yang diketik penghuni dengan foto meterannya sebelum membuat tagihan.</div>
            </div>
        </div>
        <div class="d-flex flex-column gap-3">
            @foreach ($laporanMeteranPending as $lap)
                @php
                    $kwhLaluLap = $lap->penempatanKamar->kwhLaluOtomatis();
                    $selisihLap = max(0, $lap->kwh_dilaporkan - $kwhLaluLap);
                @endphp
                <div class="border rounded-3 p-3 bg-white">
                    <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3">
                        <div class="d-flex align-items-center gap-3">
                            <a href="#" data-bs-toggle="modal" data-bs-target="#modalFotoMeteran{{ $lap->id }}" title="Klik untuk perbesar foto meteran">
                                <img src="{{ route('meteran.foto', $lap) }}"
                                     alt="Foto meteran Kamar {{ $lap->penempatanKamar->kamar->nomor_kamar }}"
                                     class="rounded-3 border shadow-sm"
                                     style="width: 110px; height: 80px; object-fit: cover; cursor: zoom-in;">
                            </a>
                            <div>
                                <div class="fw-bold">
                                    Kamar {{ $lap->penempatanKamar->kamar->nomor_kamar }} — {{ $lap->penempatanKamar->penghuni->nama_lengkap }}
                                    <span class="badge bg-warning text-dark ms-1">Menunggu Verifikasi</span>
                                </div>
                                <div class="small text-muted">
                                    Lapor: {{ $lap->tanggal_lapor->translatedFormat('d M Y') }} •
                                    kWh Lalu (Otomatis): <strong>{{ $kwhLaluLap }}</strong> →
                                    Dilaporkan: <strong class="text-primary">{{ $lap->kwh_dilaporkan }}</strong> (+{{ $selisihLap }} kWh)
                                </div>
                            </div>
                        </div>
                        <div class="d-flex flex-wrap gap-2 flex-shrink-0">
                            <button type="button" class="btn btn-sm btn-outline-secondary text-nowrap" data-bs-toggle="modal" data-bs-target="#modalFotoMeteran{{ $lap->id }}">
                                <i class="bi bi-zoom-in me-1"></i>Perbesar Foto
                            </button>
                            <button type="button" class="btn btn-sm btn-primary text-nowrap"
                                    onclick="terapkanLaporanMeteran({{ $lap->id }}, {{ $lap->penempatan_id }}, {{ $lap->kwh_dilaporkan }})">
                                <i class="bi bi-check2-circle me-1"></i>Pakai ke Form Tagihan
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-danger text-nowrap" data-bs-toggle="modal" data-bs-target="#modalTolakMeteran{{ $lap->id }}">
                                Tolak
                            </button>
                        </div>
                    </div>
                </div>

                {{-- Lightbox Foto Meteran --}}
                <div class="modal fade" id="modalFotoMeteran{{ $lap->id }}" tabindex="-1" aria-hidden="true">
                    <div class="modal-dialog modal-dialog-centered modal-lg">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title h6 fw-bold">Foto Meteran — Kamar {{ $lap->penempatanKamar->kamar->nomor_kamar }} (Dilaporkan: {{ $lap->kwh_dilaporkan }} kWh)</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                            </div>
                            <div class="modal-body text-center bg-light">
                                <img src="{{ route('meteran.foto', $lap) }}" alt="Foto meteran" class="img-fluid rounded">
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Modal Tolak Laporan Meteran --}}
                <div class="modal fade" id="modalTolakMeteran{{ $lap->id }}" tabindex="-1" aria-hidden="true">
                    <div class="modal-dialog">
                        <form method="POST" action="{{ route('pemilik.meteran.tolak', $lap) }}" class="modal-content">
                            @csrf
                            <div class="modal-header">
                                <h5 class="modal-title h6 fw-bold">Tolak Laporan Meteran — Kamar {{ $lap->penempatanKamar->kamar->nomor_kamar }}</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body">
                                <label class="form-label small fw-semibold">Alasan Penolakan</label>
                                <input type="text" name="catatan_pemilik" class="form-control" placeholder="Contoh: Foto buram / angka tidak sesuai foto" required>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                                <button type="submit" class="btn btn-danger">Kirim Penolakan</button>
                            </div>
                        </form>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
@endif

{{-- Tahap 1: Buat Tagihan & Kuitansi Baru --}}
<div class="kk-card p-3 p-md-4 mb-4">
    <h2 class="h6 fw-bold mb-1">Tahap 1: Buat Tagihan & Kuitansi Digital (Belum Lunas)</h2>
    <p class="text-muted small mb-3">
        Tarif aktif: <strong>Rp {{ number_format((float) ($tarifAktif?->tarif_listrik_per_kwh ?? 2500), 0, ',', '.') }}/kWh</strong> •
        Biaya tambahan &gt;2 dewasa: <strong>Rp {{ number_format((float) ($tarifAktif?->biaya_tambahan_per_orang ?? 150000), 0, ',', '.') }}/orang/bln</strong>
    </p>

    <form method="POST" action="{{ route('pemilik.tagihan.store') }}" id="formBuatTagihan">
        @csrf
        <input type="hidden" name="laporan_meteran_id" id="laporanMeteranId" value="">
        <div class="row g-3">
            <div class="col-md-5">
                <label class="form-label small fw-semibold">Pilih Kamar / Penghuni Aktif</label>
                <select name="penempatan_id" id="selPenempatan" class="form-select" required>
                    <option value="">-- Pilih Penghuni --</option>
                    @foreach ($penempatanAktif as $p)
                        <option value="{{ $p->id }}">
                            Kamar {{ $p->kamar->nomor_kamar }} ({{ $p->kamar->lokasi }}) - {{ $p->penghuni->nama_lengkap }} [{{ $p->skema_sewa }}]
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label small fw-semibold">Periode Mulai</label>
                <input type="date" name="periode_mulai" id="periodeMulai" class="form-control" value="{{ now()->startOfMonth()->toDateString() }}" required>
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label small fw-semibold">Periode Selesai</label>
                <input type="date" name="periode_selesai" id="periodeSelesai" class="form-control" value="{{ now()->endOfMonth()->toDateString() }}" required>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Tanggal Jatuh Tempo</label>
                <input type="date" name="tanggal_jatuh_tempo" id="tglJatuhTempo" class="form-control">
                <div class="form-text">Otomatis clamp tgl 29/30/31.</div>
            </div>

            <div class="col-6 col-md-3">
                <label class="form-label small fw-semibold">kWh Bulan Lalu (Otomatis)</label>
                <input type="number" name="kwh_lalu" id="kwhLalu" class="form-control bg-light text-muted" min="0" value="0" readonly tabindex="-1">
                <div class="form-text">Terkunci otomatis dari bulan lalu / kWh awal.</div>
            </div>
            <div class="col-6 col-md-3">
                <label class="form-label small fw-semibold">kWh Bulan Berjalan</label>
                <input type="number" name="kwh_sekarang" id="kwhSekarang" class="form-control" min="0" value="0" required>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Biaya Sewa (Opsional Override)</label>
                <div class="input-group">
                    <span class="input-group-text">Rp</span>
                    <input type="text" inputmode="numeric" name="biaya_sewa_override" id="biayaSewaOverride" class="form-control js-rupiah" placeholder="Otomatis sistem">
                </div>
                <div class="form-text" id="infoSkemaSewa">Mengikuti skema kamar.</div>
            </div>
            <div class="col-md-3">
                <div class="bg-light border rounded p-2 h-100 d-flex flex-column justify-content-center">
                    <div class="small text-muted">Estimasi Total Tagihan</div>
                    <div class="h5 fw-bold text-primary mb-0" id="previewTotal">Rp 0</div>
                    <div class="small text-muted" id="previewRincian">Pilih kamar terlebih dahulu</div>
                </div>
            </div>
        </div>

        <button type="submit" class="btn btn-primary mt-3 btn-touch fw-semibold">
            <i class="bi bi-receipt-cutoff"></i> Simpan Tagihan & Buat Kuitansi
        </button>
    </form>
</div>

{{-- Tahap 2: Daftar Tagihan & Konfirmasi Pembayaran --}}
<div class="kk-card p-3 p-md-4">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-3">
        <h2 class="h6 fw-bold mb-0">Tahap 2: Daftar Tagihan & Riwayat Pembayaran</h2>
        <form method="GET" action="{{ route('pemilik.tagihan.index') }}" class="d-flex gap-2">
            <input type="month" name="bulan" class="form-control form-control-sm" value="{{ request('bulan') }}" onchange="this.form.submit()">
            <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
                <option value="">Semua Status</option>
                <option value="Belum Lunas" @selected(request('status') === 'Belum Lunas')>Belum Lunas</option>
                <option value="Lunas" @selected(request('status') === 'Lunas')>Lunas</option>
            </select>
        </form>
    </div>

    <div class="d-flex flex-column gap-3">
        @forelse ($tagihanList as $t)
            <div class="border rounded p-3">
                <div class="d-flex flex-column flex-md-row justify-content-between gap-2 mb-2">
                    <div>
                        <div class="fw-bold">
                            Kamar {{ $t->penempatanKamar->kamar->nomor_kamar }}
                            <span class="badge bg-light text-dark border ms-1">{{ $t->penempatanKamar->kamar->lokasi }}</span>
                            <span class="badge {{ $t->status_pembayaran === 'Lunas' ? 'bg-success' : 'bg-warning text-dark' }} ms-1">{{ $t->status_pembayaran }}</span>
                            @if ($t->isLewatJatuhTempo())
                                <span class="badge bg-danger ms-1">Lewat Jatuh Tempo</span>
                            @endif
                        </div>
                        <div class="small text-muted">
                            {{ $t->penempatanKamar->penghuni->nama_lengkap }} • {{ $t->kuitansi?->nomor_kuitansi ?? '-' }} •
                            Periode {{ $t->periode_mulai->translatedFormat('d M Y') }} – {{ $t->periode_selesai->translatedFormat('d M Y') }} •
                            <strong>Jatuh Tempo: {{ $t->tanggal_jatuh_tempo->translatedFormat('d M Y') }}</strong>
                        </div>
                    </div>
                    <div class="text-md-end">
                        <div class="fw-bold">Total: Rp {{ number_format((float) $t->total_tagihan, 0, ',', '.') }}</div>
                        <div class="small">
                            <span class="text-success">Dibayar: Rp {{ number_format((float) $t->jumlah_bayar, 0, ',', '.') }}</span> •
                            <span class="{{ $t->sisa_tagihan > 0 ? 'text-danger fw-semibold' : 'text-muted' }}">Sisa: Rp {{ number_format((float) $t->sisa_tagihan, 0, ',', '.') }}</span>
                        </div>
                    </div>
                </div>

                <div class="small text-muted mb-2">
                    Sewa: Rp {{ number_format((float) $t->biaya_sewa, 0, ',', '.') }} •
                    Listrik ({{ $t->kwh_lalu }}→{{ $t->kwh_sekarang }} kWh × Rp {{ number_format((float) $t->tarif_per_kwh, 0, ',', '.') }}): Rp {{ number_format((float) $t->biaya_listrik, 0, ',', '.') }} •
                    Tambahan: Rp {{ number_format((float) $t->biaya_tambahan, 0, ',', '.') }} •
                    Tunggakan: Rp {{ number_format((float) $t->tunggakan, 0, ',', '.') }}
                </div>

                {{-- Riwayat Pembayaran dari tabel pembayaran (D2) --}}
                @if ($t->pembayaran->isNotEmpty())
                    <div class="bg-light rounded p-2 mb-2 small">
                        <div class="fw-semibold mb-1">Riwayat Pembayaran:</div>
                        <ul class="mb-0 ps-3">
                            @foreach ($t->pembayaran as $bayar)
                                <li>
                                    {{ $bayar->tanggal_bayar->translatedFormat('d M Y') }} —
                                    <strong>Rp {{ number_format((float) $bayar->nominal, 0, ',', '.') }}</strong>
                                    ({{ $bayar->metode_pembayaran }})
                                    @if ($bayar->catatan) <span class="text-muted">• {{ $bayar->catatan }}</span> @endif
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="d-flex flex-wrap gap-2">
                    <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#modalKuitansi{{ $t->id }}">
                        <i class="bi bi-file-image"></i> Pratinjau Kuitansi / WA
                    </button>
                    @if ($t->status_pembayaran === 'Belum Lunas')
                        <button type="button" class="btn btn-sm btn-success" data-bs-toggle="modal" data-bs-target="#modalBayar{{ $t->id }}">
                            <i class="bi bi-cash-coin"></i> Konfirmasi Pembayaran
                        </button>
                    @endif
                </div>
            </div>

            @include('partials.receipt-modal', ['t' => $t, 'pemilik' => $pemilik, 'isOwner' => true])

            {{-- Modal Konfirmasi Pembayaran --}}
            @if ($t->status_pembayaran === 'Belum Lunas')
                <div class="modal fade" id="modalBayar{{ $t->id }}" tabindex="-1">
                    <div class="modal-dialog">
                        <form method="POST" action="{{ route('pemilik.tagihan.bayar', $t) }}" class="modal-content">
                            @csrf
                            <div class="modal-header">
                                <h5 class="modal-title h6 fw-bold">Konfirmasi Pembayaran — Kamar {{ $t->penempatanKamar->kamar->nomor_kamar }}</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body d-flex flex-column gap-3">
                                <div class="alert alert-info small py-2 mb-0">
                                    Sisa tagihan saat ini: <strong>Rp {{ number_format((float) $t->sisa_tagihan, 0, ',', '.') }}</strong>.
                                    Jika dibayar sebagian, sisa otomatis tercatat sebagai tunggakan.
                                </div>
                                <div>
                                    <label class="form-label small fw-semibold">Nominal Dibayar</label>
                                    <div class="input-group">
                                        <span class="input-group-text">Rp</span>
                                        <input type="text" inputmode="numeric" name="nominal" class="form-control js-rupiah" value="{{ (int) $t->sisa_tagihan }}" required>
                                    </div>
                                </div>
                                <div>
                                    <label class="form-label small fw-semibold">Metode Pembayaran</label>
                                    <select name="metode_pembayaran" class="form-select" required>
                                        <option value="Transfer">Transfer</option>
                                        <option value="Tunai">Tunai</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="form-label small fw-semibold">Tanggal Bayar</label>
                                    <input type="date" name="tanggal_bayar" class="form-control" value="{{ now()->toDateString() }}" required>
                                </div>
                                <div>
                                    <label class="form-label small fw-semibold">Catatan (Opsional)</label>
                                    <input type="text" name="catatan" class="form-control" placeholder="Contoh: Pelunasan / Bayar sebagian">
                                </div>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                                <button type="submit" class="btn btn-success">Simpan Pembayaran</button>
                            </div>
                        </form>
                    </div>
                </div>
            @endif
        @empty
            <div class="text-center text-muted py-4">Belum ada data tagihan pada filter ini.</div>
        @endforelse
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/html2canvas@1.4.1/dist/html2canvas.min.js"></script>
<script src="{{ asset('js/receipt-export.js') }}"></script>
@if (session('open_kuitansi_id'))
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const el = document.getElementById('modalKuitansi{{ (int) session('open_kuitansi_id') }}');
        if (el) new bootstrap.Modal(el).show();
    });
</script>
@endif
<script>
    const penempatanData = @json($penempatanJson);
    const tarifKwh = {{ (float) ($tarifAktif?->tarif_listrik_per_kwh ?? 2500) }};
    const tarifTambahan = {{ (float) ($tarifAktif?->biaya_tambahan_per_orang ?? 150000) }};

    const sel = document.getElementById('selPenempatan');
    const periodeMulai = document.getElementById('periodeMulai');
    const tglJatuhTempo = document.getElementById('tglJatuhTempo');
    const kwhLalu = document.getElementById('kwhLalu');
    const kwhSekarang = document.getElementById('kwhSekarang');
    const sewaOverride = document.getElementById('biayaSewaOverride');
    const infoSkema = document.getElementById('infoSkemaSewa');
    const previewTotal = document.getElementById('previewTotal');
    const previewRincian = document.getElementById('previewRincian');

    const fmtRp = (n) => 'Rp ' + Math.round(n).toLocaleString('id-ID');

    function daysInMonth(year, month1Based) {
        return new Date(year, month1Based, 0).getDate();
    }

    function updateAutoFields() {
        const p = penempatanData.find(x => String(x.id) === sel.value);
        if (!p) return;

        kwhLalu.value = p.kwh_lalu;
        if (parseInt(kwhSekarang.value || '0', 10) < p.kwh_lalu) {
            kwhSekarang.value = p.kwh_lalu;
        }

        if (periodeMulai.value) {
            const [y, m] = periodeMulai.value.split('-').map(Number);
            const clampedDay = Math.min(p.hari_jatuh_tempo, daysInMonth(y, m));
            tglJatuhTempo.value = `${y}-${String(m).padStart(2, '0')}-${String(clampedDay).padStart(2, '0')}`;
        }

        calcPreview();
    }

    function calcPreview() {
        const p = penempatanData.find(x => String(x.id) === sel.value);
        if (!p) {
            previewTotal.textContent = 'Rp 0';
            previewRincian.textContent = 'Pilih kamar terlebih dahulu';
            return;
        }

        let sewa = p.tarif_sewa;
        if (p.skema_sewa === 'Tahunan') {
            if (p.sewa_dibayar_sampai && periodeMulai.value && periodeMulai.value <= p.sewa_dibayar_sampai) {
                sewa = 0;
                infoSkema.textContent = `Tahunan lunas s.d. ${p.sewa_dibayar_sampai} (sewa Rp 0)`;
            } else {
                sewa = p.tarif_sewa * 12;
                infoSkema.textContent = 'Tagihan tahunan (12 bulan di muka)';
            }
        } else {
            infoSkema.textContent = 'Skema Bulanan';
        }

        if (sewaOverride.value !== '') {
            sewa = Math.max(0, window.parseRupiah ? window.parseRupiah(sewaOverride.value) : (parseFloat(sewaOverride.value) || 0));
        }

        const selisih = Math.max(0, (parseInt(kwhSekarang.value, 10) || 0) - (parseInt(kwhLalu.value, 10) || 0));
        const listrik = selisih * tarifKwh;
        const tambahan = Math.max(0, p.jumlah_dewasa - p.kapasitas_maks) * tarifTambahan;
        const total = sewa + listrik + tambahan + p.tunggakan;

        previewTotal.textContent = fmtRp(total);
        previewRincian.textContent = `Sewa ${fmtRp(sewa)} + Listrik ${fmtRp(listrik)} + Tamb. ${fmtRp(tambahan)} + Tungg. ${fmtRp(p.tunggakan)}`;
    }

    sel?.addEventListener('change', updateAutoFields);
    periodeMulai?.addEventListener('change', updateAutoFields);
    [kwhLalu, kwhSekarang, sewaOverride].forEach(el => el?.addEventListener('input', calcPreview));

    window.terapkanLaporanMeteran = function (laporanId, penempatanId, kwhDilaporkan) {
        document.getElementById('laporanMeteranId').value = String(laporanId);
        sel.value = String(penempatanId);
        updateAutoFields();
        kwhSekarang.value = String(kwhDilaporkan);
        calcPreview();
        document.getElementById('formBuatTagihan')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
    };
</script>
@endpush
