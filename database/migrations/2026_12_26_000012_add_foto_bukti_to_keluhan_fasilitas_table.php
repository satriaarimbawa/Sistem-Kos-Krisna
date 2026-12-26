<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tambah kolom foto_bukti untuk bukti kerusakan fasilitas (D9).
     * Invariant: path disimpan relatif di disk privat `keluhan_private` (`storage/app/private/keluhan/`).
     * Edge case: nullable agar rekap manual dari WhatsApp tetap bisa dicatat tanpa foto.
     */
    public function up(): void
    {
        Schema::table('keluhan_fasilitas', function (Blueprint $table) {
            $table->string('foto_bukti', 255)->nullable()->after('deskripsi');
        });
    }

    /** Hapus kolom foto_bukti dari keluhan_fasilitas. */
    public function down(): void
    {
        Schema::table('keluhan_fasilitas', function (Blueprint $table) {
            $table->dropColumn('foto_bukti');
        });
    }
};
