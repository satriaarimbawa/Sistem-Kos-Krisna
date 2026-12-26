<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Riwayat tarif listrik per kWh dan biaya tambahan >2 dewasa (tarif dinamis). */
class PengaturanTarif extends Model
{
    protected $table = 'pengaturan_tarif';

    protected $fillable = [
        'user_id',
        'tarif_listrik_per_kwh',
        'biaya_tambahan_per_orang',
        'berlaku_mulai',
    ];

    protected function casts(): array
    {
        return [
            'tarif_listrik_per_kwh' => 'decimal:2',
            'biaya_tambahan_per_orang' => 'decimal:2',
            'berlaku_mulai' => 'date',
        ];
    }

    /** Relasi ke pemilik yang mengubah tarif. */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Ambil tarif aktif terbaru berdasarkan tanggal acuan (default hari ini). */
    public static function aktifPada(?string $tanggal = null): ?self
    {
        $acuan = $tanggal ?? now()->toDateString();

        return static::query()
            ->whereDate('berlaku_mulai', '<=', $acuan)
            ->orderByDesc('berlaku_mulai')
            ->orderByDesc('id')
            ->first();
    }
}
