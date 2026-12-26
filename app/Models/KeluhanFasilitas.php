<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/** Maintenance logbook keluhan fasilitas hybrid (portal sistem & rekap WhatsApp). */
class KeluhanFasilitas extends Model
{
    protected $table = 'keluhan_fasilitas';

    protected $fillable = [
        'kamar_id',
        'user_id',
        'judul_keluhan',
        'deskripsi',
        'foto_bukti',
        'sumber_laporan',
        'tanggal_lapor',
        'status_penanganan',
        'tanggal_selesai',
        'catatan_perbaikan',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_lapor' => 'date',
            'tanggal_selesai' => 'date',
        ];
    }

    /** Relasi ke kamar tempat kerusakan terjadi. */
    public function kamar(): BelongsTo
    {
        return $this->belongsTo(Kamar::class);
    }

    /** Relasi ke akun penghuni pelapor (null bila diinput pemilik dari WhatsApp). */
    public function pelapor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** Relasi 1:1 ke notifikasi dasbor pemilik (khusus sumber Sistem). */
    public function notifikasi(): HasOne
    {
        return $this->hasOne(NotifikasiKeluhan::class, 'keluhan_id');
    }
}
