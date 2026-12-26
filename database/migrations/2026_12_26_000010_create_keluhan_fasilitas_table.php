<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Maintenance logbook keluhan fasilitas hybrid (portal sistem & rekap WhatsApp). */
    public function up(): void
    {
        Schema::create('keluhan_fasilitas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kamar_id')->constrained('kamar')->restrictOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete(); // NULL jika sumber WhatsApp
            $table->string('judul_keluhan', 120);
            $table->text('deskripsi');
            $table->enum('sumber_laporan', ['Sistem', 'WhatsApp'])->index();
            $table->date('tanggal_lapor')->index();
            $table->enum('status_penanganan', ['Pending', 'Sedang Diproses', 'Selesai'])->default('Pending')->index();
            $table->date('tanggal_selesai')->nullable();
            $table->text('catatan_perbaikan')->nullable();
            $table->timestamps();
        });
    }

    /** Hapus tabel keluhan_fasilitas. */
    public function down(): void
    {
        Schema::dropIfExists('keluhan_fasilitas');
    }
};
