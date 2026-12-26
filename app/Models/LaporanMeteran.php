<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Laporan angka dan foto meteran listrik mandiri oleh penghuni (D10). */
class LaporanMeteran extends Model
{
    protected $table = 'laporan_meteran';

    protected $fillable = [
        'penempatan_id',
        'user_id',
        'kwh_dilaporkan',
        'foto_meteran',
        'tanggal_lapor',
        'status',
        'catatan_pemilik',
        'tagihan_id',
    ];

    protected function casts(): array
    {
        return [
            'kwh_dilaporkan' => 'integer',
            'tanggal_lapor' => 'date',
        ];
    }

    /** Relasi ke penempatan kamar terkait. */
    public function penempatanKamar(): BelongsTo
    {
        return $this->belongsTo(PenempatanKamar::class, 'penempatan_id');
    }

    /** Relasi ke user penghuni pelapor. */
    public function pelapor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** Relasi ke tagihan sewa yang diterbitkan setelah verifikasi pemilik. */
    public function tagihanSewa(): BelongsTo
    {
        return $this->belongsTo(TagihanSewa::class, 'tagihan_id');
    }
}
