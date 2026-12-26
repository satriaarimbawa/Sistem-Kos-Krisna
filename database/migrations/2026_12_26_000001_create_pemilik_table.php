<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Profil pemilik kos dan informasi rekening yang tampil di kuitansi digital. */
    public function up(): void
    {
        Schema::create('pemilik', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->string('nama_pemilik', 120);
            $table->string('no_whatsapp', 20); // Dinormalisasi berawalan 62 (D7)
            $table->string('nama_bank', 60);
            $table->string('no_rekening', 40);
            $table->string('atas_nama_rekening', 120);
            $table->string('alamat_kos', 255);
            $table->timestamps();
        });
    }

    /** Hapus tabel pemilik. */
    public function down(): void
    {
        Schema::dropIfExists('pemilik');
    }
};
