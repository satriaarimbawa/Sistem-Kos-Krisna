<?php

namespace Tests\Feature;

use App\Models\Pemilik;
use App\Models\Penghuni;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthRbacTest extends TestCase
{
    use RefreshDatabase;

    private function createPemilik(array $userOverrides = []): User
    {
        $user = User::create(array_merge([
            'username' => 'pemilik',
            'password' => Hash::make('password'),
            'role' => 'pemilik',
            'is_active' => true,
        ], $userOverrides));

        Pemilik::create([
            'user_id' => $user->id,
            'nama_pemilik' => 'Ibu Ni Wayan Krisna',
            'no_whatsapp' => '6281234567890',
            'nama_bank' => 'Bank BCA',
            'no_rekening' => '1234567890',
            'atas_nama_rekening' => 'Ni Wayan Krisna',
            'alamat_kos' => 'Jl. Tegal Dukuh III No.25, Denpasar Barat',
        ]);

        return $user;
    }

    private function createPenghuni(array $userOverrides = []): User
    {
        $user = User::create(array_merge([
            'username' => 'k01_sari',
            'password' => Hash::make('krisna2026'),
            'role' => 'penghuni',
            'is_active' => true,
        ], $userOverrides));

        Penghuni::create([
            'user_id' => $user->id,
            'nama_lengkap' => 'Ni Luh Sari Dewi',
            'no_whatsapp' => '6281234560001',
            'status_aktif' => true,
        ]);

        return $user;
    }

    public function test_pemilik_login_redirects_to_dasbor(): void
    {
        $this->createPemilik();

        $this->post('/login', ['username' => 'pemilik', 'password' => 'password'])
            ->assertRedirect(route('pemilik.dasbor'));

        $this->assertAuthenticated();
        $this->get('/pemilik/dasbor')->assertOk()->assertSee('Ibu Ni Wayan Krisna');
    }

    public function test_penghuni_login_redirects_to_beranda(): void
    {
        $this->createPenghuni();

        $this->post('/login', ['username' => 'k01_sari', 'password' => 'krisna2026'])
            ->assertRedirect(route('penghuni.beranda'));

        $this->assertAuthenticated();
        $this->get('/penghuni/beranda')->assertOk()->assertSee('Ni Luh Sari Dewi');
    }

    public function test_inactive_user_cannot_login(): void
    {
        $this->createPenghuni(['is_active' => false]);

        $this->post('/login', ['username' => 'k01_sari', 'password' => 'krisna2026'])
            ->assertSessionHasErrors('username');

        $this->assertGuest();
    }

    public function test_wrong_password_rejected(): void
    {
        $this->createPemilik();

        $this->post('/login', ['username' => 'pemilik', 'password' => 'salah'])
            ->assertSessionHasErrors('username');

        $this->assertGuest();
    }

    public function test_role_middleware_blocks_cross_role_access(): void
    {
        $pemilik = $this->createPemilik();
        $penghuni = $this->createPenghuni();

        $this->actingAs($penghuni)->get('/pemilik/dasbor')->assertForbidden();
        $this->actingAs($pemilik)->get('/penghuni/beranda')->assertForbidden();
    }

    public function test_deactivated_session_is_force_logged_out(): void
    {
        $penghuni = $this->createPenghuni();
        $this->actingAs($penghuni);

        $penghuni->update(['is_active' => false]);

        $this->get('/penghuni/beranda')
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('username');

        $this->assertGuest();
    }

    public function test_user_can_change_password_with_valid_current_password(): void
    {
        $penghuni = $this->createPenghuni();

        $this->actingAs($penghuni)
            ->put('/ubah-password', [
                'current_password' => 'krisna2026',
                'password' => 'baru12345',
                'password_confirmation' => 'baru12345',
            ])
            ->assertSessionHas('success');

        $this->assertTrue(Hash::check('baru12345', $penghuni->fresh()->password));
    }

    public function test_change_password_rejects_wrong_current_password(): void
    {
        $penghuni = $this->createPenghuni();

        $this->actingAs($penghuni)
            ->put('/ubah-password', [
                'current_password' => 'salahbanget',
                'password' => 'baru12345',
                'password_confirmation' => 'baru12345',
            ])
            ->assertSessionHasErrors('current_password');
    }

    public function test_authenticated_user_visiting_root_or_login_redirects_cleanly_without_loop(): void
    {
        $pemilik = $this->createPemilik();
        $penghuni = $this->createPenghuni();

        $this->actingAs($pemilik)->get('/')->assertRedirect(route('pemilik.dasbor'));
        $this->actingAs($pemilik)->get('/login')->assertRedirect('/');

        $this->actingAs($penghuni)->get('/')->assertRedirect(route('penghuni.beranda'));
        $this->actingAs($penghuni)->get('/login')->assertRedirect('/');
    }
}
