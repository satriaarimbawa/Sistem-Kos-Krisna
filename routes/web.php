<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\Pemilik\DasborController;
use App\Http\Controllers\Pemilik\KamarController;
use App\Http\Controllers\Pemilik\KeluhanController;
use App\Http\Controllers\Pemilik\LaporanController;
use App\Http\Controllers\Pemilik\PenghuniController;
use App\Http\Controllers\Pemilik\ProfilController;
use App\Http\Controllers\Pemilik\TagihanController;
use App\Http\Controllers\Penghuni\BerandaController;
use App\Http\Controllers\Penghuni\KeluhanController as PenghuniKeluhanController;
use App\Http\Controllers\Penghuni\KuitansiController as PenghuniKuitansiController;
use Illuminate\Support\Facades\Route;

// Redirect root sesuai role jika sudah masuk, atau ke halaman login.
Route::get('/', function () {
    if (auth()->check()) {
        return auth()->user()->isPemilik()
            ? redirect()->route('pemilik.dasbor')
            : redirect()->route('penghuni.beranda');
    }

    return redirect()->route('login');
})->name('home');

// Autentikasi (Publik)
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->name('login.post');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

    // Ganti password mandiri (Pemilik & Penghuni — D7)
    Route::get('/ubah-password', [PasswordController::class, 'edit'])->name('password.edit');
    Route::put('/ubah-password', [PasswordController::class, 'update'])->name('password.update');

    // Akses privat foto bukti kerusakan keluhan (Pemilik & penghuni pelapor — D9)
    Route::get('/keluhan/{keluhan}/foto', [KeluhanController::class, 'showFoto'])->name('keluhan.foto');

    // Akses privat foto meteran listrik mandiri (Pemilik & penghuni pelapor — D10)
    Route::get('/meteran/{laporan}/foto', [TagihanController::class, 'showFotoMeteran'])->name('meteran.foto');
});

// Portal Pemilik Kos (Admin Utama)
Route::middleware(['auth', 'role:pemilik'])
    ->prefix('pemilik')
    ->name('pemilik.')
    ->group(function () {
        // Dasbor & Notifikasi (D-02)
        Route::get('/dasbor', [DasborController::class, 'index'])->name('dasbor');

        // Profil & Rekening Kuitansi (D-03)
        Route::get('/profil', [ProfilController::class, 'edit'])->name('profil.edit');
        Route::put('/profil', [ProfilController::class, 'update'])->name('profil.update');

        // Master Kamar & Tarif Dinamis (D-04)
        Route::get('/kamar', [KamarController::class, 'index'])->name('kamar.index');
        Route::post('/kamar', [KamarController::class, 'store'])->name('kamar.store');
        Route::put('/kamar/{kamar}', [KamarController::class, 'update'])->name('kamar.update');
        Route::delete('/kamar/{kamar}', [KamarController::class, 'destroy'])->name('kamar.destroy');
        Route::post('/tarif', [KamarController::class, 'storeTarif'])->name('tarif.store');

        // Penghuni, Foto KTP Privat, Akun Otomatis & Checkout (D-05)
        Route::get('/penghuni', [PenghuniController::class, 'index'])->name('penghuni.index');
        Route::post('/penghuni', [PenghuniController::class, 'store'])->name('penghuni.store');
        Route::put('/penempatan/{penempatan}', [PenghuniController::class, 'updatePenempatan'])->name('penempatan.update');
        Route::post('/penempatan/{penempatan}/ktp', [PenghuniController::class, 'storeKtp'])->name('penempatan.ktp.store');
        Route::get('/ktp/{fotoKtp}', [PenghuniController::class, 'showKtp'])->name('ktp.show');
        Route::delete('/ktp/{fotoKtp}', [PenghuniController::class, 'destroyKtp'])->name('ktp.destroy');
        Route::post('/penghuni/{penghuni}/reset-password', [PenghuniController::class, 'resetPassword'])->name('penghuni.reset-password');
        Route::post('/penempatan/{penempatan}/checkout', [PenghuniController::class, 'checkout'])->name('penempatan.checkout');

        // Transaksi Tagihan, Konfirmasi Pembayaran & Kuitansi WA (D-06, M-12, K-01, K-02)
        Route::get('/tagihan', [TagihanController::class, 'index'])->name('tagihan.index');
        Route::post('/tagihan', [TagihanController::class, 'store'])->name('tagihan.store');
        Route::post('/tagihan/{tagihan}/bayar', [TagihanController::class, 'konfirmasiPembayaran'])->name('tagihan.bayar');
        Route::get('/tagihan/{tagihan}/kuitansi', [TagihanController::class, 'kuitansi'])->name('tagihan.kuitansi');
        Route::post('/meteran/{laporan}/tolak', [TagihanController::class, 'tolakMeteran'])->name('meteran.tolak');

        // Maintenance Logbook Keluhan Hybrid (D-07)
        Route::get('/keluhan', [KeluhanController::class, 'index'])->name('keluhan.index');
        Route::post('/keluhan/whatsapp', [KeluhanController::class, 'storeWhatsapp'])->name('keluhan.whatsapp');
        Route::put('/keluhan/{keluhan}/status', [KeluhanController::class, 'updateStatus'])->name('keluhan.status');
        Route::get('/notifikasi/{notifikasi}/buka', [KeluhanController::class, 'openNotification'])->name('notifikasi.buka');
        Route::post('/notifikasi/{notifikasi}/baca', [KeluhanController::class, 'markNotificationRead'])->name('notifikasi.baca');

        // Laporan Rekapitulasi Berkala (D-08)
        Route::get('/laporan', [LaporanController::class, 'index'])->name('laporan.index');
    });

// Portal Penghuni Kos
Route::middleware(['auth', 'role:penghuni'])
    ->prefix('penghuni')
    ->name('penghuni.')
    ->group(function () {
        Route::get('/beranda', [BerandaController::class, 'index'])->name('beranda');
        Route::post('/meteran', [BerandaController::class, 'storeMeteran'])->name('meteran.store');
        Route::get('/kuitansi', [PenghuniKuitansiController::class, 'index'])->name('kuitansi.index');
        Route::get('/kuitansi/{tagihan}', [PenghuniKuitansiController::class, 'show'])->name('kuitansi.show');
        Route::get('/keluhan', [PenghuniKeluhanController::class, 'index'])->name('keluhan.index');
        Route::post('/keluhan', [PenghuniKeluhanController::class, 'store'])->name('keluhan.store');
    });
