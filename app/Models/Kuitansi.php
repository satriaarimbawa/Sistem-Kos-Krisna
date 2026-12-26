<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Metadata arsip kuitansi digital 2 tahap (`Tagihan` -> `Bukti Pembayaran`).
 * Invariant: nomor kuitansi mengikuti format `KWT/nomor/bulan/tahun` urut per bulan (D7),
 * contoh: `KWT/001/12/2026`.
 */
class Kuitansi extends Model
{
    protected $table = 'kuitansi';

    protected $fillable = [
        'tagihan_id',
        'nomor_kuitansi',
        'jenis_kuitansi',
        'tanggal_terbit',
        'file_gambar',
        'format_gambar',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_terbit' => 'date',
        ];
    }

    /** Relasi ke tagihan sewa terkait. */
    public function tagihanSewa(): BelongsTo
    {
        return $this->belongsTo(TagihanSewa::class, 'tagihan_id');
    }

    /** Bangkitkan nomor kuitansi unik berformat `KWT/001/12/2026` untuk bulan terkait. */
    public static function generateNomor(Carbon $tanggal): string
    {
        $suffix = sprintf('/%02d/%04d', $tanggal->month, $tanggal->year);

        $last = static::query()
            ->where('nomor_kuitansi', 'like', 'KWT/%'.$suffix)
            ->orderByDesc('id')
            ->value('nomor_kuitansi');

        $nextSeq = 1;
        if ($last && preg_match('/^KWT\/(\d+)\//', $last, $matches)) {
            $nextSeq = ((int) $matches[1]) + 1;
        }

        return sprintf('KWT/%03d%s', $nextSeq, $suffix);
    }
}
