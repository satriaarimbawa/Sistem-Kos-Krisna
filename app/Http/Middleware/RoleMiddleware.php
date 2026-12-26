<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Middleware otorisasi berbasis role (RBAC) & status aktif akun.
 * Invariant:
 * - Pengguna wajib terautentikasi dan memiliki `is_active === true`.
 * - Role pengguna wajib cocok dengan parameter route (`pemilik` atau `penghuni`).
 * Edge case: jika penghuni baru saja di-checkout saat sesinya masih terbuka,
 * middleware langsung memaksa logout dan redirect ke halaman login.
 */
class RoleMiddleware
{
    public function handle(Request $request, Closure $next, string $role): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->route('login');
        }

        if (! $user->is_active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')
                ->withErrors(['username' => 'Akun Anda sudah tidak aktif. Silakan hubungi Pemilik Kos.']);
        }

        if ($user->role !== $role) {
            abort(403, 'Anda tidak memiliki izin untuk mengakses halaman ini.');
        }

        return $next($request);
    }
}
