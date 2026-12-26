<?php

namespace App\Http\Controllers\Pemilik;

use App\Http\Controllers\Controller;
use App\Models\Kamar;
use App\Models\KeluhanFasilitas;
use App\Models\NotifikasiKeluhan;
use App\Support\SecureUpload;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Maintenance logbook keluhan fasilitas hybrid (portal sistem & rekap WA — D-07 / M-07). */
class KeluhanController extends Controller
{
    /** Tampilkan logbook keluhan dengan filter status & sumber. */
    public function index(Request $request): View
    {
        $query = KeluhanFasilitas::with(['kamar', 'pelapor.penghuni', 'notifikasi'])
            ->orderByDesc('tanggal_lapor')
            ->orderByDesc('id');

        if ($request->filled('status') && in_array($request->status, ['Pending', 'Sedang Diproses', 'Selesai'], true)) {
            $query->where('status_penanganan', $request->status);
        }

        if ($request->filled('sumber') && in_array($request->sumber, ['Sistem', 'WhatsApp'], true)) {
            $query->where('sumber_laporan', $request->sumber);
        }

        $keluhanList = $query->get();
        $kamarList = Kamar::orderBy('nomor_kamar')->get();

        return view('pemilik.keluhan', compact('keluhanList', 'kamarList'));
    }

    /** Input rekap keluhan manual dari WhatsApp (user_id & foto_bukti nullable). */
    public function storeWhatsapp(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'kamar_id' => ['required', 'exists:kamar,id'],
            'judul_keluhan' => ['required', 'string', 'max:120'],
            'deskripsi' => ['required', 'string'],
            'tanggal_lapor' => ['required', 'date'],
            'foto_bukti' => SecureUpload::imageRules(false),
        ]);

        $fotoPath = $request->hasFile('foto_bukti')
            ? $request->file('foto_bukti')->store('kamar_'.$validated['kamar_id'], 'keluhan_private')
            : null;

        KeluhanFasilitas::create([
            'kamar_id' => $validated['kamar_id'],
            'user_id' => null,
            'judul_keluhan' => $validated['judul_keluhan'],
            'deskripsi' => $validated['deskripsi'],
            'foto_bukti' => $fotoPath,
            'sumber_laporan' => 'WhatsApp',
            'tanggal_lapor' => $validated['tanggal_lapor'],
            'status_penanganan' => 'Pending',
        ]);

        return back()->with('success', 'Rekap keluhan dari WhatsApp berhasil dicatat.');
    }

    /**
     * Sajikan foto bukti kerusakan dari disk privat `keluhan_private`.
     * Invariant (Anti-IDOR): hanya Pemilik Kos atau penghuni pelapor yang boleh membuka berkas.
     */
    public function showFoto(Request $request, KeluhanFasilitas $keluhan): StreamedResponse
    {
        $user = $request->user();
        $isOwner = $user->isPemilik();
        $isReporter = $keluhan->user_id !== null && $keluhan->user_id === $user->id;

        abort_unless($isOwner || $isReporter, 403, 'Anda tidak memiliki izin melihat foto bukti ini.');

        return SecureUpload::streamPrivateImage('keluhan_private', $keluhan->foto_bukti);
    }

    /** Perbarui status penanganan keluhan beserta tanggal selesai & catatan perbaikan. */
    public function updateStatus(Request $request, KeluhanFasilitas $keluhan): RedirectResponse
    {
        $validated = $request->validate([
            'status_penanganan' => ['required', Rule::in(['Pending', 'Sedang Diproses', 'Selesai'])],
            'tanggal_selesai' => ['nullable', 'date'],
            'catatan_perbaikan' => ['nullable', 'string'],
        ]);

        if ($validated['status_penanganan'] === 'Selesai' && empty($validated['tanggal_selesai'])) {
            $validated['tanggal_selesai'] = now()->toDateString();
        }

        $keluhan->update($validated);
        $keluhan->notifikasi?->update(['status_baca' => true]);

        return back()->with('success', 'Status penanganan keluhan berhasil diperbarui.');
    }

    /** Buka satu notifikasi keluhan, tandai terbaca, lalu redirect ke item keluhan di logbook. */
    public function openNotification(Request $request, NotifikasiKeluhan $notifikasi): RedirectResponse
    {
        abort_unless($notifikasi->user_id === $request->user()->id, 403);
        $notifikasi->update(['status_baca' => true]);

        return redirect()->to(route('pemilik.keluhan.index').'#keluhan-'.$notifikasi->keluhan_id);
    }

    /** Tandai satu notifikasi keluhan sebagai sudah dibaca tanpa pindah halaman. */
    public function markNotificationRead(Request $request, NotifikasiKeluhan $notifikasi): RedirectResponse
    {
        abort_unless($notifikasi->user_id === $request->user()->id, 403);
        $notifikasi->update(['status_baca' => true]);

        return back();
    }
}
