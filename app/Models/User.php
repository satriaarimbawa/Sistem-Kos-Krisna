<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * Akun login induk (supertype untuk Pemilik & Penghuni).
 * Invariant: login menggunakan `username` (bukan email) dan wajib memeriksa `is_active === true`.
 * Edge case: akun penghuni yang sudah checkout (`is_active = false`) tidak boleh dapat masuk.
 */
class User extends Authenticatable
{
    use Notifiable;

    protected $fillable = [
        'username',
        'password',
        'role',
        'is_active',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    /** Relasi 1:1 ke profil pemilik kos. */
    public function pemilik(): HasOne
    {
        return $this->hasOne(Pemilik::class);
    }

    /** Relasi 1:1 ke profil penghuni kos. */
    public function penghuni(): HasOne
    {
        return $this->hasOne(Penghuni::class);
    }

    /** Relasi 1:N ke riwayat pengaturan tarif yang dibuat pemilik. */
    public function pengaturanTarif(): HasMany
    {
        return $this->hasMany(PengaturanTarif::class);
    }

    /** Relasi 1:N ke pembayaran yang dicatat oleh pemilik. */
    public function pembayaranDicatat(): HasMany
    {
        return $this->hasMany(Pembayaran::class, 'created_by');
    }

    /** Relasi 1:N ke keluhan fasilitas yang diajukan penghuni lewat sistem. */
    public function keluhanDiajukan(): HasMany
    {
        return $this->hasMany(KeluhanFasilitas::class);
    }

    /** Relasi 1:N ke notifikasi keluhan yang diterima pemilik. */
    public function notifikasiKeluhan(): HasMany
    {
        return $this->hasMany(NotifikasiKeluhan::class);
    }

    /** Cek apakah user berperan sebagai pemilik kos. */
    public function isPemilik(): bool
    {
        return $this->role === 'pemilik';
    }

    /** Cek apakah user berperan sebagai penghuni kos. */
    public function isPenghuni(): bool
    {
        return $this->role === 'penghuni';
    }
}
