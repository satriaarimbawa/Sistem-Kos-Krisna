<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Profil penghuni utama (penanggung jawab kamar). */
    public function up(): void
    {
        Schema::create('penghuni', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->string('nama_lengkap', 120);
            $table->string('no_whatsapp', 20); // Dinormalisasi berawalan 62 (D7)
            $table->boolean('status_aktif')->default(true)->index();
            $table->timestamps();
        });
    }

    /** Hapus tabel penghuni. */
    public function down(): void
    {
        Schema::dropIfExists('penghuni');
    }
};
