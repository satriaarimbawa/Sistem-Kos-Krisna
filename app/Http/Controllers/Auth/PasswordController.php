<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Fitur ganti password mandiri untuk Pemilik dan Penghuni (D7).
 * Invariant: wajib memverifikasi password lama (`current_password`) sebelum menyimpan password baru.
 */
class PasswordController extends Controller
{
    /** Tampilkan form ubah password sesuai layout role pengguna. */
    public function edit(Request $request): View
    {
        $layout = $request->user()->isPemilik() ? 'layouts.pemilik' : 'layouts.penghuni';

        return view('auth.password', compact('layout'));
    }

    /** Validasi dan simpan password baru (otomatis ter-hash via cast `hashed`). */
    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ], [
            'current_password.required' => 'Password lama wajib diisi.',
            'current_password.current_password' => 'Password lama tidak sesuai.',
            'password.required' => 'Password baru wajib diisi.',
            'password.min' => 'Password baru minimal 6 karakter.',
            'password.confirmed' => 'Konfirmasi password baru tidak cocok.',
        ]);

        $request->user()->update([
            'password' => $validated['password'],
        ]);

        return back()->with('success', 'Password berhasil diperbarui.');
    }
}
