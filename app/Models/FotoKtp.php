<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Arsip foto KTP penghuni dewasa pada disk privat `ktp_private`.
 * Invariant: `file_path` tidak boleh berada di `public/storage/` dan hanya boleh disajikan
 * melalui controller route dengan middleware `auth` + `role:pemilik`.
 */
class FotoKtp extends Model
{
    protected $table = 'foto_ktp';

    protected $fillable = [
        'penempatan_id',
        'nama_dewasa',
        'file_path',
        'tanggal_unggah',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_unggah' => 'date',
        ];
    }

    /** Relasi ke penempatan kamar terkait. */
    public function penempatanKamar(): BelongsTo
    {
        return $this->belongsTo(PenempatanKamar::class, 'penempatan_id');
    }
}
