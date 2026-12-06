<?php

namespace Tests\Feature;

use App\Enums\MetodeAmbil;
use App\Enums\StatusBayar;
use App\Enums\StatusPesanan;
use App\Models\ItemPesanan;
use App\Models\Paket;
use App\Models\Pesanan;
use App\Models\User;
use App\Services\KuotaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class AdminPesananTest extends TestCase
{
    use RefreshDatabase;

    private function masuk(): void
    {
        $this->actingAs(User::factory()->create());
    }

    private function buat(
        int $box = 10,
        ?string $tanggal = null,
        StatusPesanan $status = StatusPesanan::Dikonfirmasi,
        StatusBayar $bayar = StatusBayar::BelumDp,
        string $nama = 'Pemesan Contoh',
        string $wa = '6281234567890',
    ): Pesanan {
        $paket = Paket::firstOrCreate(
            ['kode' => 'paket-contoh'],
            ['nama' => 'Paket Contoh', 'harga' => 25000, 'isi' => ['Nasi'], 'aktif' => true, 'urutan' => 1],
        );

        $pesanan = Pesanan::create([
            'kode' => 'DN-' . Str::upper(Str::random(8)),
            'nama_pemesan' => $nama,
            'no_wa' => $wa,
            'tanggal_ambil' => $tanggal ?? now()->addDays(5)->toDateString(),
            'jam' => '10.00',
            'metode' => MetodeAmbil::Ambil,
            'total' => $box * 25000,
            'dp' => $box * 12500,
            'status' => $status,
            'status_bayar' => $bayar,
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

    public function test_daftar_kosong_menampilkan_keadaan_kosong(): void
    {
        $this->masuk();

        $this->get(route('admin.pesanan.index'))
            ->assertOk()
            ->assertSee('Belum ada pesanan');
    }

    public function test_daftar_dan_kartu_ringkasan(): void
    {
        $this->masuk();
        $hariIni = now()->toDateString();

        $this->buat(10, $hariIni);
        $this->buat(5, $hariIni, StatusPesanan::Dikonfirmasi, StatusBayar::Lunas);
        $this->buat(7, $hariIni, StatusPesanan::Dibatalkan); // tidak dihitung
        $this->buat(3, now()->addDays(9)->toDateString());   // belum DP, tapi bukan hari ini

        $respons = $this->get(route('admin.pesanan.index'))->assertOk();

        $respons->assertViewHas('ringkasan', [
            'pesananHariIni' => 2,
            'boxHariIni' => 15,
            'belumDp' => 2,
        ]);
        $respons->assertSee('Menampilkan 1 sampai 4 dari 4 pesanan.');
    }

    public function test_saringan_status_bayar_tanggal_dan_pencarian(): void
    {
        $this->masuk();
        $tanggal = now()->addDays(4)->toDateString();

        $a = $this->buat(2, $tanggal, nama: 'Budi Santoso', wa: '6281111111111');
        $b = $this->buat(2, now()->addDays(8)->toDateString(), StatusPesanan::Selesai, StatusBayar::Lunas, 'Siti Aminah', '6282222222222');

        $this->get(route('admin.pesanan.index', ['tanggal' => $tanggal]))
            ->assertSee($a->kode)->assertDontSee($b->kode);

        $this->get(route('admin.pesanan.index', ['status' => 'selesai']))
            ->assertSee($b->kode)->assertDontSee($a->kode);

        $this->get(route('admin.pesanan.index', ['bayar' => 'belum_dp']))
            ->assertSee($a->kode)->assertDontSee($b->kode);

        $this->get(route('admin.pesanan.index', ['cari' => 'siti']))
            ->assertSee($b->kode)->assertDontSee($a->kode);

        $this->get(route('admin.pesanan.index', ['cari' => '6281111']))
            ->assertSee($a->kode)->assertDontSee($b->kode);

        $this->get(route('admin.pesanan.index', ['cari' => 'tidak-ada-orang-ini']))
            ->assertSee('Tidak ada pesanan yang cocok');
    }

    public function test_nilai_saringan_yang_aneh_diabaikan_bukan_error(): void
    {
        $this->masuk();
        $this->buat();

        $this->get(route('admin.pesanan.index', ['tanggal' => '2026-02-31', 'status' => 'ngawur', 'bayar' => ['x']]))
            ->assertOk();
    }

    public function test_pencarian_memperlakukan_persen_sebagai_huruf_biasa(): void
    {
        $this->masuk();
        $this->buat();

        $this->get(route('admin.pesanan.index', ['cari' => '%']))
            ->assertOk()
            ->assertSee('Tidak ada pesanan yang cocok');
    }

    public function test_detail_menampilkan_rincian_dari_database(): void
    {
        $this->masuk();
        $pesanan = $this->buat(4);

        $this->get(route('admin.pesanan.show', $pesanan))
            ->assertOk()
            ->assertSee($pesanan->kode)
            ->assertSee('Paket Contoh')
            ->assertSee('Rp100.000')
            ->assertSee('Tandai DP diterima')
            ->assertSee('belum mengunggah bukti')
            ->assertDontSee('Buka ukuran penuh');
    }

    public function test_id_pesanan_yang_tidak_ada_atau_bukan_angka_menghasilkan_404(): void
    {
        $this->masuk();

        $this->get('/admin/pesanan/9999')->assertNotFound();
        $this->get('/admin/pesanan/abc')->assertNotFound();
    }

    public function test_alur_status_bayar_sampai_selesai(): void
    {
        $this->masuk();
        $pesanan = $this->buat();

        $this->patch(route('admin.pesanan.status-bayar', $pesanan), ['status_bayar' => 'dp_diterima'])
            ->assertRedirect(route('admin.pesanan.show', $pesanan))
            ->assertSessionHas('sukses');
        $this->assertSame(StatusBayar::DpDiterima, $pesanan->fresh()->status_bayar);

        $this->patch(route('admin.pesanan.status-bayar', $pesanan), ['status_bayar' => 'lunas']);
        $this->assertSame(StatusBayar::Lunas, $pesanan->fresh()->status_bayar);

        $this->patch(route('admin.pesanan.selesai', $pesanan))->assertSessionHas('sukses');
        $this->assertSame(StatusPesanan::Selesai, $pesanan->fresh()->status);
    }

    public function test_tidak_bisa_selesai_sebelum_lunas(): void
    {
        $this->masuk();
        $pesanan = $this->buat(10, null, StatusPesanan::Dikonfirmasi, StatusBayar::DpDiterima);

        $this->patch(route('admin.pesanan.selesai', $pesanan))
            ->assertRedirect(route('admin.pesanan.show', $pesanan))
            ->assertSessionHas('bahaya');

        $this->assertSame(StatusPesanan::Dikonfirmasi, $pesanan->fresh()->status);
    }

    public function test_status_bayar_yang_tidak_dikenal_ditolak(): void
    {
        $this->masuk();
        $pesanan = $this->buat();

        $this->patch(route('admin.pesanan.status-bayar', $pesanan), ['status_bayar' => 'ngawur'])
            ->assertSessionHasErrors('status_bayar');

        $this->assertSame(StatusBayar::BelumDp, $pesanan->fresh()->status_bayar);
    }

    public function test_batalkan_wajib_alasan_dan_mengembalikan_kuota(): void
    {
        $this->masuk();
        $tanggal = now()->addDays(5)->toDateString();
        $pesanan = $this->buat(12, $tanggal);
        $kuota = app(KuotaService::class);

        $this->assertSame(12, $kuota->terpakaiPada($tanggal));

        // Tanpa alasan: ditolak, pesanan tetap berjalan
        $this->patch(route('admin.pesanan.batalkan', $pesanan), ['alasan' => ''])
            ->assertSessionHasErrors('alasan');
        $this->assertSame(StatusPesanan::Dikonfirmasi, $pesanan->fresh()->status);
        $this->assertSame(12, $kuota->terpakaiPada($tanggal));

        // Dengan alasan: batal, kuota kembali
        $this->patch(route('admin.pesanan.batalkan', $pesanan), ['alasan' => 'DP tidak dibayar'])
            ->assertSessionHas('sukses');

        $segar = $pesanan->fresh();
        $this->assertSame(StatusPesanan::Dibatalkan, $segar->status);
        $this->assertSame('DP tidak dibayar', $segar->alasan_batal);
        $this->assertSame(0, $kuota->terpakaiPada($tanggal));
    }

    public function test_pesanan_batal_tidak_bisa_diubah_lagi(): void
    {
        $this->masuk();
        $pesanan = $this->buat(5, null, StatusPesanan::Dibatalkan);

        $this->patch(route('admin.pesanan.status-bayar', $pesanan), ['status_bayar' => 'lunas'])
            ->assertSessionHas('bahaya');
        $this->assertSame(StatusBayar::BelumDp, $pesanan->fresh()->status_bayar);

        $this->get(route('admin.pesanan.show', $pesanan))
            ->assertOk()
            ->assertDontSee('Tandai DP diterima');
    }

    public function test_bukti_dp_tampil_untuk_admin_dan_404_kalau_belum_ada(): void
    {
        Storage::fake('local');
        $this->masuk();

        $tanpa = $this->buat();
        $this->get(route('admin.pesanan.bukti', $tanpa))->assertNotFound();

        $dengan = $this->buat();
        Storage::disk('local')->put('bukti-dp/contoh.jpg', 'isi-gambar');
        $dengan->update(['bukti_dp' => 'bukti-dp/contoh.jpg']);

        $this->get(route('admin.pesanan.show', $dengan))->assertSee('Buka ukuran penuh');

        $respons = $this->get(route('admin.pesanan.bukti', $dengan))->assertOk();
        $this->assertStringContainsString('no-store', (string) $respons->headers->get('Cache-Control'));
        $this->assertSame('nosniff', $respons->headers->get('X-Content-Type-Options'));
    }

    public function test_bukti_dp_tidak_bisa_dibuka_tamu(): void
    {
        Storage::fake('local');
        $pesanan = $this->buat();
        Storage::disk('local')->put('bukti-dp/contoh.jpg', 'isi-gambar');
        $pesanan->update(['bukti_dp' => 'bukti-dp/contoh.jpg']);

        $this->get(route('admin.pesanan.bukti', $pesanan))->assertRedirect(route('admin.login'));
    }
}
