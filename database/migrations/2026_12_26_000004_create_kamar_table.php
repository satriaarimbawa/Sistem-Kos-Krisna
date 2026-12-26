<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Master data kamar dinamis dengan kolom lokasi bangunan (D3, tanpa peta). */
    public function up(): void
    {
        Schema::create('kamar', function (Blueprint $table) {
            $table->id();
            $table->string('nomor_kamar', 20)->unique();
            $table->enum('lokasi', ['Lokasi 1', 'Lokasi 2'])->index();
            $table->decimal('tarif_sewa', 12, 2);
            $table->unsignedTinyInteger('kapasitas_maks')->default(2);
            $table->enum('status_kamar', ['Kosong', 'Terisi'])->default('Kosong')->index();
            $table->timestamps();
        });
    }

    /** Hapus tabel kamar. */
    public function down(): void
    {
        Schema::dropIfExists('kamar');
    }
};
