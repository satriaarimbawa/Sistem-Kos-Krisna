<?php

namespace App\Http\Controllers\Penghuni;

use App\Http\Controllers\Controller;
use App\Models\Pemilik;
use App\Models\TagihanSewa;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Beranda portal penghuni: info kamar, tagihan terbaru, jatuh tempo & rekening pemilik (D-09 / M-09). */
class BerandaController extends Controller
{
    public function index(Request $request): View
    {
        $penghuni = $request->user()->penghuni;
        $penempatan = $penghuni?->penempatanAktif()->with('kamar')->first();

        $tagihanTerbaru = null;
        if ($penempatan) {
            $tagihanTerbaru = TagihanSewa::with(['kuitansi', 'pembayaran'])
                ->where('penempatan_id', $penempatan->id)
                ->orderByDesc('periode_mulai')
                ->orderByDesc('id')
                ->first();
        }

        $pemilik = Pemilik::first();

        return view('penghuni.beranda', compact('penghuni', 'penempatan', 'tagihanTerbaru', 'pemilik'));
    }
}
