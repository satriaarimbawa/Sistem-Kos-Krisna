<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tabel kontrak / riwayat penempatan kamar.
     * Invariant:
     * - Maksimal 1 baris `status_aktif = true` per `kamar_id` (dijaga DB::transaction + lockForUpdate).
     * - `hari_jatuh_tempo` (1-31) default dari DAY(tanggal_masuk) dan tidak mengubah `tanggal_masuk` asli (D6).
     * - `sewa_dibayar_sampai` hanya maju 1 tahun setelah tagihan tahunan berstatus Lunas (D8).
     * - Checkout wajib semua tagihan lunas (`sisa_tagihan == 0`) (D7).
     * Edge case: `kwh_awal` mencegah tagihan listrik pertama melonjak dari 0 kWh (D7).
     */
    public function up(): void
    {
        Schema::create('penempatan_kamar', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kamar_id')->constrained('kamar')->restrictOnDelete();
            $table->foreignId('penghuni_id')->constrained('penghuni')->restrictOnDelete();
            $table->enum('skema_sewa', ['Bulanan', 'Tahunan']);
            $table->date('tanggal_masuk')->index();
            $table->unsignedTinyInteger('hari_jatuh_tempo');
            $table->date('sewa_dibayar_sampai')->nullable();
            $table->date('tanggal_keluar')->nullable()->index();
            $table->unsignedTinyInteger('jumlah_dewasa')->default(1);
            $table->unsignedTinyInteger('jumlah_anak')->default(0);
            $table->unsignedInteger('kwh_awal')->default(0);
            $table->boolean('status_aktif')->default(true)->index();
            $table->timestamps();
        });
    }

    /** Hapus tabel penempatan_kamar. */
    public function down(): void
    {
        Schema::dropIfExists('penempatan_kamar');
    }
};
