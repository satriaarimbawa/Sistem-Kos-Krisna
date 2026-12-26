<?php

namespace App\Http\Controllers\Pemilik;

use App\Http\Controllers\Controller;
use App\Models\Kuitansi;
use App\Models\LaporanMeteran;
use App\Models\Pembayaran;
use App\Models\PenempatanKamar;
use App\Models\PengaturanTarif;
use App\Models\TagihanSewa;
use Carbon\Carbon;
use App\Support\SecureUpload;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Kelola tagihan bulanan/tahunan otomatis, konfirmasi pembayaran (tabel `pembayaran`),
 * dan pratinjau/kirim kuitansi digital PNG/JPG ke WhatsApp (D-06 / M-06 / M-12 / K-01 / K-02).
 * Invariant:
 * - `kwh_sekarang >= kwh_lalu` (default `kwh_lalu` dari tagihan terakhir atau `penempatan_kamar.kwh_awal`).
 * - Skema Tahunan bulan 2–12 menagih `biaya_sewa = 0` selama `periode_mulai <= sewa_dibayar_sampai` (D8).
 * - Pembayaran diproses dalam `DB::transaction` + `lockForUpdate()`; `nominal` tidak boleh melebihi `sisa_tagihan` (D2).
 * - `sewa_dibayar_sampai` baru maju 1 tahun saat tagihan tahunan tersebut mencapai status `Lunas` (D8).
 */
class TagihanController extends Controller
{
    /** Tampilkan form pembuatan tagihan (Tahap 1) & daftar tagihan + riwayat pembayaran (Tahap 2). */
    public function index(Request $request): View
    {
        $penempatanAktif = PenempatanKamar::with([
            'kamar',
            'penghuni',
            'tagihanSewa' => fn ($q) => $q->orderByDesc('periode_mulai')->orderByDesc('id'),
        ])->where('status_aktif', true)->orderBy('kamar_id')->get();

        $tarifAktif = PengaturanTarif::aktifPada();

        // Data JSON ringan untuk kalkulasi live preview & auto-fill di form Blade.
        $penempatanJson = $penempatanAktif->map(function (PenempatanKamar $p) {
            $lastTagihan = $p->tagihanSewa->first();
            $kwhLalu = $lastTagihan ? $lastTagihan->kwh_sekarang : $p->kwh_awal;
            $tunggakan = $lastTagihan && $lastTagihan->status_pembayaran === 'Belum Lunas'
                ? (float) $lastTagihan->sisa_tagihan
                : 0.0;

            return [
                'id' => $p->id,
                'label' => "Kamar {$p->kamar->nomor_kamar} ({$p->kamar->lokasi}) - {$p->penghuni->nama_lengkap}",
                'skema_sewa' => $p->skema_sewa,
                'tarif_sewa' => (float) $p->kamar->tarif_sewa,
                'kapasitas_maks' => (int) $p->kamar->kapasitas_maks,
                'jumlah_dewasa' => (int) $p->jumlah_dewasa,
                'hari_jatuh_tempo' => (int) $p->hari_jatuh_tempo,
                'sewa_dibayar_sampai' => $p->sewa_dibayar_sampai?->toDateString(),
                'kwh_lalu' => (int) $kwhLalu,
                'tunggakan' => $tunggakan,
            ];
        })->values();

        $query = TagihanSewa::with([
            'penempatanKamar.kamar',
            'penempatanKamar.penghuni',
            'pembayaran' => fn ($q) => $q->orderBy('tanggal_bayar')->orderBy('id'),
            'kuitansi',
        ])->orderByDesc('periode_mulai')->orderByDesc('id');

        if ($request->filled('status') && in_array($request->status, ['Belum Lunas', 'Lunas'], true)) {
            $query->where('status_pembayaran', $request->status);
        }

        if ($request->filled('bulan')) {
            $bulan = Carbon::createFromFormat('Y-m', $request->bulan);
            $query->whereBetween('periode_mulai', [
                $bulan->copy()->startOfMonth()->toDateString(),
                $bulan->copy()->endOfMonth()->toDateString(),
            ]);
        }

        $tagihanList = $query->get();

        $laporanMeteranPending = LaporanMeteran::with(['penempatanKamar.kamar', 'penempatanKamar.penghuni'])
            ->where('status', 'Menunggu Verifikasi')
            ->orderByDesc('tanggal_lapor')
            ->orderByDesc('id')
            ->get();

        $pemilik = $request->user()->pemilik;

        return view('pemilik.tagihan', compact('penempatanAktif', 'tarifAktif', 'penempatanJson', 'tagihanList', 'laporanMeteranPending', 'pemilik'));
    }

    /** Simpan tagihan baru beserta metadata kuitansi Tahap 1 (`BELUM LUNAS`). */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'penempatan_id' => ['required', 'exists:penempatan_kamar,id'],
            'periode_mulai' => ['required', 'date'],
            'periode_selesai' => ['required', 'date', 'after_or_equal:periode_mulai'],
            'tanggal_jatuh_tempo' => ['nullable', 'date'],
            'kwh_sekarang' => ['required', 'integer', 'min:0'],
            'biaya_sewa_override' => ['nullable', 'numeric', 'min:0'],
            'laporan_meteran_id' => ['nullable', 'exists:laporan_meteran,id'],
        ]);

        try {
            $tagihan = DB::transaction(function () use ($validated) {
                $penempatan = PenempatanKamar::with(['kamar'])
                    ->whereKey($validated['penempatan_id'])
                    ->lockForUpdate()
                    ->firstOrFail();

                if (! $penempatan->status_aktif) {
                    throw new \RuntimeException('Penempatan kamar sudah tidak aktif.');
                }

                // kWh bulan lalu wajib diambil otomatis dari sistem (tidak bisa diubah di form tagihan).
                $kwhLalu = $penempatan->kwhLaluOtomatis();
                if ((int) $validated['kwh_sekarang'] < $kwhLalu) {
                    throw new \RuntimeException("Angka meteran kWh bulan berjalan tidak boleh lebih kecil dari kWh bulan lalu ({$kwhLalu}).");
                }

                $periodeMulai = Carbon::parse($validated['periode_mulai']);
                $periodeSelesai = Carbon::parse($validated['periode_selesai']);

                $duplikat = TagihanSewa::where('penempatan_id', $penempatan->id)
                    ->whereDate('periode_mulai', $periodeMulai->toDateString())
                    ->whereDate('periode_selesai', $periodeSelesai->toDateString())
                    ->exists();
                if ($duplikat) {
                    throw new \RuntimeException('Tagihan untuk kamar dan periode tersebut sudah pernah dibuat.');
                }

                $tarif = PengaturanTarif::aktifPada($periodeSelesai->toDateString());
                if (! $tarif) {
                    throw new \RuntimeException('Pengaturan tarif dinamis belum tersedia.');
                }

                // D8: Skema Tahunan bulan 2-12 menagih biaya_sewa = 0 selama tercakup sewa_dibayar_sampai.
                if ($penempatan->skema_sewa === 'Tahunan') {
                    $biayaSewaDefault = $penempatan->isSewaTahunanTercakup($periodeMulai)
                        ? 0.0
                        : ((float) $penempatan->kamar->tarif_sewa * 12);
                } else {
                    $biayaSewaDefault = (float) $penempatan->kamar->tarif_sewa;
                }

                $biayaSewa = isset($validated['biaya_sewa_override']) && $validated['biaya_sewa_override'] !== ''
                    ? (float) $validated['biaya_sewa_override']
                    : $biayaSewaDefault;

                // Tunggakan diambil dari sisa_tagihan terakhir yang masih Belum Lunas.
                $lastUnpaid = TagihanSewa::where('penempatan_id', $penempatan->id)
                    ->where('status_pembayaran', 'Belum Lunas')
                    ->orderByDesc('periode_mulai')
                    ->orderByDesc('id')
                    ->first();
                $tunggakan = $lastUnpaid ? (float) $lastUnpaid->sisa_tagihan : 0.0;

                $tarifPerKwh = (float) $tarif->tarif_listrik_per_kwh;
                $biayaListrik = ($validated['kwh_sekarang'] - $kwhLalu) * $tarifPerKwh;

                $dewasaLebih = max(0, (int) $penempatan->jumlah_dewasa - (int) $penempatan->kamar->kapasitas_maks);
                $biayaTambahan = $dewasaLebih * (float) $tarif->biaya_tambahan_per_orang;

                $totalTagihan = $biayaSewa + $tunggakan + $biayaListrik + $biayaTambahan;

                // D6: tanggal_jatuh_tempo otomatis di-clamp ke akhir bulan jika tidak diedit manual.
                $jatuhTempo = ! empty($validated['tanggal_jatuh_tempo'])
                    ? Carbon::parse($validated['tanggal_jatuh_tempo'])
                    : $penempatan->hitungTanggalJatuhTempo($periodeMulai);

                $tagihan = TagihanSewa::create([
                    'penempatan_id' => $penempatan->id,
                    'periode_mulai' => $periodeMulai->toDateString(),
                    'periode_selesai' => $periodeSelesai->toDateString(),
                    'tanggal_jatuh_tempo' => $jatuhTempo->toDateString(),
                    'biaya_sewa' => $biayaSewa,
                    'tunggakan' => $tunggakan,
                    'kwh_lalu' => $kwhLalu,
                    'kwh_sekarang' => $validated['kwh_sekarang'],
                    'tarif_per_kwh' => $tarifPerKwh,
                    'biaya_listrik' => $biayaListrik,
                    'biaya_tambahan' => $biayaTambahan,
                    'total_tagihan' => $totalTagihan,
                    'jumlah_bayar' => 0,
                    'sisa_tagihan' => $totalTagihan,
                    'status_pembayaran' => $totalTagihan <= 0 ? 'Lunas' : 'Belum Lunas',
                ]);

                Kuitansi::create([
                    'tagihan_id' => $tagihan->id,
                    'nomor_kuitansi' => Kuitansi::generateNomor($periodeMulai),
                    'jenis_kuitansi' => $tagihan->status_pembayaran === 'Lunas' ? 'Bukti Pembayaran' : 'Tagihan',
                    'tanggal_terbit' => now()->toDateString(),
                    'format_gambar' => 'PNG',
                ]);

                if (! empty($validated['laporan_meteran_id'])) {
                    LaporanMeteran::whereKey($validated['laporan_meteran_id'])
                        ->where('penempatan_id', $penempatan->id)
                        ->update([
                            'status' => 'Disetujui',
                            'tagihan_id' => $tagihan->id,
                        ]);
                }

                return $tagihan;
            });
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage())->withInput();
        }

        return redirect()->route('pemilik.tagihan.index')
            ->with('success', 'Tagihan dan kuitansi digital berhasil dibuat.')
            ->with('open_kuitansi_id', $tagihan->id);
    }

    /**
     * Catat pembayaran baru ke tabel `pembayaran` (D2) dan perbarui status tagihan + kuitansi.
     */
    public function konfirmasiPembayaran(Request $request, TagihanSewa $tagihan): RedirectResponse
    {
        $validated = $request->validate([
            'nominal' => ['required', 'numeric', 'gt:0'],
            'metode_pembayaran' => ['required', Rule::in(['Tunai', 'Transfer'])],
            'tanggal_bayar' => ['required', 'date'],
            'catatan' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            DB::transaction(function () use ($validated, $tagihan, $request) {
                $locked = TagihanSewa::with(['penempatanKamar', 'kuitansi'])
                    ->whereKey($tagihan->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($locked->status_pembayaran === 'Lunas') {
                    throw new \RuntimeException('Tagihan ini sudah berstatus Lunas.');
                }

                $nominal = (float) $validated['nominal'];
                if ($nominal > (float) $locked->sisa_tagihan) {
                    throw new \RuntimeException(
                        'Nominal melebihi sisa tagihan (Rp '.number_format((float) $locked->sisa_tagihan, 0, ',', '.').').'
                    );
                }

                Pembayaran::create([
                    'tagihan_id' => $locked->id,
                    'nominal' => $nominal,
                    'metode_pembayaran' => $validated['metode_pembayaran'],
                    'tanggal_bayar' => $validated['tanggal_bayar'],
                    'catatan' => $validated['catatan'] ?? null,
                    'created_by' => $request->user()->id,
                ]);

                $totalBayar = (float) $locked->pembayaran()->sum('nominal');
                $sisa = max(0.0, (float) $locked->total_tagihan - $totalBayar);
                $lunas = $sisa <= 0.0;

                $locked->update([
                    'jumlah_bayar' => $totalBayar,
                    'sisa_tagihan' => $sisa,
                    'status_pembayaran' => $lunas ? 'Lunas' : 'Belum Lunas',
                ]);

                if ($lunas) {
                    $locked->kuitansi?->update([
                        'jenis_kuitansi' => 'Bukti Pembayaran',
                        'tanggal_terbit' => $validated['tanggal_bayar'],
                    ]);

                    // D8: perpanjang `sewa_dibayar_sampai` hanya saat tagihan tahunan yang memuat biaya sewa sudah Lunas.
                    $penempatan = $locked->penempatanKamar;
                    if ($penempatan->skema_sewa === 'Tahunan' && (float) $locked->biaya_sewa > 0) {
                        $batasBaru = $locked->periode_mulai->copy()->addYear()->subDay()->toDateString();
                        $penempatan->update(['sewa_dibayar_sampai' => $batasBaru]);
                    }
                }
            });
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Pembayaran berhasil dicatat dan status tagihan diperbarui.');
    }

    /** Pratinjau kuitansi digital (`K-01` Belum Lunas / `K-02` Lunas) & tombol kirim WA (`M-12`). */
    public function kuitansi(TagihanSewa $tagihan): View
    {
        $tagihan->load([
            'penempatanKamar.kamar',
            'penempatanKamar.penghuni',
            'pembayaran' => fn ($q) => $q->orderBy('tanggal_bayar')->orderBy('id'),
            'kuitansi',
        ]);
        $pemilik = auth()->user()->pemilik;

        return view('pemilik.kuitansi', compact('tagihan', 'pemilik'));
    }

    /** Tolak laporan meteran penghuni (mis. foto buram atau angka tidak cocok) beserta catatan. */
    public function tolakMeteran(Request $request, LaporanMeteran $laporan): RedirectResponse
    {
        $validated = $request->validate([
            'catatan_pemilik' => ['required', 'string', 'max:255'],
        ]);

        $laporan->update([
            'status' => 'Ditolak',
            'catatan_pemilik' => $validated['catatan_pemilik'],
        ]);

        return back()->with('success', 'Laporan meteran ditandai ditolak agar penghuni dapat mengirim ulang.');
    }

    /** Sajikan foto meteran listrik dari disk privat `meteran_private` (Pemilik atau pelapor saja). */
    public function showFotoMeteran(Request $request, LaporanMeteran $laporan): StreamedResponse
    {
        $user = $request->user();
        $allowed = $user->isPemilik() || $laporan->user_id === $user->id;

        abort_unless($allowed, 403, 'Anda tidak memiliki izin melihat foto meteran ini.');

        return SecureUpload::streamPrivateImage('meteran_private', $laporan->foto_meteran);
    }
}
