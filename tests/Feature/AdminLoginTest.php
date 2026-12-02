<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminLoginTest extends TestCase
{
    use RefreshDatabase;

    // Kata sandi bawaan UserFactory
    private const SANDI = 'password';

    public function test_halaman_login_bisa_dibuka_tamu(): void
    {
        $this->get(route('admin.login'))
            ->assertOk()
            ->assertSee('Masuk Admin');
    }

    public function test_login_berhasil_mengarah_ke_daftar_pesanan(): void
    {
        $admin = User::factory()->create();

        $this->post(route('admin.login'), ['email' => $admin->email, 'password' => self::SANDI])
            ->assertRedirect(route('admin.pesanan.index'));

        $this->assertAuthenticatedAs($admin);
    }

    public function test_kata_sandi_salah_ditolak_dengan_pesan_umum(): void
    {
        $admin = User::factory()->create();

        $this->post(route('admin.login'), ['email' => $admin->email, 'password' => 'salah'])
            ->assertSessionHasErrors(['email' => 'Email atau kata sandi tidak cocok.']);

        $this->assertGuest();
    }

    public function test_email_tidak_terdaftar_mendapat_pesan_yang_sama(): void
    {
        // Pesan tidak boleh membocorkan apakah emailnya terdaftar atau tidak
        $this->post(route('admin.login'), ['email' => 'tidak-ada@example.com', 'password' => 'apa-saja'])
            ->assertSessionHasErrors(['email' => 'Email atau kata sandi tidak cocok.']);

        $this->assertGuest();
    }

    public function test_login_dibatasi_lima_percobaan_per_menit(): void
    {
        $admin = User::factory()->create();

        for ($i = 0; $i < 5; $i++) {
            $this->post(route('admin.login'), ['email' => $admin->email, 'password' => 'salah']);
        }

        // Percobaan ke-6 ditolak, walaupun kata sandinya benar
        $this->post(route('admin.login'), ['email' => $admin->email, 'password' => self::SANDI])
            ->assertSessionHasErrors('email');

        $this->assertStringContainsString('Terlalu banyak percobaan', session('errors')->first('email'));
        $this->assertGuest();
    }

    public function test_admin_yang_sudah_masuk_dialihkan_dari_halaman_login(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('admin.login'))
            ->assertRedirect(route('admin.pesanan.index'));
    }

    public function test_keluar_menghapus_session_dan_kembali_ke_login(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('admin.logout'))
            ->assertRedirect(route('admin.login'));

        $this->assertGuest();
    }
}
