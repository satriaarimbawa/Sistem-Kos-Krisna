<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Metadata arsip kuitansi digital 2 tahap (format nomor: KWT/nomor/bulan/tahun — D7). */
    public function up(): void
    {
        Schema::create('kuitansi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tagihan_id')->unique()->constrained('tagihan_sewa')->cascadeOnDelete();
            $table->string('nomor_kuitansi', 40)->unique();
            $table->enum('jenis_kuitansi', ['Tagihan', 'Bukti Pembayaran'])->default('Tagihan');
            $table->date('tanggal_terbit');
            $table->string('file_gambar', 255)->nullable();
            $table->enum('format_gambar', ['PNG', 'JPG'])->default('PNG');
            $table->timestamps();
        });
    }

    /** Hapus tabel kuitansi. */
    public function down(): void
    {
        Schema::dropIfExists('kuitansi');
    }
};
