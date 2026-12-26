<?php

namespace App\Http\Controllers\Pemilik;

use App\Http\Controllers\Controller;
use App\Models\Kamar;
use App\Models\KeluhanFasilitas;
use App\Models\NotifikasiKeluhan;
use App\Models\Pembayaran;
use App\Models\TagihanSewa;
use Illuminate\View\View;

/** Dasbor ringkasan operasional pemilik kos & notifikasi keluhan baru (D-02 / M-02). */
class DasborController extends Controller
{
    public function index(): View
    {
        $today = now()->toDateString();
        $startOfMonth = now()->startOfMonth()->toDateString();
        $endOfMonth = now()->endOfMonth()->toDateString();

        $totalKamar = Kamar::count();
        $kamarTerisi = Kamar::where('status_kamar', 'Terisi')->count();
        $kamarKosong = $totalKamar - $kamarTerisi;

        $belumLunasQuery = TagihanSewa::where('status_pembayaran', 'Belum Lunas');
        $jumlahBelumLunas = (clone $belumLunasQuery)->count();
        $jumlahLewatJatuhTempo = (clone $belumLunasQuery)->whereDate('tanggal_jatuh_tempo', '<', $today)->count();

        // Pemasukan dihitung murni dari pembayaran riil berdasarkan tanggal_bayar (anti double counting).
        $pemasukanBulanIni = Pembayaran::whereBetween('tanggal_bayar', [$startOfMonth, $endOfMonth])->sum('nominal');

        $keluhanAktif = KeluhanFasilitas::whereIn('status_penanganan', ['Pending', 'Sedang Diproses'])->count();

        $notifKeluhanBaru = NotifikasiKeluhan::with(['keluhan.kamar'])
            ->where('user_id', auth()->id())
            ->where('status_baca', false)
            ->latest('waktu_kirim')
            ->get();

        $tagihanBelumLunas = TagihanSewa::with([
            'penempatanKamar.kamar',
            'penempatanKamar.penghuni',
            'pembayaran' => fn ($q) => $q->orderBy('tanggal_bayar')->orderBy('id'),
            'kuitansi',
        ])
            ->where('status_pembayaran', 'Belum Lunas')
            ->orderBy('tanggal_jatuh_tempo')
            ->paginate(5)
            ->withQueryString();

        $pemilik = auth()->user()->pemilik;

        return view('pemilik.dasbor', compact(
            'totalKamar',
            'kamarTerisi',
            'kamarKosong',
            'jumlahBelumLunas',
            'jumlahLewatJatuhTempo',
            'pemasukanBulanIni',
            'keluhanAktif',
            'notifKeluhanBaru',
            'tagihanBelumLunas',
            'pemilik',
        ));
    }
}
