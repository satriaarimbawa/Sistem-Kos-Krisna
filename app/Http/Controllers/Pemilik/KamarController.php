<?php

namespace App\Http\Controllers\Pemilik;

use App\Http\Controllers\Controller;
use App\Models\Kamar;
use App\Models\PengaturanTarif;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** CRUD master data kamar (Lokasi 1 / Lokasi 2) & pengaturan tarif dinamis (D-04 / M-04). */
class KamarController extends Controller
{
    /** Tampilkan daftar kamar beserta filter lokasi/status dan pengaturan tarif aktif. */
    public function index(Request $request): View
    {
        $query = Kamar::query()->orderBy('nomor_kamar');

        if ($request->filled('lokasi') && in_array($request->lokasi, ['Lokasi 1', 'Lokasi 2'], true)) {
            $query->where('lokasi', $request->lokasi);
        }

        if ($request->filled('status') && in_array($request->status, ['Kosong', 'Terisi'], true)) {
            $query->where('status_kamar', $request->status);
        }

        $kamarList = $query->with('penempatanAktif.penghuni')->paginate(8)->withQueryString();
        $tarifAktif = PengaturanTarif::aktifPada();
        $riwayatTarif = PengaturanTarif::orderByDesc('berlaku_mulai')->orderByDesc('id')->limit(5)->get();

        return view('pemilik.kamar', compact('kamarList', 'tarifAktif', 'riwayatTarif'));
    }

    /** Simpan kamar baru. */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nomor_kamar' => ['required', 'string', 'max:20', 'unique:kamar,nomor_kamar'],
            'lokasi' => ['required', Rule::in(['Lokasi 1', 'Lokasi 2'])],
            'tarif_sewa' => ['required', 'numeric', 'min:0'],
            'kapasitas_maks' => ['required', 'integer', 'min:1', 'max:10'],
        ]);

        Kamar::create(array_merge($validated, ['status_kamar' => 'Kosong']));

        return back()->with('success', "Kamar {$validated['nomor_kamar']} berhasil ditambahkan.");
    }

    /** Perbarui data kamar (tanpa mengubah tagihan lama yang sudah tersimpan snapshot). */
    public function update(Request $request, Kamar $kamar): RedirectResponse
    {
        $validated = $request->validate([
            'nomor_kamar' => ['required', 'string', 'max:20', Rule::unique('kamar', 'nomor_kamar')->ignore($kamar->id)],
            'lokasi' => ['required', Rule::in(['Lokasi 1', 'Lokasi 2'])],
            'tarif_sewa' => ['required', 'numeric', 'min:0'],
            'kapasitas_maks' => ['required', 'integer', 'min:1', 'max:10'],
        ]);

        $kamar->update($validated);

        return back()->with('success', "Data Kamar {$kamar->nomor_kamar} berhasil diperbarui.");
    }

    /** Hapus kamar hanya jika kosong dan belum memiliki riwayat penempatan/keluhan. */
    public function destroy(Kamar $kamar): RedirectResponse
    {
        if ($kamar->status_kamar === 'Terisi' || $kamar->penempatanKamar()->exists() || $kamar->keluhanFasilitas()->exists()) {
            return back()->with('error', 'Kamar tidak dapat dihapus karena masih terisi atau memiliki riwayat data.');
        }

        $kamar->delete();

        return back()->with('success', 'Kamar berhasil dihapus.');
    }

    /** Simpan baris tarif dinamis baru (tidak mengubah riwayat tagihan lama). */
    public function storeTarif(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'tarif_listrik_per_kwh' => ['required', 'numeric', 'min:0'],
            'biaya_tambahan_per_orang' => ['required', 'numeric', 'min:0'],
            'berlaku_mulai' => ['required', 'date'],
        ]);

        PengaturanTarif::create(array_merge($validated, [
            'user_id' => $request->user()->id,
        ]));

        return back()->with('success', 'Pengaturan tarif dinamis baru berhasil disimpan.');
    }
}
