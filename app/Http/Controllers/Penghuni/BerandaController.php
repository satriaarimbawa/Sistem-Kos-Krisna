<?php

namespace App\Http\Controllers\Penghuni;

use App\Http\Controllers\Controller;
use App\Models\LaporanMeteran;
use App\Models\Pemilik;
use App\Models\TagihanSewa;
use App\Support\SecureUpload;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Beranda portal penghuni: info kamar, tagihan terbaru, rekening pemilik,
 * serta setor angka & foto meteran listrik mandiri untuk diverifikasi pemilik (D-09 / M-09 / D10).
 */
class BerandaController extends Controller
{
    public function index(Request $request): View
    {
        $penghuni = $request->user()->penghuni;
        $penempatan = $penghuni?->penempatanAktif()->with('kamar')->first();

        $tagihanTerbaru = null;
        $kwhLaluOtomatis = 0;
        $laporanTerakhir = null;

        if ($penempatan) {
            $tagihanTerbaru = TagihanSewa::with(['kuitansi', 'pembayaran'])
                ->where('penempatan_id', $penempatan->id)
                ->orderByDesc('periode_mulai')
                ->orderByDesc('id')
                ->first();

            $kwhLaluOtomatis = $penempatan->kwhLaluOtomatis();
            $laporanTerakhir = $penempatan->laporanMeteran()->latest('id')->first();
        }

        $pemilik = Pemilik::first();

        return view('penghuni.beranda', compact(
            'penghuni',
            'penempatan',
            'tagihanTerbaru',
            'kwhLaluOtomatis',
            'laporanTerakhir',
            'pemilik'
        ));
    }

    /**
     * Simpan laporan angka & foto meteran mandiri dari penghuni (D10).
     * Invariant: `kwh_dilaporkan >= kwhLaluOtomatis` dan foto disimpan di disk privat `meteran_private`.
     */
    public function storeMeteran(Request $request): RedirectResponse
    {
        $penempatan = $request->user()->penghuni?->penempatanAktif()->first();
        if (! $penempatan) {
            return back()->with('error', 'Anda belum memiliki penempatan kamar aktif.');
        }

        $kwhLalu = $penempatan->kwhLaluOtomatis();

        $validated = $request->validate([
            'kwh_dilaporkan' => ['required', 'integer', "min:{$kwhLalu}"],
            'foto_meteran' => SecureUpload::imageRules(true),
        ], [
            'kwh_dilaporkan.min' => "Angka meteran tidak boleh lebih kecil dari kWh bulan lalu ({$kwhLalu}).",
            'foto_meteran.required' => 'Foto meteran listrik wajib diambil atau diunggah.',
        ]);

        $path = $request->file('foto_meteran')->store('penempatan_'.$penempatan->id, 'meteran_private');

        LaporanMeteran::create([
            'penempatan_id' => $penempatan->id,
            'user_id' => $request->user()->id,
            'kwh_dilaporkan' => $validated['kwh_dilaporkan'],
            'foto_meteran' => $path,
            'tanggal_lapor' => now()->toDateString(),
            'status' => 'Menunggu Verifikasi',
        ]);

        return back()->with('success', 'Angka dan foto meteran berhasil dikirim ke Pemilik Kos untuk diverifikasi.');
    }
}
