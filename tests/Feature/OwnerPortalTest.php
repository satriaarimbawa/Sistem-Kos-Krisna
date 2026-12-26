<?php

namespace Tests\Feature;

use App\Models\FotoKtp;
use App\Models\Kamar;
use App\Models\KeluhanFasilitas;
use App\Models\Pembayaran;
use App\Models\Pemilik;
use App\Models\PenempatanKamar;
use App\Models\PengaturanTarif;
use App\Models\Penghuni;
use App\Models\TagihanSewa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class OwnerPortalTest extends TestCase
{
    use RefreshDatabase;

    private User $pemilikUser;

    private PengaturanTarif $tarif;

    protected function setUp(): void
    {
        parent::setUp();

        $this->pemilikUser = User::create([
            'username' => 'pemilik',
            'password' => Hash::make('password'),
            'role' => 'pemilik',
            'is_active' => true,
        ]);

        Pemilik::create([
            'user_id' => $this->pemilikUser->id,
            'nama_pemilik' => 'Ibu Ni Wayan Krisna',
            'no_whatsapp' => '6281234567890',
            'nama_bank' => 'Bank BCA',
            'no_rekening' => '1234567890',
            'atas_nama_rekening' => 'Ni Wayan Krisna',
            'alamat_kos' => 'Jl. Tegal Dukuh III No.25, Denpasar Barat',
        ]);

        $this->tarif = PengaturanTarif::create([
            'user_id' => $this->pemilikUser->id,
            'tarif_listrik_per_kwh' => 2500,
            'biaya_tambahan_per_orang' => 150000,
            'berlaku_mulai' => '2026-01-01',
        ]);
    }

    private function createActivePenempatan(array $kamarOverrides = [], array $penempatanOverrides = [], string $username = 'k01_test'): PenempatanKamar
    {
        $kamar = Kamar::create(array_merge([
            'nomor_kamar' => '01',
            'lokasi' => 'Lokasi 1',
            'tarif_sewa' => 600000,
            'kapasitas_maks' => 2,
            'status_kamar' => 'Terisi',
        ], $kamarOverrides));

        $user = User::create([
            'username' => $username,
            'password' => Hash::make('krisna2026'),
            'role' => 'penghuni',
            'is_active' => true,
        ]);

        $penghuni = Penghuni::create([
            'user_id' => $user->id,
            'nama_lengkap' => 'Penghuni Uji',
            'no_whatsapp' => '6281234560001',
            'status_aktif' => true,
        ]);

        return PenempatanKamar::create(array_merge([
            'kamar_id' => $kamar->id,
            'penghuni_id' => $penghuni->id,
            'skema_sewa' => 'Bulanan',
            'tanggal_masuk' => '2026-01-31',
            'hari_jatuh_tempo' => 31,
            'jumlah_dewasa' => 3,
            'jumlah_anak' => 1,
            'kwh_awal' => 1450,
            'status_aktif' => true,
        ], $penempatanOverrides));
    }

    public function test_all_owner_pages_render_ok(): void
    {
        $this->actingAs($this->pemilikUser);

        foreach (['/pemilik/dasbor', '/pemilik/profil', '/pemilik/kamar', '/pemilik/penghuni', '/pemilik/tagihan', '/pemilik/keluhan', '/pemilik/laporan'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_profil_normalizes_whatsapp_to_62(): void
    {
        $this->actingAs($this->pemilikUser)
            ->put('/pemilik/profil', [
                'nama_pemilik' => 'Ibu Krisna',
                'no_whatsapp' => '0812-3456-7899',
                'nama_bank' => 'Bank BCA',
                'no_rekening' => '9876543210',
                'atas_nama_rekening' => 'Ni Wayan Krisna',
                'alamat_kos' => 'Denpasar Barat',
            ])
            ->assertSessionHas('success');

        $this->assertSame('6281234567899', $this->pemilikUser->pemilik->fresh()->no_whatsapp);
    }

    public function test_billing_clamps_february_due_date_and_calculates_extra_adult_and_kwh(): void
    {
        $penempatan = $this->createActivePenempatan();

        $this->actingAs($this->pemilikUser)
            ->post('/pemilik/tagihan', [
                'penempatan_id' => $penempatan->id,
                'periode_mulai' => '2026-02-01',
                'periode_selesai' => '2026-02-28',
                'kwh_lalu' => 1450,
                'kwh_sekarang' => 1510, // 60 kWh * 2500 = 150000
            ])
            ->assertRedirect();

        $tagihan = TagihanSewa::firstOrFail();
        $this->assertSame('2026-02-28', $tagihan->tanggal_jatuh_tempo->toDateString());
        $this->assertEquals(600000, (float) $tagihan->biaya_sewa);
        $this->assertEquals(150000, (float) $tagihan->biaya_listrik);
        $this->assertEquals(150000, (float) $tagihan->biaya_tambahan);
        $this->assertEquals(900000, (float) $tagihan->total_tagihan);
        $this->assertSame('KWT/001/02/2026', $tagihan->kuitansi->nomor_kuitansi);
    }

    public function test_annual_rent_advances_only_after_paid_in_full_and_month2_charges_zero_rent(): void
    {
        $penempatan = $this->createActivePenempatan([], [
            'skema_sewa' => 'Tahunan',
            'tanggal_masuk' => '2026-01-01',
            'hari_jatuh_tempo' => 1,
            'jumlah_dewasa' => 2,
            'kwh_awal' => 100,
        ], 'k01_tahunan');

        // Tagihan bulan 1: 600rb * 12 = 7.200.000 + listrik 50 kWh * 2.500 = 125.000 -> 7.325.000
        $this->actingAs($this->pemilikUser)->post('/pemilik/tagihan', [
            'penempatan_id' => $penempatan->id,
            'periode_mulai' => '2026-01-01',
            'periode_selesai' => '2026-01-31',
            'kwh_lalu' => 100,
            'kwh_sekarang' => 150,
        ])->assertRedirect();

        $t1 = TagihanSewa::firstOrFail();
        $this->assertEquals(7200000, (float) $t1->biaya_sewa);
        $this->assertEquals(7325000, (float) $t1->total_tagihan);

        // Bayar sebagian -> sewa_dibayar_sampai BELUM maju
        $this->post("/pemilik/tagihan/{$t1->id}/bayar", [
            'nominal' => 4000000,
            'metode_pembayaran' => 'Transfer',
            'tanggal_bayar' => '2026-01-05',
        ])->assertSessionHas('success');

        $this->assertNull($penempatan->fresh()->sewa_dibayar_sampai);
        $this->assertSame('Belum Lunas', $t1->fresh()->status_pembayaran);
        $this->assertEquals(3325000, (float) $t1->fresh()->sisa_tagihan);

        // Overpayment ditolak
        $this->post("/pemilik/tagihan/{$t1->id}/bayar", [
            'nominal' => 5000000,
            'metode_pembayaran' => 'Transfer',
            'tanggal_bayar' => '2026-01-10',
        ])->assertSessionHas('error');

        // Pelunasan -> status Lunas, kuitansi jadi Bukti Pembayaran, sewa_dibayar_sampai = 2026-12-31
        $this->post("/pemilik/tagihan/{$t1->id}/bayar", [
            'nominal' => 3325000,
            'metode_pembayaran' => 'Tunai',
            'tanggal_bayar' => '2026-01-10',
        ])->assertSessionHas('success');

        $this->assertSame('Lunas', $t1->fresh()->status_pembayaran);
        $this->assertSame('Bukti Pembayaran', $t1->kuitansi->fresh()->jenis_kuitansi);
        $this->assertSame('2026-12-31', $penempatan->fresh()->sewa_dibayar_sampai->toDateString());

        // Tagihan bulan 2 -> biaya_sewa otomatis Rp 0
        $this->post('/pemilik/tagihan', [
            'penempatan_id' => $penempatan->id,
            'periode_mulai' => '2026-02-01',
            'periode_selesai' => '2026-02-28',
            'kwh_lalu' => 150,
            'kwh_sekarang' => 190,
        ])->assertRedirect();

        $t2 = TagihanSewa::where('id', '!=', $t1->id)->firstOrFail();
        $this->assertEquals(0, (float) $t2->biaya_sewa);
        $this->assertEquals(100000, (float) $t2->biaya_listrik);
        $this->assertEquals(100000, (float) $t2->total_tagihan);
    }

    public function test_checkout_blocked_when_unpaid_and_allowed_when_paid(): void
    {
        $penempatan = $this->createActivePenempatan();

        $tagihan = TagihanSewa::create([
            'penempatan_id' => $penempatan->id,
            'periode_mulai' => '2026-12-01',
            'periode_selesai' => '2026-12-31',
            'tanggal_jatuh_tempo' => '2026-12-31',
            'biaya_sewa' => 600000,
            'tunggakan' => 0,
            'kwh_lalu' => 1450,
            'kwh_sekarang' => 1450,
            'tarif_per_kwh' => 2500,
            'biaya_listrik' => 0,
            'biaya_tambahan' => 0,
            'total_tagihan' => 600000,
            'jumlah_bayar' => 0,
            'sisa_tagihan' => 600000,
            'status_pembayaran' => 'Belum Lunas',
        ]);

        // Ditolak saat masih ada sisa
        $this->actingAs($this->pemilikUser)
            ->post("/pemilik/penempatan/{$penempatan->id}/checkout")
            ->assertSessionHas('error');
        $this->assertTrue($penempatan->fresh()->status_aktif);

        // Dilunasi -> checkout berhasil, kamar Kosong & akun nonaktif
        $this->post("/pemilik/tagihan/{$tagihan->id}/bayar", [
            'nominal' => 600000,
            'metode_pembayaran' => 'Tunai',
            'tanggal_bayar' => '2026-12-20',
        ]);

        $this->post("/pemilik/penempatan/{$penempatan->id}/checkout")
            ->assertSessionHas('success');

        $this->assertFalse($penempatan->fresh()->status_aktif);
        $this->assertFalse($penempatan->penghuni->user->fresh()->is_active);
        $this->assertSame('Kosong', $penempatan->kamar->fresh()->status_kamar);
    }

    public function test_penghuni_cannot_access_private_ktp_route(): void
    {
        Storage::fake('ktp_private');
        $penempatan = $this->createActivePenempatan();
        Storage::disk('ktp_private')->put('penempatan_1/dummy.jpg', 'secret-ktp');

        $ktp = FotoKtp::create([
            'penempatan_id' => $penempatan->id,
            'nama_dewasa' => 'Penghuni Uji',
            'file_path' => 'penempatan_1/dummy.jpg',
            'tanggal_unggah' => now()->toDateString(),
        ]);

        $this->actingAs($penempatan->penghuni->user)
            ->get("/pemilik/ktp/{$ktp->id}")
            ->assertForbidden();
    }

    public function test_laporan_counts_actual_pembayaran_not_total_tagihan(): void
    {
        $penempatan = $this->createActivePenempatan();

        $tagihan = TagihanSewa::create([
            'penempatan_id' => $penempatan->id,
            'periode_mulai' => '2026-12-01',
            'periode_selesai' => '2026-12-31',
            'tanggal_jatuh_tempo' => '2026-12-31',
            'biaya_sewa' => 600000,
            'tunggakan' => 0,
            'kwh_lalu' => 1450,
            'kwh_sekarang' => 1450,
            'tarif_per_kwh' => 2500,
            'biaya_listrik' => 0,
            'biaya_tambahan' => 0,
            'total_tagihan' => 600000,
            'jumlah_bayar' => 350000,
            'sisa_tagihan' => 250000,
            'status_pembayaran' => 'Belum Lunas',
        ]);

        Pembayaran::create([
            'tagihan_id' => $tagihan->id,
            'nominal' => 350000,
            'metode_pembayaran' => 'Transfer',
            'tanggal_bayar' => '2026-12-15',
            'created_by' => $this->pemilikUser->id,
        ]);

        $this->actingAs($this->pemilikUser)
            ->get('/pemilik/laporan?jenis=bulanan&bulan=2026-12')
            ->assertOk()
            ->assertSee('Rp 350.000')
            ->assertSee('Rp 250.000');
    }
}
