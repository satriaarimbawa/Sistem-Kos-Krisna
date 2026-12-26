<?php

namespace App\Http\Controllers\Pemilik;

use App\Http\Controllers\Controller;
use App\Models\KeluhanFasilitas;
use App\Models\Pembayaran;
use App\Models\PenempatanKamar;
use App\Models\TagihanSewa;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Laporan rekapitulasi berkala bulanan/tahunan (D-08 / M-08).
 * Invariant: total pemasukan wajib dihitung dari `SUM(pembayaran.nominal)` berdasarkan
 * `tanggal_bayar` (bukan `total_tagihan`) agar tunggakan tidak pernah dihitung ganda.
 */
class LaporanController extends Controller
{
    public function index(Request $request): View
    {
        $jenis = $request->input('jenis', 'bulanan') === 'tahunan' ? 'tahunan' : 'bulanan';
        $bulan = $request->input('bulan', now()->format('Y-m'));
        $tahun = (int) $request->input('tahun', now()->year);
        $lokasi = in_array($request->input('lokasi'), ['Lokasi 1', 'Lokasi 2'], true)
            ? $request->input('lokasi')
            : null;

        if ($jenis === 'tahunan') {
            $startDate = Carbon::create($tahun, 1, 1)->startOfDay()->toDateString();
            $endDate = Carbon::create($tahun, 12, 31)->endOfDay()->toDateString();
            $labelPeriode = "Tahun {$tahun}";
        } else {
            $carbonBulan = Carbon::createFromFormat('Y-m', $bulan);
            $startDate = $carbonBulan->copy()->startOfMonth()->toDateString();
            $endDate = $carbonBulan->copy()->endOfMonth()->toDateString();
            $labelPeriode = $carbonBulan->translatedFormat('F Y');
        }

        // 1. Pemasukan riil berbasis tanggal_bayar (D2)
        $pembayaranQuery = Pembayaran::with(['tagihanSewa.penempatanKamar.kamar', 'tagihanSewa.penempatanKamar.penghuni'])
            ->whereBetween('tanggal_bayar', [$startDate, $endDate])
            ->orderBy('tanggal_bayar');

        if ($lokasi) {
            $pembayaranQuery->whereHas('tagihanSewa.penempatanKamar.kamar', fn ($q) => $q->where('lokasi', $lokasi));
        }

        $pembayaranList = $pembayaranQuery->get();
        $totalPemasukan = (float) $pembayaranList->sum('nominal');

        // 2. Tunggakan aktif saat ini
        $tunggakanQuery = TagihanSewa::where('status_pembayaran', 'Belum Lunas');
        if ($lokasi) {
            $tunggakanQuery->whereHas('penempatanKamar.kamar', fn ($q) => $q->where('lokasi', $lokasi));
        }
        $totalTunggakan = (float) $tunggakanQuery->sum('sisa_tagihan');

        // 3. Riwayat keluhan dalam periode
        $keluhanQuery = KeluhanFasilitas::with(['kamar'])
            ->whereBetween('tanggal_lapor', [$startDate, $endDate])
            ->orderBy('tanggal_lapor');
        if ($lokasi) {
            $keluhanQuery->whereHas('kamar', fn ($q) => $q->where('lokasi', $lokasi));
        }
        $keluhanList = $keluhanQuery->get();

        // 4. Data keluar-masuk penghuni dalam periode
        $masukQuery = PenempatanKamar::with(['kamar', 'penghuni'])
            ->whereBetween('tanggal_masuk', [$startDate, $endDate])
            ->orderBy('tanggal_masuk');
        $keluarQuery = PenempatanKamar::with(['kamar', 'penghuni'])
            ->whereNotNull('tanggal_keluar')
            ->whereBetween('tanggal_keluar', [$startDate, $endDate])
            ->orderBy('tanggal_keluar');

        if ($lokasi) {
            $masukQuery->whereHas('kamar', fn ($q) => $q->where('lokasi', $lokasi));
            $keluarQuery->whereHas('kamar', fn ($q) => $q->where('lokasi', $lokasi));
        }

        $penghuniMasuk = $masukQuery->get();
        $penghuniKeluar = $keluarQuery->get();

        return view('pemilik.laporan', compact(
            'jenis',
            'bulan',
            'tahun',
            'lokasi',
            'labelPeriode',
            'pembayaranList',
            'totalPemasukan',
            'totalTunggakan',
            'keluhanList',
            'penghuniMasuk',
            'penghuniKeluar',
        ));
    }
}
