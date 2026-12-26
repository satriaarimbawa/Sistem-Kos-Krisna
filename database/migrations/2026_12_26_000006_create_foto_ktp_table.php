<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Arsip foto KTP setiap penghuni dewasa.
     * Invariant: `file_path` hanya menyimpan path relatif di disk privat `ktp_private`
     * (`storage/app/private/ktp/`), tidak boleh disimpan ke `public/storage/`.
     * Edge case: anak-anak tidak wajib diunggah foto KTP-nya.
     */
    public function up(): void
    {
        Schema::create('foto_ktp', function (Blueprint $table) {
            $table->id();
            $table->foreignId('penempatan_id')->constrained('penempatan_kamar')->cascadeOnDelete();
            $table->string('nama_dewasa', 120);
            $table->string('file_path', 255);
            $table->date('tanggal_unggah');
            $table->timestamps();
        });
    }

    /** Hapus tabel foto_ktp. */
    public function down(): void
    {
        Schema::dropIfExists('foto_ktp');
    }
};
