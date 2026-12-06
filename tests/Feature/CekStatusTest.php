<?php

namespace Tests\Feature;

use App\Enums\StatusBayar;
use App\Models\Paket;
use App\Models\Pesanan;
use App\Services\PesananService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Cek status pesanan dan upload bukti transfer DP (langkah 10). */
class CekStatusTest extends TestCase
{
    use RefreshDatabase;

    private const PESAN_TIDAK_COCOK = 'Kode atau nomor tidak cocok. Periksa lagi lalu coba sekali lagi.';

    /** PNG 1 x 1 piksel yang valid. Dipakai supaya tes tidak butuh ekstensi GD. */
    private const PNG_KECIL = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==';

    protected function setUp(): void
    {
        parent::setUp();

        // Bukti transfer masuk ke disk privat. Di tes dipalsukan agar tidak menyentuh folder storage asli.
        Storage::fake(PesananService::DISK_BUKTI);
    }

    private function layanan(): PesananService
    {
        return app(PesananService::class);
    }

    private function buatPesanan(array $ganti = []): Pesanan
    {
        $a = Paket::firstOrCreate(
            ['kode' => 'paket-a'],
            ['nama' => 'Paket Hemat', 'harga' => 25000, 'isi' => ['Nasi'], 'aktif' => true, 'urutan' => 1],
        );

        return $this->layanan()->buat(array_merge([
            'nama_pemesan' => 'Bu Sari',
            'no_wa' => '0812-3456-7890',
            'tanggal_ambil' => now()->addDays(5)->toDateString(),
            'jam' => '10.00',
            'metode' => 'ambil',
            'items' => [['paket_id' => $a->id, 'jumlah' => 20]],
        ], $ganti));
    }

    /** Lewati langkah "periksa" seperti pelanggan sungguhan, supaya session berisi pesanan itu. */
    private function masukSebagai(Pesanan $pesanan, string $noWa = '0812 3456 7890'): void
    {
        $this->post(route('cek-status.periksa'), ['kode' => $pesanan->kode, 'no_wa' => $noWa])
            ->assertRedirect(route('cek-status.hasil'));
    }

    private function berkasBukti(string $nama = 'bukti.png', ?int $tambahanByte = null): UploadedFile
    {
        $isi = base64_decode(self::PNG_KECIL);
        if ($tambahanByte) {
            $isi .= str_repeat("\0", $tambahanByte);
        }

        return UploadedFile::fake()->createWithContent($nama, $isi);
    }

    // ------------------------------------------------------------------
    // Form dan pemeriksaan kode + nomor
    // ------------------------------------------------------------------

    public function test_form_cek_status_tampil(): void
    {
        $this->get(route('cek-status'))
            ->assertOk()
            ->assertSee('Cek Status Pesanan')
            ->assertSee('Kode pesanan')
            ->assertSee('Nomor WhatsApp')
            ->assertSee('noindex', false);
    }

    public function test_kode_dan_nomor_cocok_dialihkan_ke_hasil(): void
    {
        $pesanan = $this->buatPesanan();

        $this->post(route('cek-status.periksa'), ['kode' => $pesanan->kode, 'no_wa' => '0812 3456 7890'])
            ->assertRedirect(route('cek-status.hasil'));

        $this->get(route('cek-status.hasil'))
            ->assertOk()
            ->assertSee($pesanan->kode)
            ->assertSee('Bu Sari')
            ->assertSee('Paket Hemat')
            ->assertSee('Dikonfirmasi')
            ->assertSee('Belum DP')
            ->assertSee('Rp500.000')   // total 20 x 25.000
            ->assertSee('Rp250.000');  // DP 50%
    }

    /** @return array<string, array{string}> */
    public static function formatNomor(): array
    {
        return [
            'awalan 08' => ['081234567890'],
            'dengan tanda hubung' => ['0812-3456-7890'],
            'awalan +62 dan spasi' => ['+62 812 3456 7890'],
            'awalan 62' => ['6281234567890'],
            'kurung dan spasi di tepi' => [' (0812) 3456 7890 '],
        ];
    }

    #[DataProvider('formatNomor')]
    public function test_nomor_boleh_diketik_dengan_format_apa_pun(string $nomor): void
    {
        $pesanan = $this->buatPesanan();

        $this->post(route('cek-status.periksa'), ['kode' => $pesanan->kode, 'no_wa' => $nomor])
            ->assertRedirect(route('cek-status.hasil'));
    }

    public function test_kode_tidak_peka_huruf_besar_kecil_dan_spasi(): void
    {
        $pesanan = $this->buatPesanan();
        $diketik = ' ' . strtolower(substr($pesanan->kode, 0, 9)) . ' ' . strtolower(substr($pesanan->kode, 9)) . ' ';

        $this->post(route('cek-status.periksa'), ['kode' => $diketik, 'no_wa' => '081234567890'])
            ->assertRedirect(route('cek-status.hasil'));
    }

    public function test_kode_salah_nomor_salah_dan_nomor_tidak_valid_menghasilkan_pesan_yang_sama(): void
    {
        $pesanan = $this->buatPesanan();

        $kasus = [
            'kode tidak ada' => ['kode' => 'DN-000000-XXXX', 'no_wa' => '081234567890'],
            'nomor salah' => ['kode' => $pesanan->kode, 'no_wa' => '081200000000'],
            'nomor tidak valid' => ['kode' => $pesanan->kode, 'no_wa' => 'abc'],
        ];

        foreach ($kasus as $nama => $isian) {
            $this->post(route('cek-status.periksa'), $isian)
                ->assertRedirect(route('cek-status'))
                ->assertSessionHasErrors(['umum' => self::PESAN_TIDAK_COCOK]);

            $this->assertNull(session('cek_status'), "Sesi tidak boleh terbuka untuk kasus: {$nama}");
        }
    }

    public function test_isian_kosong_ditolak(): void
    {
        $this->post(route('cek-status.periksa'), [])
            ->assertRedirect(route('cek-status'))
            ->assertSessionHasErrors(['kode', 'no_wa']);
    }

    // ------------------------------------------------------------------
    // Halaman hasil: sesi, privasi, dan isi
    // ------------------------------------------------------------------

    public function test_hasil_tanpa_sesi_dialihkan_ke_form(): void
    {
        $this->get(route('cek-status.hasil'))
            ->assertRedirect(route('cek-status'))
            ->assertSessionHasErrors('umum');
    }

    public function test_sesi_berakhir_setelah_30_menit(): void
    {
        $pesanan = $this->buatPesanan();
        $this->masukSebagai($pesanan);

        $this->travel(29)->minutes();
        $this->get(route('cek-status.hasil'))->assertOk();

        $this->travel(2)->minutes();
        $this->get(route('cek-status.hasil'))
            ->assertRedirect(route('cek-status'))
            ->assertSessionHasErrors('umum');
    }

    public function test_hasil_tidak_disimpan_cache_dan_tidak_masuk_google(): void
    {
        $this->masukSebagai($this->buatPesanan());

        $respons = $this->get(route('cek-status.hasil'))->assertOk()->assertSee('noindex', false);

        $this->assertStringContainsString('no-store', (string) $respons->headers->get('Cache-Control'));
    }

    public function test_hasil_hanya_menampilkan_pesanan_milik_sesi(): void
    {
        $a = $this->buatPesanan(['nama_pemesan' => 'Pemesan Pertama', 'no_wa' => '081111111111']);
        $b = $this->buatPesanan(['nama_pemesan' => 'Pemesan Kedua', 'no_wa' => '082222222222']);

        $this->masukSebagai($a, '081111111111');

        $this->get(route('cek-status.hasil'))
            ->assertSee('Pemesan Pertama')
            ->assertSee($a->kode)
            ->assertDontSee('Pemesan Kedua')
            ->assertDontSee($b->kode);
    }

    public function test_pesanan_belum_dp_menampilkan_batas_waktu_rekening_dan_form_bukti(): void
    {
        $this->masukSebagai($this->buatPesanan());

        $this->get(route('cek-status.hasil'))
            ->assertSee('Bayar DP sebelum')
            ->assertSee('Nomor rekening')
            ->assertSee('Upload bukti transfer DP')
            ->assertSee('enctype="multipart/form-data"', false)
            ->assertSee('Kalau pesanan dibatalkan, DP yang sudah dibayar dikembalikan.');
    }

    public function test_dp_terlambat_menampilkan_peringatan(): void
    {
        $pesanan = $this->buatPesanan();
        $this->masukSebagai($pesanan);

        $pesanan->update(['batas_dp' => now()->subHour()]);

        $this->get(route('cek-status.hasil'))->assertSee('Batas waktu DP sudah lewat');
    }

    public function test_pesanan_dp_diterima_tidak_lagi_menampilkan_form_bukti(): void
    {
        $pesanan = $this->buatPesanan();
        $this->masukSebagai($pesanan);
        $this->layanan()->ubahStatusBayar($pesanan, StatusBayar::DpDiterima);

        $this->get(route('cek-status.hasil'))
            ->assertSee('DP sudah kami terima')
            ->assertDontSee('Upload bukti transfer DP');
    }

    public function test_pesanan_lunas_dan_selesai_menampilkan_ucapan_terima_kasih(): void
    {
        $pesanan = $this->buatPesanan();
        $this->masukSebagai($pesanan);
        $this->layanan()->ubahStatusBayar($pesanan, StatusBayar::Lunas);

        $this->get(route('cek-status.hasil'))->assertSee('Pembayaran sudah lunas');

        $this->layanan()->tandaiSelesai($pesanan);

        $this->get(route('cek-status.hasil'))
            ->assertSee('Pesanan selesai')
            ->assertDontSee('Upload bukti transfer DP');
    }

    public function test_pesanan_dibatalkan_menampilkan_alasan_dan_aturan_pengembalian_dp(): void
    {
        $pesanan = $this->buatPesanan();
        $this->masukSebagai($pesanan);
        $this->layanan()->ubahStatusBayar($pesanan, StatusBayar::DpDiterima);
        $this->layanan()->batalkan($pesanan, 'Dapur libur mendadak');

        $this->get(route('cek-status.hasil'))
            ->assertSee('Pesanan dibatalkan')
            ->assertSee('Dapur libur mendadak')
            ->assertSee('DP yang sudah kamu bayar dikembalikan')
            ->assertDontSee('Upload bukti transfer DP');
    }

    // ------------------------------------------------------------------
    // Upload bukti DP
    // ------------------------------------------------------------------

    public function test_bukti_valid_tersimpan_di_disk_privat_dengan_nama_acak(): void
    {
        $pesanan = $this->buatPesanan();
        $this->masukSebagai($pesanan);

        $this->post(route('cek-status.bukti'), ['bukti' => $this->berkasBukti('transfer-bca-saya.png')])
            ->assertRedirect(route('cek-status.hasil'))
            ->assertSessionHas('sukses');

        $path = $pesanan->fresh()->bukti_dp;

        $this->assertNotNull($path);
        $this->assertStringStartsWith('bukti-dp/', $path);
        $this->assertStringNotContainsString('transfer-bca-saya', $path, 'Nama asli file tidak boleh dipakai.');
        Storage::disk(PesananService::DISK_BUKTI)->assertExists($path);

        // Status bayar tidak berubah: hanya admin yang boleh menandai DP diterima
        $this->assertSame(StatusBayar::BelumDp, $pesanan->fresh()->status_bayar);

        $this->get(route('cek-status.hasil'))->assertSee('Bukti sudah dikirim');
    }

    public function test_bukti_baru_menggantikan_dan_menghapus_bukti_lama(): void
    {
        $pesanan = $this->buatPesanan();
        $this->masukSebagai($pesanan);

        $this->post(route('cek-status.bukti'), ['bukti' => $this->berkasBukti()]);
        $lama = $pesanan->fresh()->bukti_dp;

        $this->post(route('cek-status.bukti'), ['bukti' => $this->berkasBukti('kedua.png')]);
        $baru = $pesanan->fresh()->bukti_dp;

        $this->assertNotSame($lama, $baru);
        Storage::disk(PesananService::DISK_BUKTI)->assertMissing($lama);
        Storage::disk(PesananService::DISK_BUKTI)->assertExists($baru);
    }

    public function test_file_bukan_foto_ditolak(): void
    {
        $pesanan = $this->buatPesanan();
        $this->masukSebagai($pesanan);

        $pdf = UploadedFile::fake()->create('bukti.pdf', 100, 'application/pdf');

        $this->post(route('cek-status.bukti'), ['bukti' => $pdf])
            ->assertRedirect(route('cek-status.hasil'))
            ->assertSessionHasErrors('bukti');

        $this->assertNull($pesanan->fresh()->bukti_dp);
    }

    public function test_file_berekstensi_jpg_tapi_isinya_bukan_gambar_ditolak(): void
    {
        $pesanan = $this->buatPesanan();
        $this->masukSebagai($pesanan);

        // File sungguhan di disk, bukan UploadedFile::fake() (yang hanya menebak jenis dari nama file).
        // Pelanggan menyebutnya "image/jpeg" dan memberi nama .jpg, tapi isinya teks biasa.
        $jalur = tempnam(sys_get_temp_dir(), 'bukti');
        file_put_contents($jalur, 'ini sebenarnya teks biasa, bukan foto');
        $palsu = new UploadedFile($jalur, 'bukti.jpg', 'image/jpeg', null, true);

        try {
            $this->post(route('cek-status.bukti'), ['bukti' => $palsu])->assertSessionHasErrors('bukti');
        } finally {
            @unlink($jalur);
        }

        $this->assertNull($pesanan->fresh()->bukti_dp);
        $this->assertSame([], Storage::disk(PesananService::DISK_BUKTI)->allFiles());
    }

    public function test_foto_lebih_dari_2_mb_ditolak_dan_2_mb_pas_diterima(): void
    {
        $pesanan = $this->buatPesanan();
        $this->masukSebagai($pesanan);

        $this->post(route('cek-status.bukti'), ['bukti' => $this->berkasBukti('besar.png', 3 * 1024 * 1024)])
            ->assertSessionHasErrors(['bukti' => 'Ukuran foto maksimal 2 MB. Kecilkan fotonya lalu kirim lagi.']);

        $this->assertNull($pesanan->fresh()->bukti_dp);

        // Tepat 2 MB (2048 KB) masih boleh
        $pasBatas = $this->berkasBukti('pas.png', 2 * 1024 * 1024 - strlen(base64_decode(self::PNG_KECIL)));
        $this->post(route('cek-status.bukti'), ['bukti' => $pasBatas])->assertSessionHasNoErrors();

        $this->assertNotNull($pesanan->fresh()->bukti_dp);
    }

    /** @return array<string, array{int, string}> */
    public static function errorUploadPhp(): array
    {
        return [
            'melebihi upload_max_filesize' => [UPLOAD_ERR_INI_SIZE, 'Foto terlalu besar untuk diterima server'],
            'melebihi MAX_FILE_SIZE form' => [UPLOAD_ERR_FORM_SIZE, 'Foto terlalu besar untuk diterima server'],
            'terkirim sebagian' => [UPLOAD_ERR_PARTIAL, 'Foto belum terkirim sempurna'],
            'folder sementara tidak ada' => [UPLOAD_ERR_NO_TMP_DIR, 'Server sedang tidak bisa menyimpan foto'],
            'gagal menulis ke disk' => [UPLOAD_ERR_CANT_WRITE, 'Server sedang tidak bisa menyimpan foto'],
        ];
    }

    #[DataProvider('errorUploadPhp')]
    public function test_kegagalan_upload_di_tingkat_php_menampilkan_pesan_yang_spesifik(int $kode, string $awalPesan): void
    {
        $pesanan = $this->buatPesanan();
        $this->masukSebagai($pesanan);

        $jalur = tempnam(sys_get_temp_dir(), 'bukti');
        file_put_contents($jalur, base64_decode(self::PNG_KECIL));
        // Kode error bukan UPLOAD_ERR_OK: PHP menganggap upload ini gagal sebelum Laravel memeriksanya
        $gagal = new UploadedFile($jalur, 'bukti.png', 'image/png', $kode, true);

        try {
            $this->post(route('cek-status.bukti'), ['bukti' => $gagal])
                ->assertRedirect(route('cek-status.hasil'))
                ->assertSessionHasErrors('bukti');
        } finally {
            @unlink($jalur);
        }

        $this->assertStringStartsWith($awalPesan, session('errors')->first('bukti'));
        $this->assertNull($pesanan->fresh()->bukti_dp);
        $this->assertSame([], Storage::disk(PesananService::DISK_BUKTI)->allFiles());
    }

    public function test_tanpa_file_ditolak(): void
    {
        $this->masukSebagai($this->buatPesanan());

        $this->post(route('cek-status.bukti'), [])
            ->assertSessionHasErrors(['bukti' => 'Pilih foto bukti transfer dulu.']);
    }

    public function test_upload_tanpa_sesi_ditolak_dan_tidak_menyimpan_file(): void
    {
        $this->buatPesanan();

        $this->post(route('cek-status.bukti'), ['bukti' => $this->berkasBukti()])
            ->assertRedirect(route('cek-status'))
            ->assertSessionHasErrors('umum');

        $this->assertSame([], Storage::disk(PesananService::DISK_BUKTI)->allFiles());
    }

    public function test_upload_ditolak_setelah_dp_diterima(): void
    {
        $pesanan = $this->buatPesanan();
        $this->masukSebagai($pesanan);
        $this->layanan()->ubahStatusBayar($pesanan, StatusBayar::DpDiterima);

        $this->post(route('cek-status.bukti'), ['bukti' => $this->berkasBukti()])
            ->assertRedirect(route('cek-status.hasil'))
            ->assertSessionHasErrors('bukti');

        $this->assertNull($pesanan->fresh()->bukti_dp);
        $this->assertSame([], Storage::disk(PesananService::DISK_BUKTI)->allFiles());
    }

    public function test_upload_ditolak_untuk_pesanan_dibatalkan(): void
    {
        $pesanan = $this->buatPesanan();
        $this->masukSebagai($pesanan);
        $this->layanan()->batalkan($pesanan, 'Dibatalkan admin');

        $this->post(route('cek-status.bukti'), ['bukti' => $this->berkasBukti()])
            ->assertSessionHasErrors('bukti');

        $this->assertNull($pesanan->fresh()->bukti_dp);
    }

    public function test_upload_hanya_menyentuh_pesanan_milik_sesi(): void
    {
        $a = $this->buatPesanan(['no_wa' => '081111111111']);
        $b = $this->buatPesanan(['no_wa' => '082222222222']);
        $this->masukSebagai($a, '081111111111');

        // Pelanggan mencoba menyisipkan id pesanan lain: isian itu tidak dipakai sama sekali
        $this->post(route('cek-status.bukti'), ['bukti' => $this->berkasBukti(), 'pesanan_id' => $b->id, 'kode' => $b->kode]);

        $this->assertNotNull($a->fresh()->bukti_dp);
        $this->assertNull($b->fresh()->bukti_dp);
    }

    // ------------------------------------------------------------------
    // Pembatas percobaan
    // ------------------------------------------------------------------

    public function test_terlalu_banyak_percobaan_dikembalikan_ke_form_dengan_pesan_jelas(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->post(route('cek-status.periksa'), ['kode' => 'DN-000000-XXXX', 'no_wa' => '081234567890']);
        }

        $this->from(route('cek-status'))
            ->post(route('cek-status.periksa'), ['kode' => 'DN-000000-XXXX', 'no_wa' => '081234567890'])
            ->assertRedirect(route('cek-status'))
            ->assertSessionHasErrors('umum');

        $this->assertStringContainsString('Terlalu banyak percobaan', session('errors')->first('umum'));
    }
}
