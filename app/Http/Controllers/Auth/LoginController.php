<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Autentikasi berbasis `username` untuk Pemilik dan Penghuni Kos.
 * Invariant:
 * - Autentikasi wajib memeriksa `is_active => true` (bukan email).
 * - Session diregenerasi setelah login sukses (anti session fixation).
 * Edge case: akun penghuni yang sudah checkout (`is_active = false`) ditolak dengan pesan jelas.
 */
class LoginController extends Controller
{
    /** Tampilkan halaman login. */
    public function showLoginForm(): View|RedirectResponse
    {
        if (Auth::check()) {
            return $this->redirectByRole(Auth::user()->role);
        }

        return view('auth.login');
    }

    /** Proses autentikasi pengguna menggunakan username & password. */
    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'username' => ['required', 'string', 'max:60'],
            'password' => ['required', 'string'],
        ], [
            'username.required' => 'Username wajib diisi.',
            'password.required' => 'Password wajib diisi.',
        ]);

        $attempt = Auth::attempt([
            'username' => trim($credentials['username']),
            'password' => $credentials['password'],
            'is_active' => true,
        ], $request->boolean('remember'));

        if (! $attempt) {
            return back()
                ->withErrors(['username' => 'Username atau password salah, atau akun sudah tidak aktif.'])
                ->onlyInput('username');
        }

        $request->session()->regenerate();

        return $this->redirectByRole(Auth::user()->role);
    }

    /** Akhiri sesi pengguna dengan aman. */
    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('status', 'Anda telah keluar dari sistem.');
    }

    /** Arahkan pengguna ke beranda sesuai role. */
    protected function redirectByRole(string $role): RedirectResponse
    {
        return $role === 'pemilik'
            ? redirect()->route('pemilik.dasbor')
            : redirect()->route('penghuni.beranda');
    }
}
