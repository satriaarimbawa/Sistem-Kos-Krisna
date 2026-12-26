<?php

namespace App\Http\Controllers\Penghuni;

use App\Http\Controllers\Controller;
use App\Models\KeluhanFasilitas;
use App\Models\NotifikasiKeluhan;
use App\Models\User;
use App\Support\SecureUpload;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Pengajuan & pemantauan status keluhan fasilitas oleh penghuni (D-11 / M-11).
 * Invariant: setiap pengajuan baru dari sistem otomatis membuat baris `notifikasi_keluhan`
 * untuk Pemilik Kos dalam satu transaksi database.
 */
class KeluhanController extends Controller
{
    /** Tampilkan form pengajuan keluhan dan riwayat keluhan milik penghuni sendiri. */
    public function index(Request $request): View
    {
        $penghuni = $request->user()->penghuni;
        $penempatan = $penghuni?->penempatanAktif()->with('kamar')->first();

        $riwayatKeluhan = KeluhanFasilitas::with('kamar')
            ->where(function ($q) use ($request, $penempatan) {
                $q->where('user_id', $request->user()->id);
                if ($penempatan) {
                    $q->orWhere(function ($q2) use ($penempatan) {
                        $q2->where('kamar_id', $penempatan->kamar_id)
                            ->where('sumber_laporan', 'WhatsApp')
                            ->whereDate('tanggal_lapor', '>=', $penempatan->tanggal_masuk->toDateString());
                    });
                }
            })
            ->orderByDesc('tanggal_lapor')
            ->orderByDesc('id')
            ->get();

        return view('penghuni.keluhan', compact('penempatan', 'riwayatKeluhan'));
    }

    /** Simpan laporan keluhan baru (status Pending) dan kirim notifikasi ke pemilik kos. */
    public function store(Request $request): RedirectResponse
    {
        $penempatan = $request->user()->penghuni?->penempatanAktif()->first();
        if (! $penempatan) {
            return back()->with('error', 'Anda belum memiliki penempatan kamar aktif.');
        }

        $validated = $request->validate([
            'judul_keluhan' => ['required', 'string', 'max:120'],
            'deskripsi' => ['required', 'string', 'max:1000'],
            'foto_bukti' => SecureUpload::imageRules(true),
        ], [
            'judul_keluhan.required' => 'Judul keluhan wajib diisi.',
            'deskripsi.required' => 'Deskripsi kerusakan wajib diisi.',
            'foto_bukti.required' => 'Foto bukti kerusakan wajib diambil atau diunggah.',
            'foto_bukti.image' => 'Bukti kerusakan harus berupa berkas gambar (JPG/PNG/WEBP).',
            'foto_bukti.max' => 'Ukuran foto bukti maksimal 2 MB.',
        ]);

        $fotoPath = $request->file('foto_bukti')->store('kamar_'.$penempatan->kamar_id, 'keluhan_private');

        DB::transaction(function () use ($request, $penempatan, $validated, $fotoPath) {
            $keluhan = KeluhanFasilitas::create([
                'kamar_id' => $penempatan->kamar_id,
                'user_id' => $request->user()->id,
                'judul_keluhan' => $validated['judul_keluhan'],
                'deskripsi' => $validated['deskripsi'],
                'foto_bukti' => $fotoPath,
                'sumber_laporan' => 'Sistem',
                'tanggal_lapor' => now()->toDateString(),
                'status_penanganan' => 'Pending',
            ]);

            $pemilik = User::where('role', 'pemilik')->where('is_active', true)->first();
            if ($pemilik) {
                NotifikasiKeluhan::create([
                    'keluhan_id' => $keluhan->id,
                    'user_id' => $pemilik->id,
                    'status_baca' => false,
                    'waktu_kirim' => now(),
                ]);
            }
        });

        return back()->with('success', 'Laporan keluhan berhasil dikirim ke Pemilik Kos dengan status Pending.');
    }
}
