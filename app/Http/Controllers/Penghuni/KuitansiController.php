<?php

namespace App\Http\Controllers\Penghuni;

use App\Http\Controllers\Controller;
use App\Models\Pemilik;
use App\Models\TagihanSewa;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Arsip & unduh kuitansi digital khusus kamar milik penghuni sendiri (D-10 / M-10).
 * Invariant (Anti-IDOR): seluruh query dan detail wajib dikunci ke `auth()->user()->penghuni->id`.
 */
class KuitansiController extends Controller
{
    /** Tampilkan daftar arsip kuitansi milik penghuni yang sedang login. */
    public function index(Request $request): View
    {
        $penghuni = $request->user()->penghuni;
        $tahun = $request->input('tahun');

        $query = TagihanSewa::with([
            'penempatanKamar.kamar',
            'penempatanKamar.penghuni',
            'pembayaran' => fn ($q) => $q->orderBy('tanggal_bayar')->orderBy('id'),
            'kuitansi',
        ])
            ->whereHas('penempatanKamar', fn ($q) => $q->where('penghuni_id', $penghuni?->id ?? 0))
            ->orderByDesc('periode_mulai')
            ->orderByDesc('id');

        if ($tahun && preg_match('/^\d{4}$/', (string) $tahun)) {
            $query->whereBetween('periode_mulai', ["{$tahun}-01-01", "{$tahun}-12-31"]);
        }

        $arsipList = $query->get();
        $pemilik = Pemilik::first();

        return view('penghuni.kuitansi-index', compact('arsipList', 'tahun', 'pemilik'));
    }

    /** Tampilkan pratinjau & tombol unduh PNG/JPG satu kuitansi (dengan cek kepemilikan anti-IDOR). */
    public function show(Request $request, TagihanSewa $tagihan): View
    {
        $penghuni = $request->user()->penghuni;
        $tagihan->load([
            'penempatanKamar.kamar',
            'penempatanKamar.penghuni',
            'pembayaran' => fn ($q) => $q->orderBy('tanggal_bayar')->orderBy('id'),
            'kuitansi',
        ]);

        abort_unless(
            $penghuni && $tagihan->penempatanKamar->penghuni_id === $penghuni->id,
            403,
            'Anda tidak memiliki izin mengakses kuitansi ini.'
        );

        $pemilik = Pemilik::first();

        return view('penghuni.kuitansi-show', compact('tagihan', 'pemilik'));
    }
}
