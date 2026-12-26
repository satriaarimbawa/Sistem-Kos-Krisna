<?php

namespace Database\Seeders;

use App\Models\Kamar;
use App\Models\KeluhanFasilitas;
use App\Models\Kuitansi;
use App\Models\NotifikasiKeluhan;
use App\Models\Pembayaran;
use App\Models\Pemilik;
use App\Models\PenempatanKamar;
use App\Models\PengaturanTarif;
use App\Models\Penghuni;
use App\Models\TagihanSewa;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Seeder awal untuk lingkungan development & pengujian Kos Krisna Denpasar.
 * Nilai tarif default mengikuti Proposal TA (Rp2.500/kWh & Rp150.000/orang >2 dewasa).
 * Semua nomor WhatsApp dinormalisasi berawalan 62 (D7).
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Akun & Profil Pemilik Kos (default dev: pemilik / password)
        $pemilikUser = User::create([
            'username' => 'pemilik',
            'password' => Hash::make('password'),
            'role' => 'pemilik',
            'is_active' => true,
        ]);

        Pemilik::create([
            'user_id' => $pemilikUser->id,
            'nama_pemilik' => 'Ibu Ni Wayan Krisna',
            'no_whatsapp' => '6281234567890',
            'nama_bank' => 'Bank BCA',
            'no_rekening' => '1234567890',
            'atas_nama_rekening' => 'Ni Wayan Krisna',
            'alamat_kos' => 'Jl. Tegal Dukuh III No.25, Padangsambian Kaja, Denpasar Barat',
        ]);

        // 2. Pengaturan Tarif Awal (acuan resmi Proposal)
        PengaturanTarif::create([
            'user_id' => $pemilikUser->id,
            'tarif_listrik_per_kwh' => 2500,
            'biaya_tambahan_per_orang' => 150000,
            'berlaku_mulai' => '2026-01-01',
        ]);

        // 3. Master 20 Kamar (Lokasi 1: 15 kamar @600rb, Lokasi 2: 5 kamar @500rb)
        $kamarMap = [];
        for ($i = 1; $i <= 20; $i++) {
            $nomor = sprintf('%02d', $i);
            $lokasi = $i <= 15 ? 'Lokasi 1' : 'Lokasi 2';
            $tarif = $i <= 15 ? 600000 : 500000;

            $kamarMap[$nomor] = Kamar::create([
                'nomor_kamar' => $nomor,
                'lokasi' => $lokasi,
                'tarif_sewa' => $tarif,
                'kapasitas_maks' => 2,
                'status_kamar' => 'Kosong',
            ]);
        }

        // 4. Skenario Uji 1: Penghuni Bulanan, 3 Dewasa + 1 Anak, Bayar Sebagian (Tunggakan)
        $user1 = User::create([
            'username' => 'k01_sari',
            'password' => Hash::make('krisna2026'),
            'role' => 'penghuni',
            'is_active' => true,
        ]);
        $penghuni1 = Penghuni::create([
            'user_id' => $user1->id,
            'nama_lengkap' => 'Ni Luh Sari Dewi',
            'no_whatsapp' => '6281234560001',
            'status_aktif' => true,
        ]);
        $penempatan1 = PenempatanKamar::create([
            'kamar_id' => $kamarMap['01']->id,
            'penghuni_id' => $penghuni1->id,
            'skema_sewa' => 'Bulanan',
            'tanggal_masuk' => '2026-10-05',
            'hari_jatuh_tempo' => 5,
            'jumlah_dewasa' => 3,
            'jumlah_anak' => 1,
            'kwh_awal' => 1200,
            'status_aktif' => true,
        ]);
        $kamarMap['01']->update(['status_kamar' => 'Terisi']);

        // Tagihan Des 2026: Sewa 600rb + Tambahan 150rb (3 dewasa) + Listrik 60 kWh x 2.500 (150rb) = 900rb
        $tagihan1 = TagihanSewa::create([
            'penempatan_id' => $penempatan1->id,
            'periode_mulai' => '2026-12-01',
            'periode_selesai' => '2026-12-31',
            'tanggal_jatuh_tempo' => '2026-12-05',
            'biaya_sewa' => 600000,
            'tunggakan' => 0,
            'kwh_lalu' => 1200,
            'kwh_sekarang' => 1260,
            'tarif_per_kwh' => 2500,
            'biaya_listrik' => 150000,
            'biaya_tambahan' => 150000,
            'total_tagihan' => 900000,
            'jumlah_bayar' => 700000,
            'sisa_tagihan' => 200000,
            'status_pembayaran' => 'Belum Lunas',
        ]);
        Pembayaran::create([
            'tagihan_id' => $tagihan1->id,
            'nominal' => 700000,
            'metode_pembayaran' => 'Tunai',
            'tanggal_bayar' => '2026-12-08',
            'catatan' => 'Pembayaran sebagian',
            'created_by' => $pemilikUser->id,
        ]);
        Kuitansi::create([
            'tagihan_id' => $tagihan1->id,
            'nomor_kuitansi' => 'KWT/001/12/2026',
            'jenis_kuitansi' => 'Tagihan',
            'tanggal_terbit' => '2026-12-01',
            'format_gambar' => 'PNG',
        ]);

        // 5. Skenario Uji 2: Penghuni Bulanan, 2 Dewasa, Lunas
        $user2 = User::create([
            'username' => 'k02_putu',
            'password' => Hash::make('krisna2026'),
            'role' => 'penghuni',
            'is_active' => true,
        ]);
        $penghuni2 = Penghuni::create([
            'user_id' => $user2->id,
            'nama_lengkap' => 'I Putu Adi Pratama',
            'no_whatsapp' => '6281234560002',
            'status_aktif' => true,
        ]);
        $penempatan2 = PenempatanKamar::create([
            'kamar_id' => $kamarMap['02']->id,
            'penghuni_id' => $penghuni2->id,
            'skema_sewa' => 'Bulanan',
            'tanggal_masuk' => '2026-09-12',
            'hari_jatuh_tempo' => 12,
            'jumlah_dewasa' => 2,
            'jumlah_anak' => 0,
            'kwh_awal' => 850,
            'status_aktif' => true,
        ]);
        $kamarMap['02']->update(['status_kamar' => 'Terisi']);

        $tagihan2 = TagihanSewa::create([
            'penempatan_id' => $penempatan2->id,
            'periode_mulai' => '2026-12-01',
            'periode_selesai' => '2026-12-31',
            'tanggal_jatuh_tempo' => '2026-12-12',
            'biaya_sewa' => 600000,
            'tunggakan' => 0,
            'kwh_lalu' => 850,
            'kwh_sekarang' => 900,
            'tarif_per_kwh' => 2500,
            'biaya_listrik' => 125000,
            'biaya_tambahan' => 0,
            'total_tagihan' => 725000,
            'jumlah_bayar' => 725000,
            'sisa_tagihan' => 0,
            'status_pembayaran' => 'Lunas',
        ]);
        Pembayaran::create([
            'tagihan_id' => $tagihan2->id,
            'nominal' => 725000,
            'metode_pembayaran' => 'Transfer',
            'tanggal_bayar' => '2026-12-10',
            'catatan' => 'Pelunasan tepat waktu',
            'created_by' => $pemilikUser->id,
        ]);
        Kuitansi::create([
            'tagihan_id' => $tagihan2->id,
            'nomor_kuitansi' => 'KWT/002/12/2026',
            'jenis_kuitansi' => 'Bukti Pembayaran',
            'tanggal_terbit' => '2026-12-10',
            'format_gambar' => 'PNG',
        ]);

        // 6. Skenario Uji 3: Penghuni Tahunan (sewa sudah lunas sampai 31 Des 2026 -> bulan 2-12 biaya_sewa = 0)
        $user3 = User::create([
            'username' => 'k03_made',
            'password' => Hash::make('krisna2026'),
            'role' => 'penghuni',
            'is_active' => true,
        ]);
        $penghuni3 = Penghuni::create([
            'user_id' => $user3->id,
            'nama_lengkap' => 'Made Budi Santoso',
            'no_whatsapp' => '6281234560003',
            'status_aktif' => true,
        ]);
        PenempatanKamar::create([
            'kamar_id' => $kamarMap['03']->id,
            'penghuni_id' => $penghuni3->id,
            'skema_sewa' => 'Tahunan',
            'tanggal_masuk' => '2026-01-01',
            'hari_jatuh_tempo' => 1,
            'sewa_dibayar_sampai' => '2026-12-31',
            'jumlah_dewasa' => 2,
            'jumlah_anak' => 0,
            'kwh_awal' => 400,
            'status_aktif' => true,
        ]);
        $kamarMap['03']->update(['status_kamar' => 'Terisi']);

        // 7. Skenario Uji 4: Lokasi 2, edge case tanggal jatuh tempo 31 & kwh_awal 1450
        $user4 = User::create([
            'username' => 'k16_komang',
            'password' => Hash::make('krisna2026'),
            'role' => 'penghuni',
            'is_active' => true,
        ]);
        $penghuni4 = Penghuni::create([
            'user_id' => $user4->id,
            'nama_lengkap' => 'Komang Ayu Lestari',
            'no_whatsapp' => '6281234560016',
            'status_aktif' => true,
        ]);
        PenempatanKamar::create([
            'kamar_id' => $kamarMap['16']->id,
            'penghuni_id' => $penghuni4->id,
            'skema_sewa' => 'Bulanan',
            'tanggal_masuk' => '2026-01-31',
            'hari_jatuh_tempo' => 31,
            'jumlah_dewasa' => 1,
            'jumlah_anak' => 0,
            'kwh_awal' => 1450,
            'status_aktif' => true,
        ]);
        $kamarMap['16']->update(['status_kamar' => 'Terisi']);

        // 8. Keluhan Fasilitas Hybrid (1 dari Sistem + notifikasi, 1 rekap WA)
        $keluhanSistem = KeluhanFasilitas::create([
            'kamar_id' => $kamarMap['01']->id,
            'user_id' => $user1->id,
            'judul_keluhan' => 'Keran kamar mandi bocor',
            'deskripsi' => 'Air menetes terus sejak pagi di kamar mandi dalam.',
            'sumber_laporan' => 'Sistem',
            'tanggal_lapor' => '2026-12-20',
            'status_penanganan' => 'Pending',
        ]);
        NotifikasiKeluhan::create([
            'keluhan_id' => $keluhanSistem->id,
            'user_id' => $pemilikUser->id,
            'status_baca' => false,
            'waktu_kirim' => now(),
        ]);

        KeluhanFasilitas::create([
            'kamar_id' => $kamarMap['16']->id,
            'user_id' => null,
            'judul_keluhan' => 'Lampu dapur redup',
            'deskripsi' => 'Direkap dari pesan WhatsApp penghuni.',
            'sumber_laporan' => 'WhatsApp',
            'tanggal_lapor' => '2026-12-22',
            'status_penanganan' => 'Sedang Diproses',
        ]);
    }
}
