<?php

namespace Tests\Feature;

use App\Models\Paket;
use App\Models\Pesanan;
use App\Services\PesananService;
use App\Support\Katering;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

/** Halaman pesanan berhasil dan tombol kirim ringkasan ke WhatsApp admin (langkah 9). */
class PesananBerhasilTest extends TestCase
{
    use RefreshDatabase;

    /** Buat pesanan lewat layanan yang sama dengan form, supaya datanya serupa aslinya. */
    private function buatPesanan(array $ganti = []): Pesanan
    {
        $a = Paket::firstOrCreate(
            ['kode' => 'paket-a'],
            ['nama' => 'Paket Hemat', 'harga' => 25000, 'isi' => ['Nasi'], 'aktif' => true, 'urutan' => 1],
        );
        $b = Paket::firstOrCreate(
            ['kode' => 'paket-b'],
            ['nama' => 'Paket Favorit', 'harga' => 30000, 'isi' => ['Nasi'], 'aktif' => true, 'urutan' => 2],
        );

        return app(PesananService::class)->buat(array_merge([
            'nama_pemesan' => 'Bu Sari',
            'no_wa' => '0812-3456-7890',
            'tanggal_ambil' => now()->addDays(5)->toDateString(),
            'jam' => '10.00',
            'metode' => 'ambil',
            'items' => [
                ['paket_id' => $a->id, 'jumlah' => 20],
                ['paket_id' => $b->id, 'jumlah' => 5],
            ],
        ], $ganti));
    }

    private function tautan(Pesanan $pesanan): string
    {
        return URL::temporarySignedRoute('pesanan.berhasil', now()->addHour(), ['kode' => $pesanan->kode]);
    }

    /** Ambil teks ringkasan dari tombol WhatsApp di halaman, sudah di-decode. */
    private function teksWaDariHalaman(string $html): string
    {
        $this->assertSame(1, preg_match('/href="(https:\/\/wa\.me\/[^"]+)"/', $html, $cocok), 'Tombol WhatsApp admin tidak ditemukan.');
        $this->assertStringContainsString('?text=', $cocok[1]);

        return rawurldecode(substr($cocok[1], strpos($cocok[1], '?text=') + 6));
    }

    public function test_halaman_menampilkan_kode_rincian_total_dp_dan_sisa(): void
    {
        $pesanan = $this->buatPesanan();

        $this->get($this->tautan($pesanan))
            ->assertOk()
            ->assertSee($pesanan->kode)
            ->assertSee('Paket Hemat')
            ->assertSee('20 box')
            ->assertSee('Paket Favorit')
            ->assertSee('Rp500.000')   // 20 x 25.000
            ->assertSee('Rp150.000')   // 5 x 30.000
            ->assertSee('Rp650.000')   // total
            ->assertSee('Rp325.000')   // DP 50% dan sisa pelunasan
            ->assertSee('Dikonfirmasi')
            ->assertSee('Belum DP');
    }

    public function test_halaman_menampilkan_info_bayar_dp_dan_batas_waktu(): void
    {
        $pesanan = $this->buatPesanan();
        $rekening = config('katering.pesanan.rekening');

        $html = $this->get($this->tautan($pesanan))->assertOk()->getContent();

        $this->assertStringContainsString($rekening['nomor'], $html);
        $this->assertStringContainsString($rekening['bank'], $html);
        $this->assertStringContainsString(e($rekening['nama']), $html);
        $this->assertStringContainsString('Bayar sebelum', $html);
        // Batas DP tampil dengan tanggal Indonesia dan jam
        $this->assertStringContainsString(Katering::waktuIndonesia($pesanan->batas_dp), $html);
    }

    public function test_halaman_punya_tautan_cek_status_dan_beranda_serta_tidak_masuk_mesin_pencari(): void
    {
        $pesanan = $this->buatPesanan();

        $this->get($this->tautan($pesanan))
            ->assertOk()
            ->assertSee(route('cek-status'), false)
            ->assertSee(route('beranda'), false)
            ->assertSee('Simpan kode pesananmu untuk cek status nanti.')
            ->assertSee('<meta name="robots" content="noindex, nofollow">', false);
    }

    public function test_tombol_whatsapp_membawa_ringkasan_ke_nomor_admin(): void
    {
        $pesanan = $this->buatPesanan();

        $html = $this->get($this->tautan($pesanan))->assertOk()->assertSee('Kirim Ringkasan ke WhatsApp Admin')->getContent();

        // Tujuan: nomor WhatsApp admin dari config
        $this->assertStringContainsString('https://wa.me/' . Katering::nomorWa() . '?text=', $html);

        $teks = $this->teksWaDariHalaman($html);
        $this->assertStringContainsString('Kode pesanan: ' . $pesanan->kode, $teks);
        $this->assertStringContainsString('- Paket Hemat x 20 = Rp500.000', $teks);
        $this->assertStringContainsString('- Paket Favorit x 5 = Rp150.000', $teks);
        $this->assertStringContainsString(Katering::tanggalIndonesia($pesanan->tanggal_ambil) . ', pukul 10.00', $teks);
        $this->assertStringContainsString('Pengambilan: Ambil sendiri', $teks);
        $this->assertStringContainsString('Total: Rp650.000', $teks);
        $this->assertStringContainsString('DP 50%: Rp325.000', $teks);
    }

    public function test_ringkasan_whatsapp_pesanan_diantar_memuat_kecamatan_alamat_dan_catatan(): void
    {
        $pesanan = $this->buatPesanan([
            'metode' => 'antar',
            'area' => 'Banjarmasin Barat',
            'alamat' => 'Jl. Contoh No. 5',
            'catatan' => 'Tanpa pedas',
        ]);

        $teks = $this->teksWaDariHalaman($this->get($this->tautan($pesanan))->assertOk()->getContent());

        $this->assertStringContainsString('Pengambilan: Diantar ke Banjarmasin Barat', $teks);
        $this->assertStringContainsString('Alamat: Jl. Contoh No. 5', $teks);
        $this->assertStringContainsString('Catatan: Tanpa pedas', $teks);
    }

    public function test_link_whatsapp_meng_encode_baris_baru_dan_tanda_baca_dengan_benar(): void
    {
        // Karakter yang biasa merusak link: & # + % tanda kutip, baris baru, dan huruf non-ASCII
        $alamat = "Jl. A & B No. #5 + lt. 2 (100% benar) \"depan\" kafé";
        $pesanan = $this->buatPesanan(['metode' => 'antar', 'area' => 'Banjarmasin Timur', 'alamat' => $alamat]);

        $link = Katering::linkWaPesanan($pesanan);
        $query = substr($link, strpos($link, '?text=') + 6);

        // Tidak ada karakter mentah yang memutus link
        foreach (['&', '#', '+', ' ', "\n", '"'] as $terlarang) {
            $this->assertStringNotContainsString($terlarang, $query, "Karakter '{$terlarang}' harus di-encode.");
        }
        $this->assertStringContainsString('%0A', $query);

        // Dan setelah di-decode, teksnya persis sama dengan aslinya
        $this->assertSame(Katering::ringkasanPesanan($pesanan), rawurldecode($query));
        $this->assertStringContainsString('Alamat: ' . $alamat, rawurldecode($query));
    }

    public function test_alamat_dan_catatan_pelanggan_tidak_bisa_menyisipkan_html(): void
    {
        $pesanan = $this->buatPesanan([
            'metode' => 'antar',
            'area' => 'Banjarmasin Utara',
            'alamat' => '<script>alert(1)</script> Jl. X',
            'catatan' => '<b>tebal</b>',
        ]);

        $html = $this->get($this->tautan($pesanan))->assertOk()->getContent();

        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
        $this->assertStringNotContainsString('<b>tebal</b>', $html);
        $this->assertStringContainsString('&lt;script&gt;', $html);
    }

    public function test_tautan_tanpa_tanda_tangan_ditolak(): void
    {
        $pesanan = $this->buatPesanan();

        $this->get('/pesanan/' . $pesanan->kode . '/berhasil')->assertForbidden();
    }

    public function test_tanda_tangan_dengan_kode_yang_diganti_ditolak(): void
    {
        $a = $this->buatPesanan();
        $b = $this->buatPesanan();

        // Pakai tanda tangan milik pesanan A untuk membuka pesanan B
        $tautanA = $this->tautan($a);
        $tautanB = str_replace($a->kode, $b->kode, $tautanA);

        $this->get($tautanB)->assertForbidden();
    }

    public function test_tautan_kedaluwarsa_setelah_satu_jam_ditolak(): void
    {
        $pesanan = $this->buatPesanan();
        $tautan = $this->tautan($pesanan);

        $this->travel(61)->minutes();

        $this->get($tautan)->assertForbidden();
    }

    public function test_kode_yang_tidak_ada_dengan_tanda_tangan_sah_mendapat_404(): void
    {
        $tautan = URL::temporarySignedRoute('pesanan.berhasil', now()->addHour(), ['kode' => 'DN-261202-ZZZZ']);

        $this->get($tautan)->assertNotFound();
    }

    public function test_setelah_memesan_pelanggan_diarahkan_ke_halaman_berhasil_yang_lengkap(): void
    {
        $paket = Paket::create(['kode' => 'paket-a', 'nama' => 'Paket Hemat', 'harga' => 25000, 'isi' => ['Nasi'], 'aktif' => true, 'urutan' => 1]);

        $respons = $this->post('/pesan', [
            'nama_pemesan' => 'Pak Dedi',
            'no_wa' => '081234567890',
            'tanggal_ambil' => now()->addDays(5)->toDateString(),
            'jam' => '11.00',
            'metode' => 'ambil',
            'area' => '',
            'alamat' => '',
            'catatan' => '',
            'items' => [['paket_id' => $paket->id, 'jumlah' => 20]],
        ]);

        $respons->assertRedirect();
        $this->get($respons->headers->get('Location'))
            ->assertOk()
            ->assertSee('Pak Dedi')
            ->assertSee('Rp500.000')
            ->assertSee('Rp250.000')
            ->assertSee('Kirim Ringkasan ke WhatsApp Admin');
    }
}
