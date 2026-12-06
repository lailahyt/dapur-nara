<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAksesTest extends TestCase
{
    use RefreshDatabase;

    public function test_semua_halaman_admin_mengalihkan_tamu_ke_login(): void
    {
        // Daftar ini ditambah setiap ada rute admin baru (bukti DP di langkah 11, dan seterusnya)
        foreach (['/admin', '/admin/pesanan', '/admin/pesanan/1', '/admin/pesanan/1/bukti', '/admin/paket', '/admin/paket/create', '/admin/paket/1/edit', '/admin/kuota'] as $alamat) {
            $this->get($alamat)->assertRedirect(route('admin.login'));
        }

        // Aksi ubah (PATCH) juga tidak bisa dipakai tanpa login
        foreach (['status-bayar', 'selesai', 'batalkan'] as $aksi) {
            $this->patch("/admin/pesanan/1/{$aksi}")->assertRedirect(route('admin.login'));
        }
    }

    public function test_keluar_tanpa_login_juga_dialihkan_ke_login(): void
    {
        $this->post(route('admin.logout'))->assertRedirect(route('admin.login'));
    }

    public function test_admin_bisa_membuka_halaman_pesanan_dengan_menu_lengkap(): void
    {
        $html = $this->actingAs(User::factory()->create())
            ->get(route('admin.pesanan.index'))
            ->assertOk()
            ->assertSee('Navigasi utama')
            ->getContent();

        // Tiga menu muncul, di menu samping dan di navigasi bawah (isinya sama)
        foreach (['Pesanan', 'Paket', 'Kuota'] as $nama) {
            $this->assertSame(2, substr_count($html, "<span>{$nama}</span>"), "Menu {$nama} harus ada di kedua navigasi.");
        }

        // Hanya menu aktif yang diberi aria-current: satu di tiap navigasi
        $this->assertSame(2, substr_count($html, 'aria-current="page"'));
        $this->assertMatchesRegularExpression('/href="[^"]*\/admin\/pesanan"\s+aria-current="page"/', $html);
    }

    public function test_menu_aktif_berpindah_mengikuti_halaman(): void
    {
        $html = $this->actingAs(User::factory()->create())
            ->get(route('admin.kuota.index'))
            ->assertOk()
            ->getContent();

        $this->assertMatchesRegularExpression('/href="[^"]*\/admin\/kuota"\s+aria-current="page"/', $html);
        $this->assertDoesNotMatchRegularExpression('/href="[^"]*\/admin\/pesanan"\s+aria-current="page"/', $html);
    }

    public function test_tombol_keluar_ada_di_menu_samping_dan_menu_pengguna(): void
    {
        $html = $this->actingAs(User::factory()->create())
            ->get(route('admin.pesanan.index'))
            ->getContent();

        $this->assertSame(2, substr_count($html, 'action="' . route('admin.logout') . '"'));
    }

    public function test_halaman_admin_tidak_boleh_diindeks_mesin_pencari(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('admin.pesanan.index'))
            ->assertSee('<meta name="robots" content="noindex, nofollow">', false);
    }
}
