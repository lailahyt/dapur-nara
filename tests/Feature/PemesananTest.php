<?php

namespace Tests\Feature;

use App\Enums\MetodeAmbil;
use App\Enums\StatusBayar;
use App\Enums\StatusPesanan;
use App\Models\Paket;
use App\Models\Pesanan;
use App\Services\KuotaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Form pelanggan: GET /pesan dan POST /pesan. */
class PemesananTest extends TestCase
{
    use RefreshDatabase;

    private function paket(string $kode = 'paket-a', int $harga = 25000, bool $aktif = true, int $urutan = 1): Paket
    {
        return Paket::firstOrCreate(
            ['kode' => $kode],
            ['nama' => 'Paket ' . strtoupper($kode), 'harga' => $harga, 'isi' => ['Nasi', 'Ayam'], 'aktif' => $aktif, 'urutan' => $urutan],
        );
    }

    private function tanggal(int $hariLagi = 5): string
    {
        return now()->addDays($hariLagi)->toDateString();
    }

    /** Isian form yang valid, seperti yang dikirim browser (semua paket ikut dikirim, yang 0 diabaikan). */
    private function isian(array $ganti = []): array
    {
        $a = $this->paket('paket-a', 25000, true, 1);
        $b = $this->paket('paket-b', 30000, true, 2);

        return array_merge([
            'nama_pemesan' => 'Bu Sari',
            'no_wa' => '0812-3456-7890',
            'tanggal_ambil' => $this->tanggal(),
            'jam' => '10.00',
            'metode' => 'ambil',
            'area' => '',
            'alamat' => '',
            'catatan' => '',
            'items' => [
                0 => ['paket_id' => $a->id, 'jumlah' => 20],
                1 => ['paket_id' => $b->id, 'jumlah' => 0],
            ],
        ], $ganti);
    }

    private function kirim(array $isian)
    {
        return $this->from(route('pesan'))->post(route('pesan.simpan'), $isian);
    }

    // ------------------------------------------------------------------
    // GET /pesan
    // ------------------------------------------------------------------

    public function test_form_tampil_dengan_paket_dari_database(): void
    {
        $this->paket('paket-a', 25000);
        $this->paket('paket-b', 30000, true, 2);
        $this->paket('paket-lama', 20000, false, 3);

        $this->get(route('pesan'))
            ->assertOk()
            ->assertSee('Pesan Nasi Box')
            ->assertSee('Paket PAKET-A')
            ->assertSee('Paket PAKET-B')
            ->assertDontSee('Paket PAKET-LAMA')
            ->assertSee('Minimal 20 box dalam satu pesanan')
            ->assertSee('data-kuota-url="' . route('kuota.bulan') . '"', false)
            ->assertSee('data-dp-persen="50"', false);
    }

    public function test_kolom_whatsapp_punya_tempat_peringatan_langsung(): void
    {
        $this->paket();

        $this->get(route('pesan'))
            ->assertSee('data-peringatan-wa', false)
            ->assertSee('Hanya angka, contoh 0812 3456 7890');
    }

    public function test_form_menampilkan_pilihan_jam_kecamatan_dan_alamat_usaha(): void
    {
        $this->paket();

        $this->get(route('pesan'))
            ->assertSee('value="08.00"', false)
            ->assertSee('value="17.00"', false)
            ->assertSee('Banjarmasin Barat')
            ->assertSee(config('katering.alamat'));
    }

    public function test_paket_dari_alamat_langsung_terisi_sebanyak_minimal(): void
    {
        $this->paket('paket-a');
        $this->paket('paket-b', 30000, true, 2);

        $html = $this->get(route('pesan', ['paket' => 'paket-b']))->assertOk()->getContent();

        $this->assertMatchesRegularExpression('/name="items\[1\]\[jumlah\]"\s+value="20"/', $html);
        $this->assertMatchesRegularExpression('/name="items\[0\]\[jumlah\]"\s+value="0"/', $html);
    }

    public function test_kode_paket_yang_tidak_dikenal_diabaikan(): void
    {
        $this->paket();

        $html = $this->get(route('pesan', ['paket' => 'tidak-ada']))->assertOk()->getContent();

        $this->assertMatchesRegularExpression('/name="items\[0\]\[jumlah\]"\s+value="0"/', $html);
    }

    public function test_tanpa_paket_aktif_form_diganti_pesan_kosong(): void
    {
        $this->paket('paket-lama', 20000, false);

        $this->get(route('pesan'))
            ->assertOk()
            ->assertSee('Belum ada paket yang bisa dipesan')
            ->assertDontSee('id="form-pesan"', false);
    }

    // ------------------------------------------------------------------
    // POST /pesan: berhasil
    // ------------------------------------------------------------------

    public function test_pesanan_valid_tersimpan_dan_diarahkan_ke_halaman_berhasil(): void
    {
        $respons = $this->kirim($this->isian());

        $pesanan = Pesanan::firstOrFail();
        $respons->assertRedirect();

        // Tautan bertanda tangan: bisa dibuka, dan memuat kode pesanan
        $lokasi = $respons->headers->get('Location');
        $this->assertStringContainsString('/pesanan/' . $pesanan->kode . '/berhasil?', $lokasi);
        $this->assertStringContainsString('signature=', $lokasi);
        $this->get($lokasi)->assertOk()->assertSee($pesanan->kode);

        $this->assertSame(500000, $pesanan->total);
        $this->assertSame(250000, $pesanan->dp);
        $this->assertSame('6281234567890', $pesanan->no_wa);
        $this->assertSame(StatusPesanan::Dikonfirmasi, $pesanan->status);
        $this->assertSame(StatusBayar::BelumDp, $pesanan->status_bayar);
        // Paket yang jumlahnya 0 tidak ikut tersimpan
        $this->assertDatabaseCount('item_pesanan', 1);
    }

    public function test_tautan_berhasil_tanpa_tanda_tangan_ditolak(): void
    {
        $this->get('/pesanan/DN-261202-ABCD/berhasil')->assertForbidden();
    }

    public function test_harga_dari_form_diabaikan(): void
    {
        $isian = $this->isian();
        $isian['items'][0] += ['harga' => 1, 'harga_satuan' => 1, 'subtotal' => 20];
        $isian += ['total' => 20, 'dp' => 1];

        $this->kirim($isian);

        $pesanan = Pesanan::firstOrFail();
        $this->assertSame(500000, $pesanan->total);
        $this->assertSame(250000, $pesanan->dp);
    }

    public function test_pesanan_beberapa_paket_dan_diantar(): void
    {
        $isian = $this->isian([
            'metode' => 'antar',
            'area' => 'Banjarmasin Barat',
            'alamat' => 'Jl. Contoh No. 1',
            'catatan' => 'Tanpa pedas',
        ]);
        $isian['items'][1]['jumlah'] = 10;

        $this->kirim($isian)->assertSessionHasNoErrors();

        $pesanan = Pesanan::firstOrFail();
        $this->assertSame(800000, $pesanan->total); // 20 x 25.000 + 10 x 30.000
        $this->assertSame(MetodeAmbil::Antar, $pesanan->metode);
        $this->assertSame('Banjarmasin Barat', $pesanan->area);
        $this->assertSame('Tanpa pedas', $pesanan->catatan);
        $this->assertDatabaseCount('item_pesanan', 2);
    }

    public function test_ambil_sendiri_mengabaikan_area_dan_alamat_yang_tertinggal(): void
    {
        // Pelanggan sempat memilih "diantar", mengisi area, lalu kembali ke "ambil sendiri"
        $this->kirim($this->isian(['area' => 'Kota Lain', 'alamat' => 'Jl. A']))->assertSessionHasNoErrors();

        $pesanan = Pesanan::firstOrFail();
        $this->assertNull($pesanan->area);
        $this->assertNull($pesanan->alamat);
    }

    // ------------------------------------------------------------------
    // POST /pesan: validasi
    // ------------------------------------------------------------------

    public function test_form_kosong_menampilkan_semua_kesalahan_sekaligus(): void
    {
        $this->paket();

        $this->kirim([])->assertSessionHasErrors(['nama_pemesan', 'no_wa', 'items', 'tanggal_ambil', 'jam', 'metode']);

        $this->assertDatabaseCount('pesanan', 0);
    }

    public function test_pesanan_di_bawah_minimal_ditolak(): void
    {
        $isian = $this->isian();
        $isian['items'][0]['jumlah'] = 19;

        $this->kirim($isian)->assertSessionHasErrors(['items' => 'Minimal pesanan 20 box. Pesananmu baru 19 box.']);

        $this->assertDatabaseCount('pesanan', 0);
    }

    public function test_minimal_dihitung_dari_semua_paket(): void
    {
        $isian = $this->isian();
        $isian['items'][0]['jumlah'] = 12;
        $isian['items'][1]['jumlah'] = 8;

        $this->kirim($isian)->assertSessionHasNoErrors();

        $this->assertDatabaseCount('pesanan', 1);
    }

    public function test_tanggal_kurang_dari_h_min_2_ditolak(): void
    {
        $this->kirim($this->isian(['tanggal_ambil' => $this->tanggal(1)]))
            ->assertSessionHasErrors('tanggal_ambil');

        $this->assertStringContainsString('H-2', session('errors')->first('tanggal_ambil'));
        $this->assertDatabaseCount('pesanan', 0);
    }

    public function test_tanggal_tepat_h_min_2_diterima(): void
    {
        $this->kirim($this->isian(['tanggal_ambil' => $this->tanggal(2)]))->assertSessionHasNoErrors();

        $this->assertDatabaseCount('pesanan', 1);
    }

    public function test_tanggal_salah_bentuk_ditolak(): void
    {
        foreach (['2027-02-31', 'besok', '', '5-12-2026'] as $tanggal) {
            $this->kirim($this->isian(['tanggal_ambil' => $tanggal]))->assertSessionHasErrors('tanggal_ambil');
        }
    }

    public function test_nomor_whatsapp_tidak_valid_ditolak(): void
    {
        foreach (['abc', '12345', '0511 123456', ''] as $nomor) {
            $this->kirim($this->isian(['no_wa' => $nomor]))->assertSessionHasErrors('no_wa');
        }

        $this->assertDatabaseCount('pesanan', 0);
    }

    public function test_nomor_whatsapp_berbagai_bentuk_disimpan_sama(): void
    {
        foreach (['081234567890', '+62 812 3456 7890', '6281234567890'] as $i => $nomor) {
            $this->kirim($this->isian(['no_wa' => $nomor, 'tanggal_ambil' => $this->tanggal(5 + $i)]));
        }

        $this->assertSame(['6281234567890'], Pesanan::pluck('no_wa')->unique()->values()->all());
        $this->assertDatabaseCount('pesanan', 3);
    }

    public function test_nama_wajib_dan_maksimal_100_karakter(): void
    {
        $this->kirim($this->isian(['nama_pemesan' => '']))->assertSessionHasErrors('nama_pemesan');
        $this->kirim($this->isian(['nama_pemesan' => str_repeat('a', 101)]))->assertSessionHasErrors('nama_pemesan');
    }

    public function test_catatan_maksimal_500_karakter(): void
    {
        $this->kirim($this->isian(['catatan' => str_repeat('a', 501)]))->assertSessionHasErrors('catatan');
    }

    public function test_jam_dan_metode_harus_dari_pilihan(): void
    {
        $this->kirim($this->isian(['jam' => '03.00']))->assertSessionHasErrors('jam');
        $this->kirim($this->isian(['metode' => 'kurir']))->assertSessionHasErrors('metode');
    }

    public function test_diantar_wajib_kecamatan_dan_alamat(): void
    {
        $this->kirim($this->isian(['metode' => 'antar']))->assertSessionHasErrors(['area', 'alamat']);

        $this->kirim($this->isian(['metode' => 'antar', 'area' => 'Kota Lain', 'alamat' => 'Jl. A']))
            ->assertSessionHasErrors('area');

        $this->kirim($this->isian(['metode' => 'antar', 'area' => 'Banjarmasin Barat', 'alamat' => str_repeat('a', 301)]))
            ->assertSessionHasErrors('alamat');

        $this->assertDatabaseCount('pesanan', 0);
    }

    public function test_paket_nonaktif_atau_tidak_ada_ditolak(): void
    {
        $lama = $this->paket('paket-lama', 20000, false, 3);

        foreach ([$lama->id, 99999] as $paketId) {
            $isian = $this->isian();
            $isian['items'][0]['paket_id'] = $paketId;

            $this->kirim($isian)->assertSessionHasErrors('items.0.paket_id');
        }

        $this->assertDatabaseCount('pesanan', 0);
    }

    public function test_jumlah_harus_bilangan_bulat_antara_1_dan_1000(): void
    {
        foreach (['abc', '-5', '2.5', '1001'] as $jumlah) {
            $isian = $this->isian();
            $isian['items'][0]['jumlah'] = $jumlah;

            $this->kirim($isian)->assertSessionHasErrors('items.0.jumlah');
        }

        $this->assertDatabaseCount('pesanan', 0);
    }

    public function test_tanpa_paket_dipilih_ditolak(): void
    {
        $isian = $this->isian();
        $isian['items'][0]['jumlah'] = 0;

        $this->kirim($isian)->assertSessionHasErrors(['items' => 'Pilih minimal satu paket.']);
    }

    // ------------------------------------------------------------------
    // POST /pesan: kuota
    // ------------------------------------------------------------------

    public function test_pesanan_melebihi_sisa_kuota_ditolak_dengan_pesan_di_tanggal(): void
    {
        $this->isian(); // membuat paket
        app(KuotaService::class)->ubah($this->tanggal(), 30);

        $isian = $this->isian();
        $isian['items'][0]['jumlah'] = 40;

        $this->kirim($isian)->assertSessionHasErrors('tanggal_ambil');

        $this->assertStringContainsString('Sisa kuota tanggal ini 30 box', session('errors')->first('tanggal_ambil'));
        $this->assertDatabaseCount('pesanan', 0);
    }

    public function test_pesanan_yang_pas_dengan_sisa_kuota_diterima(): void
    {
        $this->isian();
        app(KuotaService::class)->ubah($this->tanggal(), 30);

        $isian = $this->isian();
        $isian['items'][0]['jumlah'] = 30;

        $this->kirim($isian)->assertSessionHasNoErrors();

        $this->assertDatabaseCount('pesanan', 1);
    }

    public function test_setelah_gagal_isian_tetap_terisi_dan_error_tampil(): void
    {
        $this->isian();
        app(KuotaService::class)->ubah($this->tanggal(), 30);

        $isian = $this->isian(['nama_pemesan' => 'Bu Sari', 'catatan' => 'Tanpa pedas']);
        $isian['items'][0]['jumlah'] = 40;

        $this->kirim($isian);

        $html = $this->get(route('pesan'))->assertOk()->getContent();

        $this->assertStringContainsString('Pesananmu belum terkirim', $html);
        $this->assertStringContainsString('data-fokus-error', $html);
        $this->assertStringContainsString('Sisa kuota tanggal ini 30 box', $html);
        $this->assertStringContainsString('value="Bu Sari"', $html);
        $this->assertStringContainsString('Tanpa pedas', $html);
        $this->assertStringContainsString('value="' . $this->tanggal() . '"', $html);
        $this->assertMatchesRegularExpression('/name="items\[0\]\[jumlah\]"\s+value="40"/', $html);
        $this->assertMatchesRegularExpression('/value="10\.00"\s+checked/', $html);
    }

    // ------------------------------------------------------------------
    // Pembatasan percobaan
    // ------------------------------------------------------------------

    public function test_terlalu_banyak_percobaan_kembali_ke_form_dengan_pesan_bukan_error_429(): void
    {
        $isian = $this->isian(['nama_pemesan' => '']); // sengaja salah agar tidak menyimpan

        for ($i = 0; $i < 10; $i++) {
            $this->kirim($isian);
        }

        $respons = $this->kirim($isian);

        $respons->assertRedirect(route('pesan'))->assertSessionHasErrors('umum');
        $this->assertStringContainsString('Terlalu banyak percobaan', session('errors')->first('umum'));
    }
}
