<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Log transaksi pembayaran per tagihan (D2 — mencegah histori bayar sebagian tertimpa).
     * Invariant:
     * - `nominal > 0` dan `<= sisa_tagihan` (dicek di DB::transaction + lockForUpdate).
     * - Laporan pemasukan wajib menggunakan `SUM(pembayaran.nominal)` berdasarkan `tanggal_bayar`
     *   agar tunggakan tidak pernah terhitung ganda.
     */
    public function up(): void
    {
        Schema::create('pembayaran', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tagihan_id')->constrained('tagihan_sewa')->restrictOnDelete();
            $table->decimal('nominal', 12, 2);
            $table->enum('metode_pembayaran', ['Tunai', 'Transfer']);
            $table->date('tanggal_bayar')->index();
            $table->string('catatan', 255)->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });
    }

    /** Hapus tabel pembayaran. */
    public function down(): void
    {
        Schema::dropIfExists('pembayaran');
    }
};
