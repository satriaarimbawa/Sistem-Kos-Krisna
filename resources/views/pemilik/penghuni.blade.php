@extends('layouts.pemilik')

@section('title', 'Penghuni & KTP')
@section('page_title', 'Data Penghuni, Foto KTP & Akun Otomatis')

@section('content')
{{-- Alert Kredensial Akun Otomatis (muncul sekali setelah simpan / reset password) --}}
@if (session('akun_baru'))
    @php $akun = session('akun_baru'); @endphp
    <div class="alert alert-success border-success mb-4">
        <h2 class="h6 fw-bold mb-1"><i class="bi bi-key-fill me-1"></i>Kredensial Akun Penghuni Siap (Catat Sekarang!)</h2>
        <div class="small mb-2">Password hanya ditampilkan <strong>satu kali</strong> karena disimpan terenkripsi (hash) di database.</div>
        <div class="bg-white rounded border p-3 d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2">
            <div>
                <div><strong>Nama / Kamar:</strong> {{ $akun['nama'] }} (Kamar {{ $akun['kamar'] }})</div>
                <div><strong>Username:</strong> <code class="fs-6">{{ $akun['username'] }}</code></div>
                <div><strong>Password:</strong> <code class="fs-6">{{ $akun['password'] }}</code></div>
            </div>
            <a class="btn btn-success btn-sm btn-touch" target="_blank"
               href="https://wa.me/{{ $akun['wa'] }}?text={{ urlencode("Halo {$akun['nama']}, akun Kos Krisna Denpasar Anda sudah aktif:\nUsername: {$akun['username']}\nPassword: {$akun['password']}\nSilakan segera ganti password setelah login.") }}">
                <i class="bi bi-whatsapp"></i> Kirim ke WA Penghuni
            </a>
        </div>
    </div>
@endif

@if ($errors->any())
    <div class="alert alert-danger small py-2 mb-3">
        <ul class="mb-0 ps-3">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
    </div>
@endif

{{-- Form Tambah Penghuni Baru --}}
<div class="kk-card p-3 p-md-4 mb-4">
    <h2 class="h6 fw-bold mb-3">+ Tambah Penghuni Baru & Penempatan Kamar</h2>

    @if ($kamarKosong->isEmpty())
        <div class="alert alert-warning small mb-0">Saat ini seluruh kamar sedang terisi. Proses checkout kamar terlebih dahulu untuk menambahkan penghuni baru.</div>
    @else
        <form method="POST" action="{{ route('pemilik.penghuni.store') }}" enctype="multipart/form-data">
            @csrf
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Pilih Kamar (Kosong)</label>
                    <select name="kamar_id" class="form-select" required>
                        @foreach ($kamarKosong as $k)
                            <option value="{{ $k->id }}">Kamar {{ $k->nomor_kamar }} ({{ $k->lokasi }} • Rp {{ number_format((float) $k->tarif_sewa, 0, ',', '.') }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Nama Lengkap Penghuni</label>
                    <input type="text" name="nama_lengkap" class="form-control" value="{{ old('nama_lengkap') }}" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Nomor WhatsApp</label>
                    <input type="text" name="no_whatsapp" class="form-control" value="{{ old('no_whatsapp') }}" placeholder="6281234567890" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold">Skema Sewa</label>
                    <select name="skema_sewa" class="form-select" required>
                        <option value="Bulanan">Bulanan</option>
                        <option value="Tahunan">Tahunan</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold">Tanggal Masuk</label>
                    <input type="date" name="tanggal_masuk" class="form-control" value="{{ old('tanggal_masuk', now()->toDateString()) }}" required>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small fw-semibold">Hari Jatuh Tempo</label>
                    <input type="number" name="hari_jatuh_tempo" class="form-control" min="1" max="31" placeholder="Auto">
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small fw-semibold">kWh Awal</label>
                    <input type="number" name="kwh_awal" class="form-control" min="0" value="{{ old('kwh_awal', 0) }}" required>
                </div>
                <div class="col-6 col-md-1">
                    <label class="form-label small fw-semibold">Dewasa</label>
                    <input type="number" id="inputJumlahDewasa" name="jumlah_dewasa" class="form-control" min="1" max="10" value="{{ old('jumlah_dewasa', 1) }}" required>
                </div>
                <div class="col-6 col-md-1">
                    <label class="form-label small fw-semibold">Anak</label>
                    <input type="number" name="jumlah_anak" class="form-control" min="0" max="10" value="{{ old('jumlah_anak', 0) }}" required>
                </div>
            </div>

            <div class="mt-3 p-3 bg-light rounded border">
                <div class="small fw-semibold mb-2"><i class="bi bi-shield-lock me-1"></i>Unggah Foto KTP Setiap Penghuni Dewasa (Disimpan Privat)</div>
                <div id="ktpSlotsContainer" class="row g-2"></div>
            </div>

            <button type="submit" class="btn btn-primary mt-3 btn-touch fw-semibold">
                <i class="bi bi-person-check"></i> Simpan & Buat Akun Otomatis
            </button>
        </form>
    @endif
</div>

{{-- Daftar Penghuni Aktif --}}
<div class="kk-card p-3 p-md-4 mb-4">
    <h2 class="h6 fw-bold mb-3">Penghuni Aktif ({{ $penempatanAktif->count() }} Kamar)</h2>
    <div class="d-flex flex-column gap-3">
        @forelse ($penempatanAktif as $p)
            @php
                $sisa = (float) $p->tagihanSewa->where('status_pembayaran', 'Belum Lunas')->sum('sisa_tagihan');
            @endphp
            <div class="border rounded p-3">
                <div class="d-flex flex-column flex-md-row justify-content-between gap-2">
                    <div>
                        <div class="fw-bold">
                            Kamar {{ $p->kamar->nomor_kamar }}
                            <span class="badge bg-light text-dark border ms-1">{{ $p->kamar->lokasi }}</span>
                            <span class="badge bg-primary ms-1">{{ $p->skema_sewa }}</span>
                            @if ($sisa > 0)
                                <span class="badge bg-danger ms-1">Tunggakan Rp {{ number_format($sisa, 0, ',', '.') }}</span>
                            @endif
                        </div>
                        <div>{{ $p->penghuni->nama_lengkap }} · <code>{{ $p->penghuni->user->username }}</code> · WA: {{ $p->penghuni->no_whatsapp }}</div>
                        <div class="small text-muted">
                            Masuk: {{ $p->tanggal_masuk->translatedFormat('d M Y') }} • Jatuh tempo tgl {{ $p->hari_jatuh_tempo }} • {{ $p->jumlah_dewasa }} Dewasa, {{ $p->jumlah_anak }} Anak • kWh awal: {{ $p->kwh_awal }}
                            @if ($p->sewa_dibayar_sampai)
                                • Sewa lunas s.d. <strong>{{ $p->sewa_dibayar_sampai->translatedFormat('d M Y') }}</strong>
                            @endif
                        </div>
                    </div>
                    <div class="d-flex flex-wrap gap-1 align-items-start">
                        <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#modalPenempatan{{ $p->id }}">Ubah / KTP ({{ $p->fotoKtp->count() }})</button>
                        <form method="POST" action="{{ route('pemilik.penghuni.reset-password', $p->penghuni) }}" onsubmit="return confirm('Reset password untuk {{ $p->penghuni->nama_lengkap }}?')">
                            @csrf
                            <button type="submit" class="btn btn-sm btn-outline-warning">Reset Password</button>
                        </form>
                        <form method="POST" action="{{ route('pemilik.penempatan.checkout', $p) }}" onsubmit="return confirm('Checkout {{ $p->penghuni->nama_lengkap }} dari Kamar {{ $p->kamar->nomor_kamar }}?')">
                            @csrf
                            <button type="submit" class="btn btn-sm btn-outline-danger" @disabled($sisa > 0) title="{{ $sisa > 0 ? 'Wajib lunasi sisa tagihan dulu' : 'Checkout penghuni' }}">
                                Checkout
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            {{-- Modal Ubah Penempatan & Kelola KTP --}}
            <div class="modal fade" id="modalPenempatan{{ $p->id }}" tabindex="-1">
                <div class="modal-dialog modal-lg">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title h6 fw-bold">Kelola Penempatan & Foto KTP — Kamar {{ $p->kamar->nomor_kamar }}</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body">
                            <form method="POST" action="{{ route('pemilik.penempatan.update', $p) }}" class="row g-2 mb-4 pb-3 border-bottom">
                                @csrf @method('PUT')
                                <div class="col-6 col-md-3">
                                    <label class="form-label small fw-semibold">Dewasa</label>
                                    <input type="number" name="jumlah_dewasa" class="form-control" min="1" value="{{ $p->jumlah_dewasa }}" required>
                                </div>
                                <div class="col-6 col-md-3">
                                    <label class="form-label small fw-semibold">Anak</label>
                                    <input type="number" name="jumlah_anak" class="form-control" min="0" value="{{ $p->jumlah_anak }}" required>
                                </div>
                                <div class="col-6 col-md-3">
                                    <label class="form-label small fw-semibold">Hari Jatuh Tempo</label>
                                    <input type="number" name="hari_jatuh_tempo" class="form-control" min="1" max="31" value="{{ $p->hari_jatuh_tempo }}" required>
                                </div>
                                <div class="col-6 col-md-3">
                                    <label class="form-label small fw-semibold">Skema Sewa</label>
                                    <select name="skema_sewa" class="form-select">
                                        <option value="Bulanan" @selected($p->skema_sewa === 'Bulanan')>Bulanan</option>
                                        <option value="Tahunan" @selected($p->skema_sewa === 'Tahunan')>Tahunan</option>
                                    </select>
                                </div>
                                <div class="col-12 mt-2">
                                    <button type="submit" class="btn btn-sm btn-primary">Simpan Perubahan Penempatan</button>
                                </div>
                            </form>

                            <h6 class="small fw-bold mb-2">Arsip Foto KTP Dewasa (Privat — Khusus Pemilik)</h6>
                            <div class="row g-2 mb-3">
                                @forelse ($p->fotoKtp as $ktp)
                                    <div class="col-12 col-sm-6">
                                        <div class="border rounded p-2 d-flex justify-content-between align-items-center gap-2">
                                            <div class="small">
                                                <div class="fw-semibold">{{ $ktp->nama_dewasa }}</div>
                                                <div class="text-muted">{{ $ktp->tanggal_unggah->translatedFormat('d M Y') }}</div>
                                            </div>
                                            <div class="d-flex gap-1">
                                                <a href="{{ route('pemilik.ktp.show', $ktp) }}" target="_blank" class="btn btn-sm btn-outline-primary">Lihat</a>
                                                <form method="POST" action="{{ route('pemilik.ktp.destroy', $ktp) }}" onsubmit="return confirm('Hapus foto KTP ini?')">
                                                    @csrf @method('DELETE')
                                                    <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                @empty
                                    <div class="col-12 small text-muted">Belum ada foto KTP terunggah.</div>
                                @endforelse
                            </div>

                            <form method="POST" action="{{ route('pemilik.penempatan.ktp.store', $p) }}" enctype="multipart/form-data" class="row g-2 align-items-end">
                                @csrf
                                <div class="col-md-5">
                                    <label class="form-label small">Nama Penghuni Dewasa</label>
                                    <input type="text" name="nama_dewasa" class="form-control form-control-sm" required>
                                </div>
                                <div class="col-md-5">
                                    <label class="form-label small">File Foto KTP (JPG/PNG/WEBP, max 2MB)</label>
                                    <input type="file" name="file_ktp" class="form-control form-control-sm" accept="image/*" required>
                                </div>
                                <div class="col-md-2">
                                    <button type="submit" class="btn btn-sm btn-success w-100">Unggah</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        @empty
            <div class="text-muted text-center py-3">Belum ada penghuni aktif.</div>
        @endforelse
    </div>
</div>
@endsection

@push('scripts')
<script>
    const dewasaInput = document.getElementById('inputJumlahDewasa');
    const container = document.getElementById('ktpSlotsContainer');

    function renderKtpSlots() {
        if (!dewasaInput || !container) return;
        const count = Math.max(1, Math.min(10, parseInt(dewasaInput.value || '1', 10)));
        container.innerHTML = '';
        for (let i = 1; i <= count; i++) {
            container.insertAdjacentHTML('beforeend', `
                <div class="col-12 col-md-6">
                    <div class="border bg-white rounded p-2">
                        <div class="small fw-semibold mb-1">KTP Dewasa #${i}</div>
                        <input type="text" name="ktp_nama[]" class="form-control form-control-sm mb-2" placeholder="Nama sesuai KTP #${i}" required>
                        <input type="file" name="ktp_foto[]" class="form-control form-control-sm" accept="image/*" required>
                    </div>
                </div>
            `);
        }
    }

    dewasaInput?.addEventListener('input', renderKtpSlots);
    renderKtpSlots();
</script>
@endpush
