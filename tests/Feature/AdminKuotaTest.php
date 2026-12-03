<?php

namespace Tests\Feature;

use App\Enums\MetodeAmbil;
use App\Enums\StatusPesanan;
use App\Models\ItemPesanan;
use App\Models\Paket;
use App\Models\Pesanan;
use App\Models\User;
use App\Services\KuotaService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class AdminKuotaTest extends TestCase
{
    use RefreshDatabase;

    private function masuk(): void
    {
        $this->actingAs(User::factory()->create());
    }

    /** Tanggal "Y-m-d" beberapa hari dari sekarang (selalu hari ini atau setelahnya). */
    private function tanggal(int $hariLagi = 5): string
    {
        return now()->addDays($hariLagi)->toDateString();
    }

    /** Senin pada minggu yang memuat tanggal ini ("Y-m-d"). */
    private function senin(string $tanggal): string
    {
        return CarbonImmutable::parse($tanggal)->startOfWeek(CarbonImmutable::MONDAY)->toDateString();
    }

    /** Buka halaman Kuota untuk minggu yang memuat tanggal tertentu. */
    private function halaman(string $tanggal)
    {
        return $this->get(route('admin.kuota.index', ['mulai' => $this->senin($tanggal)]));
    }

    /** Buat satu pesanan berisi $box box di $tanggal (lewat model, seperti yang dipakai aplikasi). */
    private function buatPesanan(string $tanggal, int $box, StatusPesanan $status = StatusPesanan::Dikonfirmasi): Pesanan
    {
        $paket = Paket::firstOrCreate(
            ['kode' => 'paket-contoh'],
            ['nama' => 'Paket Contoh', 'harga' => 25000, 'isi' => ['Nasi'], 'aktif' => true, 'urutan' => 1],
        );

        $pesanan = Pesanan::create([
            'kode' => 'DN-' . Str::upper(Str::random(8)),
            'nama_pemesan' => 'Pemesan Contoh',
            'no_wa' => '6281234567890',
            'tanggal_ambil' => $tanggal,
            'jam' => '10.00',
            'metode' => MetodeAmbil::Ambil,
            'total' => $box * 25000,
            'dp' => $box * 12500,
            'status' => $status,
            'batas_dp' => now()->addDay(),
        ]);

        ItemPesanan::create([
            'pesanan_id' => $pesanan->id,
            'paket_id' => $paket->id,
            'nama_paket' => $paket->nama,
            'harga_satuan' => 25000,
            'jumlah' => $box,
            'subtotal' => $box * 25000,
        ]);

        return $pesanan;
    }

    public function test_halaman_menampilkan_tujuh_hari_dengan_kuota_bawaan(): void
    {
        $this->masuk();

        $html = $this->get(route('admin.kuota.index'))
            ->assertOk()
            ->assertSee('Kuota harian bawaan: 50 box')
            ->getContent();

        $this->assertSame(7, substr_count($html, 'id="tgl-'));
    }

    public function test_minggu_dimulai_hari_senin_dan_berakhir_hari_minggu(): void
    {
        $this->masuk();
        $senin = $this->senin(now()->toDateString());
        $minggu = CarbonImmutable::parse($senin)->addDays(6)->toDateString();

        // Tanggal di tengah minggu tetap membuka minggu yang sama
        $tengah = CarbonImmutable::parse($senin)->addDays(3)->toDateString();

        $this->get(route('admin.kuota.index', ['mulai' => $tengah]))
            ->assertOk()
            ->assertSee('id="tgl-' . $senin . '"', false)
            ->assertSee('id="tgl-' . $minggu . '"', false);
    }

    public function test_alamat_minggu_yang_salah_bentuk_atau_di_luar_batas_kembali_ke_minggu_ini(): void
    {
        $this->masuk();
        $seninIni = $this->senin(now()->toDateString());

        foreach (['abc', '2000-01-01', '2099-12-31', '2026-13-45', '2026-02-31', '2026-1-1'] as $mulai) {
            $html = $this->get(route('admin.kuota.index', ['mulai' => $mulai]))
                ->assertOk()
                ->getContent();

            $this->assertStringContainsString('id="tgl-' . $seninIni . '"', $html);
        }
    }

    public function test_admin_bisa_mengubah_kuota_satu_tanggal(): void
    {
        $this->masuk();
        $tanggal = $this->tanggal();

        $this->put(route('admin.kuota.update'), ['tanggal' => $tanggal, 'kuota' => 30])
            ->assertRedirect(route('admin.kuota.index', ['mulai' => $this->senin($tanggal)]) . '#tgl-' . $tanggal)
            ->assertSessionHas('kuota_tersimpan', $tanggal);

        // Hanya tanggal itu yang punya baris sendiri, tanggal lain tetap memakai kuota bawaan
        $this->assertDatabaseCount('kuota_harian', 1);
        $this->assertDatabaseHas('kuota_harian', ['tanggal' => $tanggal, 'kuota' => 30]);

        $this->halaman($tanggal)
            ->assertSee('value="30"', false)
            ->assertSee('Diatur khusus')
            ->assertSee('Tersimpan');
    }

    public function test_mengubah_kuota_dua_kali_tidak_membuat_baris_ganda(): void
    {
        $this->masuk();
        $tanggal = $this->tanggal();

        $this->put(route('admin.kuota.update'), ['tanggal' => $tanggal, 'kuota' => 30]);
        $this->put(route('admin.kuota.update'), ['tanggal' => $tanggal, 'kuota' => 45]);

        $this->assertDatabaseCount('kuota_harian', 1);
        $this->assertDatabaseHas('kuota_harian', ['tanggal' => $tanggal, 'kuota' => 45]);
    }

    public function test_kuota_nol_menutup_tanggal(): void
    {
        $this->masuk();
        $tanggal = $this->tanggal();

        $this->put(route('admin.kuota.update'), ['tanggal' => $tanggal, 'kuota' => 0])
            ->assertSessionHasNoErrors();

        $this->halaman($tanggal)->assertSee('Ditutup');
    }

    public function test_kuota_di_bawah_jumlah_box_yang_sudah_dipesan_ditolak(): void
    {
        $this->masuk();
        $tanggal = $this->tanggal();
        $this->buatPesanan($tanggal, 44);

        $this->put(route('admin.kuota.update'), ['tanggal' => $tanggal, 'kuota' => 40])
            ->assertSessionHas('bahaya');

        // Transaksi dibatalkan: tidak ada baris kuota yang tertinggal
        $this->assertDatabaseCount('kuota_harian', 0);

        // Tepat sama dengan jumlah terpakai masih boleh
        $this->put(route('admin.kuota.update'), ['tanggal' => $tanggal, 'kuota' => 44])
            ->assertSessionMissing('bahaya');
        $this->assertDatabaseHas('kuota_harian', ['tanggal' => $tanggal, 'kuota' => 44]);
    }

    public function test_pesanan_dibatalkan_tidak_dihitung_sebagai_terpakai(): void
    {
        $tanggal = $this->tanggal();
        $this->buatPesanan($tanggal, 30, StatusPesanan::Dibatalkan);
        $this->buatPesanan($tanggal, 10);
        $this->buatPesanan($tanggal, 5, StatusPesanan::Selesai);

        // 10 (dikonfirmasi) + 5 (selesai). Yang dibatalkan tidak ikut.
        $this->assertSame(15, app(KuotaService::class)->terpakaiPada($tanggal));
    }

    public function test_halaman_menampilkan_terpakai_sisa_dan_status(): void
    {
        $this->masuk();
        $hampirPenuh = $this->tanggal(3);
        $penuh = $this->tanggal(4);
        $this->buatPesanan($hampirPenuh, 42); // sisa 8 dari 50 (di bawah 20%)
        $this->buatPesanan($penuh, 50);       // sisa 0

        // Halaman dibuka per tanggal, karena dua tanggal ini bisa jatuh di minggu yang berbeda
        $this->halaman($hampirPenuh)
            ->assertSee('<td class="tabel-angka">42</td>', false)
            ->assertSee('<td class="tabel-angka">8</td>', false)
            ->assertSee('Hampir penuh');

        $this->halaman($penuh)
            ->assertSee('<td class="tabel-angka">50</td>', false)
            ->assertSee('<span class="badge-status badge-bahaya">Penuh</span>', false);
    }

    public function test_tanggal_yang_sudah_lewat_tidak_bisa_diubah(): void
    {
        $this->masuk();

        $this->put(route('admin.kuota.update'), ['tanggal' => now()->subDay()->toDateString(), 'kuota' => 30])
            ->assertSessionHasErrors('tanggal');

        $this->assertDatabaseCount('kuota_harian', 0);
    }

    public function test_tanggal_hari_ini_masih_bisa_diubah(): void
    {
        $this->masuk();

        $this->put(route('admin.kuota.update'), ['tanggal' => now()->toDateString(), 'kuota' => 30])
            ->assertSessionHasNoErrors();
    }

    public function test_tanggal_terlalu_jauh_ke_depan_ditolak(): void
    {
        $this->masuk();

        $this->put(route('admin.kuota.update'), ['tanggal' => now()->addWeeks(60)->toDateString(), 'kuota' => 30])
            ->assertSessionHasErrors('tanggal');
    }

    public function test_kuota_yang_tidak_valid_ditolak(): void
    {
        $this->masuk();
        $tanggal = $this->tanggal();

        foreach (['', 'abc', '-1', '1001', '12.5'] as $kuota) {
            $this->put(route('admin.kuota.update'), ['tanggal' => $tanggal, 'kuota' => $kuota])
                ->assertSessionHasErrors('kuota');
        }

        $this->assertDatabaseCount('kuota_harian', 0);
    }

    public function test_tamu_tidak_bisa_melihat_atau_mengubah_kuota(): void
    {
        $this->get(route('admin.kuota.index'))->assertRedirect(route('admin.login'));

        $this->put(route('admin.kuota.update'), ['tanggal' => $this->tanggal(), 'kuota' => 30])
            ->assertRedirect(route('admin.login'));

        $this->assertDatabaseCount('kuota_harian', 0);
    }
}
