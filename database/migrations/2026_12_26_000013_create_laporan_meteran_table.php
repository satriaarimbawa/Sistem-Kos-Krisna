<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tabel laporan meteran listrik mandiri oleh penghuni untuk diverifikasi pemilik (D10).
     * Invariant: `foto_meteran` disimpan pada disk privat `meteran_private`, bukan `public/storage/`.
     * Edge case: pemilik tetap dapat mengoreksi angka kWh atau input manual jika penghuni belum melapor.
     */
    public function up(): void
    {
        Schema::create('laporan_meteran', function (Blueprint $table) {
            $table->id();
            $table->foreignId('penempatan_id')->constrained('penempatan_kamar')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedInteger('kwh_dilaporkan');
            $table->string('foto_meteran', 255);
            $table->date('tanggal_lapor')->index();
            $table->enum('status', ['Menunggu Verifikasi', 'Disetujui', 'Ditolak'])->default('Menunggu Verifikasi')->index();
            $table->string('catatan_pemilik', 255)->nullable();
            $table->foreignId('tagihan_id')->nullable()->constrained('tagihan_sewa')->nullOnDelete();
            $table->timestamps();
        });
    }

    /** Hapus tabel laporan_meteran. */
    public function down(): void
    {
        Schema::dropIfExists('laporan_meteran');
    }
};
