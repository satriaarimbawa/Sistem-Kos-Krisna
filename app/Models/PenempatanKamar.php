<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Kontrak / riwayat penempatan kamar.
 * Invariant:
 * - Maksimal 1 baris `status_aktif = true` per `kamar_id`.
 * - `sewa_dibayar_sampai` hanya maju 1 tahun setelah tagihan tahunan Lunas (D8).
 * - Checkout wajib seluruh tagihan pada penempatan ini Lunas (`sisa_tagihan == 0`) (D7).
 * Edge case: `hitungTanggalJatuhTempo()` melakukan clamp ke akhir bulan untuk tanggal 29/30/31 (D6).
 */
class PenempatanKamar extends Model
{
    protected $table = 'penempatan_kamar';

    protected $fillable = [
        'kamar_id',
        'penghuni_id',
        'skema_sewa',
        'tanggal_masuk',
        'hari_jatuh_tempo',
        'sewa_dibayar_sampai',
        'tanggal_keluar',
        'jumlah_dewasa',
        'jumlah_anak',
        'kwh_awal',
        'status_aktif',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_masuk' => 'date',
            'hari_jatuh_tempo' => 'integer',
            'sewa_dibayar_sampai' => 'date',
            'tanggal_keluar' => 'date',
            'jumlah_dewasa' => 'integer',
            'jumlah_anak' => 'integer',
            'kwh_awal' => 'integer',
            'status_aktif' => 'boolean',
        ];
    }

    /** Relasi ke kamar yang ditempati. */
    public function kamar(): BelongsTo
    {
        return $this->belongsTo(Kamar::class);
    }

    /** Relasi ke penghuni utama. */
    public function penghuni(): BelongsTo
    {
        return $this->belongsTo(Penghuni::class);
    }

    /** Relasi ke seluruh foto KTP penghuni dewasa pada penempatan ini. */
    public function fotoKtp(): HasMany
    {
        return $this->hasMany(FotoKtp::class, 'penempatan_id');
    }

    /** Relasi ke seluruh tagihan sewa & listrik pada penempatan ini. */
    public function tagihanSewa(): HasMany
    {
        return $this->hasMany(TagihanSewa::class, 'penempatan_id');
    }

    /** Relasi ke seluruh laporan meteran listrik mandiri penghuni (D10). */
    public function laporanMeteran(): HasMany
    {
        return $this->hasMany(LaporanMeteran::class, 'penempatan_id');
    }

    /** Ambil angka kWh bulan lalu otomatis dari tagihan terakhir atau kwh_awal saat masuk. */
    public function kwhLaluOtomatis(): int
    {
        $last = $this->tagihanSewa()
            ->orderByDesc('periode_mulai')
            ->orderByDesc('id')
            ->first();

        return $last ? (int) $last->kwh_sekarang : (int) $this->kwh_awal;
    }

    /** Hitung tanggal jatuh tempo untuk bulan periode tertentu dengan clamp akhir bulan (D6). */
    public function hitungTanggalJatuhTempo(Carbon $bulanAcuan): Carbon
    {
        $hari = min($this->hari_jatuh_tempo, $bulanAcuan->daysInMonth);

        return $bulanAcuan->copy()->day($hari);
    }

    /** Cek apakah sewa tahunan sudah tercakup (lunas di muka) untuk tanggal periode_mulai (D8). */
    public function isSewaTahunanTercakup(Carbon $periodeMulai): bool
    {
        return $this->skema_sewa === 'Tahunan'
            && $this->sewa_dibayar_sampai !== null
            && $periodeMulai->lessThanOrEqualTo($this->sewa_dibayar_sampai);
    }
}
