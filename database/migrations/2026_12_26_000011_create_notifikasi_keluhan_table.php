<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Notifikasi dasbor pemilik untuk keluhan yang masuk dari portal penghuni. */
    public function up(): void
    {
        Schema::create('notifikasi_keluhan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('keluhan_id')->unique()->constrained('keluhan_fasilitas')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->boolean('status_baca')->default(false)->index();
            $table->timestamp('waktu_kirim')->useCurrent();
            $table->timestamps();
        });
    }

    /** Hapus tabel notifikasi_keluhan. */
    public function down(): void
    {
        Schema::dropIfExists('notifikasi_keluhan');
    }
};
