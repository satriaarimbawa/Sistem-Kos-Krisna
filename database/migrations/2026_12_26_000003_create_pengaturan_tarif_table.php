<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Riwayat tarif listrik per kWh dan biaya tambahan >2 dewasa (tarif dinamis). */
    public function up(): void
    {
        Schema::create('pengaturan_tarif', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->decimal('tarif_listrik_per_kwh', 12, 2);
            $table->decimal('biaya_tambahan_per_orang', 12, 2);
            $table->date('berlaku_mulai')->index();
            $table->timestamps();
        });
    }

    /** Hapus tabel pengaturan_tarif. */
    public function down(): void
    {
        Schema::dropIfExists('pengaturan_tarif');
    }
};
