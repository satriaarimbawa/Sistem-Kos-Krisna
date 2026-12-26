<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Log transaksi pembayaran per tagihan (D2).
 * Invariant:
 * - Setiap insert pembayaran wajib dijalankan di dalam DB::transaction + lockForUpdate() pada tagihan_sewa.
 * - `nominal > 0` dan `nominal <= sisa_tagihan` saat transaksi dicatat.
 * - Laporan pemasukan kas wajib menjumlahkan `nominal` berdasarkan `tanggal_bayar` (bukan `total_tagihan`).
 */
class Pembayaran extends Model
{
    protected $table = 'pembayaran';

    protected $fillable = [
        'tagihan_id',
        'nominal',
        'metode_pembayaran',
        'tanggal_bayar',
        'catatan',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'nominal' => 'decimal:2',
            'tanggal_bayar' => 'date',
        ];
    }

    /** Relasi ke tagihan sewa yang dibayar. */
    public function tagihanSewa(): BelongsTo
    {
        return $this->belongsTo(TagihanSewa::class, 'tagihan_id');
    }

    /** Relasi ke user pemilik yang mencatat pembayaran. */
    public function pencatat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
