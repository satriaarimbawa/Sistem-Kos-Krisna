<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Profil pemilik kos & informasi rekening kuitansi digital. */
class Pemilik extends Model
{
    protected $table = 'pemilik';

    protected $fillable = [
        'user_id',
        'nama_pemilik',
        'no_whatsapp',
        'nama_bank',
        'no_rekening',
        'atas_nama_rekening',
        'alamat_kos',
    ];

    /** Relasi ke akun login user pemilik. */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
