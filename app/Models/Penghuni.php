<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/** Profil penghuni kos (penanggung jawab kamar). */
class Penghuni extends Model
{
    protected $table = 'penghuni';

    protected $fillable = [
        'user_id',
        'nama_lengkap',
        'no_whatsapp',
        'status_aktif',
    ];

    protected function casts(): array
    {
        return [
            'status_aktif' => 'boolean',
        ];
    }

    /** Relasi ke akun login user penghuni. */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Riwayat seluruh penempatan kamar milik penghuni. */
    public function penempatanKamar(): HasMany
    {
        return $this->hasMany(PenempatanKamar::class);
    }

    /** Penempatan kamar yang sedang aktif saat ini (bila ada). */
    public function penempatanAktif(): HasOne
    {
        return $this->hasOne(PenempatanKamar::class)->where('status_aktif', true);
    }
}
