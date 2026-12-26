<?php

namespace App\Http\Controllers\Pemilik;

use App\Http\Controllers\Controller;
use App\Models\FotoKtp;
use App\Models\Kamar;
use App\Models\PenempatanKamar;
use App\Models\Penghuni;
use App\Models\User;
use App\Support\PhoneHelper;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Kelola penghuni baru, arsip foto KTP dewasa (privat), pembuatan akun otomatis,
 * perubahan jumlah dewasa/KTP tengah kontrak, reset password, dan checkout.
 * Invariant:
 * - Foto KTP hanya disimpan ke disk privat `ktp_private` (`storage/app/private/ktp/`).
 * - Check-in menjalankan `DB::transaction` + `lockForUpdate()` pada kamar agar tidak ada 2 penghuni aktif di 1 kamar.
 * - Username otomatis dijamin unik (bukan sekadar `kamar01`) agar aman saat penghuni lama keluar dan baru masuk.
 * - Checkout wajib seluruh tagihan pada penempatan berstatus Lunas (`sisa_tagihan == 0`) (D7).
 */
class PenghuniController extends Controller
{
    /** Tampilkan daftar penghuni aktif, riwayat checkout, dan form check-in kamar kosong. */
    public function index(): View
    {
        $penempatanAktif = PenempatanKamar::with(['kamar', 'penghuni.user', 'fotoKtp', 'tagihanSewa'])
            ->where('status_aktif', true)
            ->orderBy('kamar_id')
            ->get();

        $riwayatKeluar = PenempatanKamar::with(['kamar', 'penghuni'])
            ->where('status_aktif', false)
            ->orderByDesc('tanggal_keluar')
            ->limit(15)
            ->get();

        $kamarKosong = Kamar::where('status_kamar', 'Kosong')->orderBy('nomor_kamar')->get();

        return view('pemilik.penghuni', compact('penempatanAktif', 'riwayatKeluar', 'kamarKosong'));
    }

    /** Simpan penghuni baru, unggah foto KTP dewasa, buat akun otomatis, & tandai kamar Terisi. */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'kamar_id' => ['required', 'exists:kamar,id'],
            'nama_lengkap' => ['required', 'string', 'max:120'],
            'no_whatsapp' => ['required', 'string', 'max:20'],
            'skema_sewa' => ['required', Rule::in(['Bulanan', 'Tahunan'])],
            'tanggal_masuk' => ['required', 'date'],
            'hari_jatuh_tempo' => ['nullable', 'integer', 'min:1', 'max:31'],
            'kwh_awal' => ['required', 'integer', 'min:0'],
            'jumlah_dewasa' => ['required', 'integer', 'min:1', 'max:10'],
            'jumlah_anak' => ['required', 'integer', 'min:0', 'max:10'],
            'ktp_nama' => ['required', 'array', 'min:1'],
            'ktp_nama.*' => ['required', 'string', 'max:120'],
            'ktp_foto' => ['required', 'array', 'min:1'],
            'ktp_foto.*' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        if (count($validated['ktp_foto']) < (int) $validated['jumlah_dewasa']) {
            return back()->withErrors(['ktp_foto' => 'Foto KTP wajib diunggah untuk setiap penghuni dewasa.'])->withInput();
        }

        $wa = PhoneHelper::normalizeWhatsapp($validated['no_whatsapp']);
        if (strlen($wa) < 11 || strlen($wa) > 15) {
            return back()->withErrors(['no_whatsapp' => 'Nomor WhatsApp tidak valid (11–15 digit setelah awalan 62).'])->withInput();
        }

        $plainPassword = 'KK'.random_int(100000, 999999);

        try {
            $result = DB::transaction(function () use ($validated, $wa, $plainPassword, $request) {
                $kamar = Kamar::whereKey($validated['kamar_id'])->lockForUpdate()->firstOrFail();

                if ($kamar->status_kamar !== 'Kosong' || $kamar->penempatanAktif()->exists()) {
                    throw new \RuntimeException("Kamar {$kamar->nomor_kamar} sudah terisi.");
                }

                $username = $this->generateUniqueUsername($kamar->nomor_kamar, $validated['nama_lengkap']);

                $user = User::create([
                    'username' => $username,
                    'password' => $plainPassword,
                    'role' => 'penghuni',
                    'is_active' => true,
                ]);

                $penghuni = Penghuni::create([
                    'user_id' => $user->id,
                    'nama_lengkap' => $validated['nama_lengkap'],
                    'no_whatsapp' => $wa,
                    'status_aktif' => true,
                ]);

                $tglMasuk = Carbon::parse($validated['tanggal_masuk']);
                $hariJatuhTempo = $validated['hari_jatuh_tempo'] ?: $tglMasuk->day;

                $penempatan = PenempatanKamar::create([
                    'kamar_id' => $kamar->id,
                    'penghuni_id' => $penghuni->id,
                    'skema_sewa' => $validated['skema_sewa'],
                    'tanggal_masuk' => $tglMasuk->toDateString(),
                    'hari_jatuh_tempo' => $hariJatuhTempo,
                    'jumlah_dewasa' => $validated['jumlah_dewasa'],
                    'jumlah_anak' => $validated['jumlah_anak'],
                    'kwh_awal' => $validated['kwh_awal'],
                    'status_aktif' => true,
                ]);

                foreach ($request->file('ktp_foto') as $idx => $file) {
                    $path = $file->store('penempatan_'.$penempatan->id, 'ktp_private');
                    FotoKtp::create([
                        'penempatan_id' => $penempatan->id,
                        'nama_dewasa' => $validated['ktp_nama'][$idx] ?? $validated['nama_lengkap'],
                        'file_path' => $path,
                        'tanggal_unggah' => now()->toDateString(),
                    ]);
                }

                $kamar->update(['status_kamar' => 'Terisi']);

                return [
                    'username' => $username,
                    'password' => $plainPassword,
                    'nama' => $penghuni->nama_lengkap,
                    'kamar' => $kamar->nomor_kamar,
                    'wa' => $wa,
                ];
            });
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage())->withInput();
        }

        return back()
            ->with('success', "Penghuni {$result['nama']} berhasil ditempatkan di Kamar {$result['kamar']}.")
            ->with('akun_baru', $result);
    }

    /** Ubah jumlah dewasa/anak, hari jatuh tempo, atau skema sewa pada penempatan aktif (D6, D7). */
    public function updatePenempatan(Request $request, PenempatanKamar $penempatan): RedirectResponse
    {
        $validated = $request->validate([
            'jumlah_dewasa' => ['required', 'integer', 'min:1', 'max:10'],
            'jumlah_anak' => ['required', 'integer', 'min:0', 'max:10'],
            'hari_jatuh_tempo' => ['required', 'integer', 'min:1', 'max:31'],
            'skema_sewa' => ['required', Rule::in(['Bulanan', 'Tahunan'])],
        ]);

        $penempatan->update($validated);

        return back()->with('success', 'Data penempatan kamar berhasil diperbarui.');
    }

    /** Tambah foto KTP dewasa susulan (mis. saat penghuni dewasa bertambah di tengah kontrak). */
    public function storeKtp(Request $request, PenempatanKamar $penempatan): RedirectResponse
    {
        $validated = $request->validate([
            'nama_dewasa' => ['required', 'string', 'max:120'],
            'file_ktp' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $path = $request->file('file_ktp')->store('penempatan_'.$penempatan->id, 'ktp_private');
        FotoKtp::create([
            'penempatan_id' => $penempatan->id,
            'nama_dewasa' => $validated['nama_dewasa'],
            'file_path' => $path,
            'tanggal_unggah' => now()->toDateString(),
        ]);

        return back()->with('success', 'Foto KTP dewasa tambahan berhasil diunggah.');
    }

    /** Sajikan berkas foto KTP dari disk privat (khusus Pemilik Kos). */
    public function showKtp(FotoKtp $fotoKtp): StreamedResponse
    {
        abort_unless(Storage::disk('ktp_private')->exists($fotoKtp->file_path), 404);

        return Storage::disk('ktp_private')->response($fotoKtp->file_path);
    }

    /** Hapus berkas foto KTP dari disk privat dan basis data. */
    public function destroyKtp(FotoKtp $fotoKtp): RedirectResponse
    {
        Storage::disk('ktp_private')->delete($fotoKtp->file_path);
        $fotoKtp->delete();

        return back()->with('success', 'Foto KTP berhasil dihapus.');
    }

    /** Reset password akun penghuni menjadi password acak baru (ditampilkan sekali). */
    public function resetPassword(Penghuni $penghuni): RedirectResponse
    {
        $newPassword = 'KK'.random_int(100000, 999999);
        $penghuni->user->update(['password' => $newPassword]);

        return back()
            ->with('success', "Password akun {$penghuni->user->username} berhasil direset.")
            ->with('akun_baru', [
                'username' => $penghuni->user->username,
                'password' => $newPassword,
                'nama' => $penghuni->nama_lengkap,
                'kamar' => $penghuni->penempatanAktif?->kamar?->nomor_kamar ?? '-',
                'wa' => $penghuni->no_whatsapp,
            ]);
    }

    /**
     * Proses checkout penghuni.
     * Invariant (D7): checkout DITOLAK bila masih ada tagihan dengan `sisa_tagihan > 0`.
     */
    public function checkout(PenempatanKamar $penempatan): RedirectResponse
    {
        try {
            DB::transaction(function () use ($penempatan) {
                $locked = PenempatanKamar::with(['kamar', 'penghuni.user'])
                    ->whereKey($penempatan->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $sisaTunggakan = $locked->tagihanSewa()
                    ->where('status_pembayaran', 'Belum Lunas')
                    ->sum('sisa_tagihan');

                if ($sisaTunggakan > 0) {
                    throw new \RuntimeException(
                        'Checkout ditolak! Penghuni masih memiliki sisa tagihan belum lunas sebesar Rp '
                        .number_format((float) $sisaTunggakan, 0, ',', '.').'.'
                    );
                }

                $locked->update([
                    'status_aktif' => false,
                    'tanggal_keluar' => now()->toDateString(),
                ]);

                $locked->penghuni->update(['status_aktif' => false]);
                $locked->penghuni->user->update(['is_active' => false]);
                $locked->kamar->update(['status_kamar' => 'Kosong']);
            });
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Penghuni berhasil checkout, akun dinonaktifkan, dan kamar kembali Kosong.');
    }

    /** Bangkitkan username unik berformat `k{nomor}_{nama}` (anti bentrok antar generasi penghuni). */
    protected function generateUniqueUsername(string $nomorKamar, string $namaLengkap): string
    {
        $firstWord = Str::lower(Str::slug(Str::before($namaLengkap.' ', ' '), ''));
        $base = 'k'.strtolower($nomorKamar).'_'.Str::limit($firstWord ?: 'penghuni', 12, '');
        $username = $base;
        $counter = 1;

        while (User::where('username', $username)->exists()) {
            $counter++;
            $username = $base.$counter;
        }

        return $username;
    }
}
