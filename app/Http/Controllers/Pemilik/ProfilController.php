<?php

namespace App\Http\Controllers\Pemilik;

use App\Http\Controllers\Controller;
use App\Support\PhoneHelper;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Kelola profil pemilik kos dan info rekening untuk cetakan kuitansi digital (D-03 / M-03). */
class ProfilController extends Controller
{
    /** Tampilkan form profil & rekening pemilik. */
    public function edit(Request $request): View
    {
        $pemilik = $request->user()->pemilik;

        return view('pemilik.profil', compact('pemilik'));
    }

    /** Simpan perubahan profil pemilik dan normalisasi nomor WhatsApp ke awalan 62. */
    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nama_pemilik' => ['required', 'string', 'max:120'],
            'no_whatsapp' => ['required', 'string', 'max:20'],
            'nama_bank' => ['required', 'string', 'max:60'],
            'no_rekening' => ['required', 'string', 'max:40'],
            'atas_nama_rekening' => ['required', 'string', 'max:120'],
            'alamat_kos' => ['required', 'string', 'max:255'],
        ]);

        $wa = PhoneHelper::normalizeWhatsapp($validated['no_whatsapp']);
        if (strlen($wa) < 11 || strlen($wa) > 15) {
            return back()->withErrors(['no_whatsapp' => 'Nomor WhatsApp tidak valid (11–15 digit setelah awalan 62).'])->withInput();
        }

        $validated['no_whatsapp'] = $wa;
        $request->user()->pemilik()->updateOrCreate(
            ['user_id' => $request->user()->id],
            $validated
        );

        return back()->with('success', 'Profil pemilik dan informasi rekening berhasil disimpan.');
    }
}
