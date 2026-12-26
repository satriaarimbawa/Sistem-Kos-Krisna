<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Tagihan sewa & listrik per periode.
 * Invariant:
 * - `biaya_listrik = (kwh_sekarang - kwh_lalu) * tarif_per_kwh` dengan `kwh_sekarang >= kwh_lalu`.
 * - `total_tagihan = biaya_sewa + tunggakan + biaya_listrik + biaya_tambahan`.
 * - `jumlah_bayar` selalu selaras dengan `SUM(pembayaran.nominal)`.
 * - `sisa_tagihan = max(0, total_tagihan - jumlah_bayar)`; status `Lunas` saat `sisa_tagihan == 0`.
 * Edge case: tagihan dianggap lewat jatuh tempo bila `status_pembayaran === 'Belum Lunas'`
 * dan `tanggal_jatuh_tempo < today()` (D6).
 */
class TagihanSewa extends Model
{
    protected $table = 'tagihan_sewa';

    protected $fillable = [
        'penempatan_id',
        'periode_mulai',
        'periode_selesai',
        'tanggal_jatuh_tempo',
        'biaya_sewa',
        'tunggakan',
        'kwh_lalu',
        'kwh_sekarang',
        'tarif_per_kwh',
        'biaya_listrik',
        'biaya_tambahan',
        'total_tagihan',
        'jumlah_bayar',
        'sisa_tagihan',
        'status_pembayaran',
    ];

    protected function casts(): array
    {
        return [
            'periode_mulai' => 'date',
            'periode_selesai' => 'date',
            'tanggal_jatuh_tempo' => 'date',
            'biaya_sewa' => 'decimal:2',
            'tunggakan' => 'decimal:2',
            'kwh_lalu' => 'integer',
            'kwh_sekarang' => 'integer',
            'tarif_per_kwh' => 'decimal:2',
            'biaya_listrik' => 'decimal:2',
            'biaya_tambahan' => 'decimal:2',
            'total_tagihan' => 'decimal:2',
            'jumlah_bayar' => 'decimal:2',
            'sisa_tagihan' => 'decimal:2',
        ];
    }

    /** Relasi ke penempatan kamar yang ditagih. */
    public function penempatanKamar(): BelongsTo
    {
        return $this->belongsTo(PenempatanKamar::class, 'penempatan_id');
    }

    /** Riwayat seluruh pembayaran (uang masuk) untuk tagihan ini (D2). */
    public function pembayaran(): HasMany
    {
        return $this->hasMany(Pembayaran::class, 'tagihan_id');
    }

    /** Relasi 1:1 ke metadata kuitansi digital. */
    public function kuitansi(): HasOne
    {
        return $this->hasOne(Kuitansi::class, 'tagihan_id');
    }

    /** Cek apakah tagihan ini sudah melewati tanggal jatuh tempo dan belum lunas (D6). */
    public function isLewatJatuhTempo(): bool
    {
        return $this->status_pembayaran === 'Belum Lunas'
            && $this->tanggal_jatuh_tempo !== null
            && $this->tanggal_jatuh_tempo->isBefore(now()->startOfDay());
    }
}
