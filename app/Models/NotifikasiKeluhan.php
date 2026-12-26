<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Notifikasi dasbor pemilik ketika penghuni mengirim keluhan lewat sistem. */
class NotifikasiKeluhan extends Model
{
    protected $table = 'notifikasi_keluhan';

    protected $fillable = [
        'keluhan_id',
        'user_id',
        'status_baca',
        'waktu_kirim',
    ];

    protected function casts(): array
    {
        return [
            'status_baca' => 'boolean',
            'waktu_kirim' => 'datetime',
        ];
    }

    /** Relasi ke data keluhan fasilitas terkait. */
    public function keluhan(): BelongsTo
    {
        return $this->belongsTo(KeluhanFasilitas::class, 'keluhan_id');
    }

    /** Relasi ke user pemilik penerima notifikasi. */
    public function penerima(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
