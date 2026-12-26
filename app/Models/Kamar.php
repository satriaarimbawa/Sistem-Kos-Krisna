<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/** Master data kamar kos (dinamis, dengan kolom lokasi Lokasi 1 / Lokasi 2). */
class Kamar extends Model
{
    protected $table = 'kamar';

    protected $fillable = [
        'nomor_kamar',
        'lokasi',
        'tarif_sewa',
        'kapasitas_maks',
        'status_kamar',
    ];

    protected function casts(): array
    {
        return [
            'tarif_sewa' => 'decimal:2',
            'kapasitas_maks' => 'integer',
        ];
    }

    /** Riwayat seluruh penempatan pada kamar ini. */
    public function penempatanKamar(): HasMany
    {
        return $this->hasMany(PenempatanKamar::class);
    }

    /** Penempatan yang sedang aktif pada kamar ini (bila terisi). */
    public function penempatanAktif(): HasOne
    {
        return $this->hasOne(PenempatanKamar::class)->where('status_aktif', true);
    }

    /** Riwayat keluhan fasilitas yang terjadi pada kamar ini. */
    public function keluhanFasilitas(): HasMany
    {
        return $this->hasMany(KeluhanFasilitas::class);
    }
}
