<?php

namespace Tests\Feature;

use App\Models\Kamar;
use App\Models\KeluhanFasilitas;
use App\Models\Kuitansi;
use App\Models\LaporanMeteran;
use App\Models\NotifikasiKeluhan;
use App\Models\Pemilik;
use App\Models\PenempatanKamar;
use App\Models\PengaturanTarif;
use App\Models\Penghuni;
use App\Models\TagihanSewa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TenantPortalTest extends TestCase
{
    use RefreshDatabase;

    private User $pemilikUser;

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
    }

    private function createTenantWithRoom(string $nomorKamar, string $username, string $nama): array
    {
        $kamar = Kamar::create([
            'nomor_kamar' => $nomorKamar,
            'lokasi' => 'Lokasi 1',
            'tarif_sewa' => 600000,
            'kapasitas_maks' => 2,
            'status_kamar' => 'Terisi',
        ]);

        $user = User::create([
            'username' => $username,
            'password' => Hash::make('krisna2026'),
            'role' => 'penghuni',
            'is_active' => true,
        ]);

        $penghuni = Penghuni::create([
            'user_id' => $user->id,
            'nama_lengkap' => $nama,
            'no_whatsapp' => '62812345600'.$nomorKamar,
            'status_aktif' => true,
        ]);

        $penempatan = PenempatanKamar::create([
            'kamar_id' => $kamar->id,
            'penghuni_id' => $penghuni->id,
            'skema_sewa' => 'Bulanan',
            'tanggal_masuk' => '2026-10-01',
            'hari_jatuh_tempo' => 1,
            'jumlah_dewasa' => 2,
            'jumlah_anak' => 0,
            'kwh_awal' => 100,
            'status_aktif' => true,
        ]);

        $tagihan = TagihanSewa::create([
            'penempatan_id' => $penempatan->id,
            'periode_mulai' => '2026-12-01',
            'periode_selesai' => '2026-12-31',
            'tanggal_jatuh_tempo' => '2026-12-01',
            'biaya_sewa' => 600000,
            'tunggakan' => 0,
            'kwh_lalu' => 100,
            'kwh_sekarang' => 150,
            'tarif_per_kwh' => 2500,
            'biaya_listrik' => 125000,
            'biaya_tambahan' => 0,
            'total_tagihan' => 725000,
            'jumlah_bayar' => 0,
            'sisa_tagihan' => 725000,
            'status_pembayaran' => 'Belum Lunas',
        ]);

        Kuitansi::create([
            'tagihan_id' => $tagihan->id,
            'nomor_kuitansi' => 'KWT/0'.$nomorKamar.'/12/2026',
            'jenis_kuitansi' => 'Tagihan',
            'tanggal_terbit' => '2026-12-01',
            'format_gambar' => 'PNG',
        ]);

        return [$user, $penghuni, $penempatan, $tagihan];
    }

    public function test_tenant_pages_render_ok(): void
    {
        [$user, , , $tagihan] = $this->createTenantWithRoom('01', 'k01_sari', 'Ni Luh Sari');

        $this->actingAs($user);
        $this->get('/penghuni/beranda')->assertOk()->assertSee('Kamar 01')->assertSee('1234567890');
        $this->get('/penghuni/kuitansi')->assertOk()->assertSee('KWT/001/12/2026');
        $this->get("/penghuni/kuitansi/{$tagihan->id}")->assertOk()->assertSee('KWT/001/12/2026');
        $this->get('/penghuni/keluhan')->assertOk()->assertSee('Ajukan Keluhan');
    }

    public function test_tenant_cannot_access_other_tenants_receipt_anti_idor(): void
    {
        [$userA] = $this->createTenantWithRoom('01', 'k01_sari', 'Ni Luh Sari');
        [, , , $tagihanB] = $this->createTenantWithRoom('02', 'k02_putu', 'I Putu Adi');

        $this->actingAs($userA)
            ->get("/penghuni/kuitansi/{$tagihanB->id}")
            ->assertForbidden();

        $this->actingAs($userA)
            ->get('/penghuni/kuitansi')
            ->assertOk()
            ->assertDontSee('KWT/002/12/2026');
    }

    public function test_tenant_complaint_requires_photo_and_creates_notification_for_owner(): void
    {
        Storage::fake('keluhan_private');
        [$user] = $this->createTenantWithRoom('01', 'k01_sari', 'Ni Luh Sari');
        [$otherUser] = $this->createTenantWithRoom('02', 'k02_putu', 'I Putu Adi');

        // Tanpa foto bukti wajib ditolak
        $this->actingAs($user)
            ->post('/penghuni/keluhan', [
                'judul_keluhan' => 'Keran kamar mandi bocor',
                'deskripsi' => 'Air menetes sejak tadi malam.',
            ])
            ->assertSessionHasErrors('foto_bukti');

        $tinyPng = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=');
        $foto = UploadedFile::fake()->createWithContent('keran_bocor.png', $tinyPng);

        $this->actingAs($user)
            ->post('/penghuni/keluhan', [
                'judul_keluhan' => 'Keran kamar mandi bocor',
                'deskripsi' => 'Air menetes sejak tadi malam.',
                'foto_bukti' => $foto,
            ])
            ->assertSessionHas('success');

        $keluhan = KeluhanFasilitas::firstOrFail();
        $this->assertSame('Sistem', $keluhan->sumber_laporan);
        $this->assertSame('Pending', $keluhan->status_penanganan);
        $this->assertNotNull($keluhan->foto_bukti);
        Storage::disk('keluhan_private')->assertExists($keluhan->foto_bukti);

        // Pemilik & pelapor boleh buka foto; penghuni lain wajib 403
        $this->actingAs($this->pemilikUser)->get("/keluhan/{$keluhan->id}/foto")->assertOk();
        $this->actingAs($user)->get("/keluhan/{$keluhan->id}/foto")->assertOk();
        $this->actingAs($otherUser)->get("/keluhan/{$keluhan->id}/foto")->assertForbidden();

        $notif = NotifikasiKeluhan::firstOrFail();
        $this->assertSame($keluhan->id, $notif->keluhan_id);
        $this->assertSame($this->pemilikUser->id, $notif->user_id);
        $this->assertFalse($notif->status_baca);

        // Membuka logbook tidak menandai dibaca; klik notifikasi baru menandai dibaca & redirect
        $this->actingAs($this->pemilikUser)->get('/pemilik/keluhan')->assertOk();
        $this->assertFalse($notif->fresh()->status_baca);

        $this->actingAs($this->pemilikUser)
            ->get("/pemilik/notifikasi/{$notif->id}/buka")
            ->assertRedirect(route('pemilik.keluhan.index').'#keluhan-'.$keluhan->id);
        $this->assertTrue($notif->fresh()->status_baca);
    }

    public function test_tenant_can_submit_meter_photo_and_owner_verifies_into_bill(): void
    {
        Storage::fake('meteran_private');
        PengaturanTarif::create([
            'user_id' => $this->pemilikUser->id,
            'tarif_listrik_per_kwh' => 2500,
            'biaya_tambahan_per_orang' => 150000,
            'berlaku_mulai' => '2026-01-01',
        ]);

        [$user, , $penempatan] = $this->createTenantWithRoom('01', 'k01_sari', 'Ni Luh Sari');
        [$otherUser] = $this->createTenantWithRoom('02', 'k02_putu', 'I Putu Adi');

        $tinyPng = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=');

        // Angka lebih kecil dari kWh lalu (150 dari tagihan Des 2026) wajib ditolak
        $this->actingAs($user)
            ->post('/penghuni/meteran', [
                'kwh_dilaporkan' => 120,
                'foto_meteran' => UploadedFile::fake()->createWithContent('meter.png', $tinyPng),
            ])
            ->assertSessionHasErrors('kwh_dilaporkan');

        // Laporan valid -> Menunggu Verifikasi & tersimpan di meteran_private
        $this->actingAs($user)
            ->post('/penghuni/meteran', [
                'kwh_dilaporkan' => 210,
                'foto_meteran' => UploadedFile::fake()->createWithContent('meter.png', $tinyPng),
            ])
            ->assertSessionHas('success');

        $laporan = LaporanMeteran::firstOrFail();
        $this->assertSame('Menunggu Verifikasi', $laporan->status);
        Storage::disk('meteran_private')->assertExists($laporan->foto_meteran);

        // Proteksi anti-IDOR foto meteran & header anti-sniffing
        $this->actingAs($this->pemilikUser)->get("/meteran/{$laporan->id}/foto")
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->actingAs($user)->get("/meteran/{$laporan->id}/foto")
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->actingAs($otherUser)->get("/meteran/{$laporan->id}/foto")->assertForbidden();

        // Pemilik terapkan laporan ke form tagihan -> status otomatis Disetujui
        $this->actingAs($this->pemilikUser)
            ->post('/pemilik/tagihan', [
                'penempatan_id' => $penempatan->id,
                'periode_mulai' => '2027-01-01',
                'periode_selesai' => '2027-01-31',
                'kwh_lalu' => 150,
                'kwh_sekarang' => 210,
                'laporan_meteran_id' => $laporan->id,
            ])
            ->assertRedirect();

        $this->assertSame('Disetujui', $laporan->fresh()->status);
        $this->assertNotNull($laporan->fresh()->tagihan_id);
    }

    public function test_disguised_script_or_dummy_file_renamed_as_jpg_is_rejected(): void
    {
        Storage::fake('keluhan_private');
        Storage::fake('meteran_private');
        [$user] = $this->createTenantWithRoom('01', 'k01_sari', 'Ni Luh Sari');

        $fakePhpAsJpg = UploadedFile::fake()->createWithContent('shell.jpg', '<?php system($_GET["cmd"]); ?>');

        $this->actingAs($user)
            ->post('/penghuni/keluhan', [
                'judul_keluhan' => 'Tes inject file',
                'deskripsi' => 'Mencoba upload script disamarkan jadi jpg.',
                'foto_bukti' => $fakePhpAsJpg,
            ])
            ->assertSessionHasErrors('foto_bukti');

        $this->actingAs($user)
            ->post('/penghuni/meteran', [
                'kwh_dilaporkan' => 200,
                'foto_meteran' => $fakePhpAsJpg,
            ])
            ->assertSessionHasErrors('foto_meteran');
    }
}
