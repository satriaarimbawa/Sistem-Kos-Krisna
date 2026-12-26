<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tagihan sewa & listrik per periode.
     * Invariant:
     * - `tarif_per_kwh` dan `biaya_sewa` adalah snapshot saat tagihan dibuat.
     * - `kwh_sekarang >= kwh_lalu`.
     * - `jumlah_bayar` adalah cache dari `SUM(pembayaran.nominal)` dan `sisa_tagihan = max(0, total_tagihan - jumlah_bayar)`.
     * - UNIQUE(penempatan_id, periode_mulai, periode_selesai) mencegah tagihan ganda di periode sama.
     * Edge case:
     * - `tanggal_jatuh_tempo` di-clamp ke akhir bulan: min(hari_jatuh_tempo, daysInMonth) (D6).
     * - Skema Tahunan bulan 2-12 menagih `biaya_sewa = 0` selama `periode_mulai <= sewa_dibayar_sampai` (D8).
     */
    public function up(): void
    {
        Schema::create('tagihan_sewa', function (Blueprint $table) {
            $table->id();
            $table->foreignId('penempatan_id')->constrained('penempatan_kamar')->restrictOnDelete();
            $table->date('periode_mulai');
            $table->date('periode_selesai');
            $table->date('tanggal_jatuh_tempo')->index();
            $table->decimal('biaya_sewa', 12, 2);
            $table->decimal('tunggakan', 12, 2)->default(0);
            $table->unsignedInteger('kwh_lalu');
            $table->unsignedInteger('kwh_sekarang');
            $table->decimal('tarif_per_kwh', 12, 2);
            $table->decimal('biaya_listrik', 12, 2);
            $table->decimal('biaya_tambahan', 12, 2)->default(0);
            $table->decimal('total_tagihan', 12, 2);
            $table->decimal('jumlah_bayar', 12, 2)->default(0);
            $table->decimal('sisa_tagihan', 12, 2);
            $table->enum('status_pembayaran', ['Belum Lunas', 'Lunas'])->default('Belum Lunas')->index();
            $table->timestamps();

            $table->unique(['penempatan_id', 'periode_mulai', 'periode_selesai'], 'uq_tagihan_penempatan_periode');
        });
    }

    /** Hapus tabel tagihan_sewa. */
    public function down(): void
    {
        Schema::dropIfExists('tagihan_sewa');
    }
};
