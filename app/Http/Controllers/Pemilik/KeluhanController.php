<?php

namespace App\Http\Controllers\Pemilik;

use App\Http\Controllers\Controller;
use App\Models\Kamar;
use App\Models\KeluhanFasilitas;
use App\Models\NotifikasiKeluhan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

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

        // Tandai notifikasi keluhan sistem sudah dibaca saat pemilik membuka logbook.
        NotifikasiKeluhan::where('user_id', $request->user()->id)
            ->where('status_baca', false)
            ->update(['status_baca' => true]);

        return view('pemilik.keluhan', compact('keluhanList', 'kamarList'));
    }

    /** Input rekap keluhan manual dari WhatsApp (user_id nullable). */
    public function storeWhatsapp(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'kamar_id' => ['required', 'exists:kamar,id'],
            'judul_keluhan' => ['required', 'string', 'max:120'],
            'deskripsi' => ['required', 'string'],
            'tanggal_lapor' => ['required', 'date'],
        ]);

        KeluhanFasilitas::create(array_merge($validated, [
            'user_id' => null,
            'sumber_laporan' => 'WhatsApp',
            'status_penanganan' => 'Pending',
        ]));

        return back()->with('success', 'Rekap keluhan dari WhatsApp berhasil dicatat.');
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
}
