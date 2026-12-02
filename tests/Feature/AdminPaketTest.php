<?php

namespace Tests\Feature;

use App\Models\Paket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminPaketTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Foto unggahan disimpan di disk palsu, bukan di storage sungguhan
        Storage::fake('public');

        $this->actingAs(User::factory()->create());
    }

    /** Gambar PNG 1x1 asli, supaya lolos pemeriksaan jenis file tanpa butuh ekstensi GD. */
    private function fotoPng(string $nama = 'foto.png'): UploadedFile
    {
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==');

        return UploadedFile::fake()->createWithContent($nama, $png);
    }

    private function buatPaket(array $ubah = []): Paket
    {
        return Paket::create(array_merge([
            'kode' => 'paket-contoh',
            'nama' => 'Paket Contoh',
            'harga' => 25000,
            'isi' => ['Nasi', 'Ayam goreng'],
            'aktif' => true,
            'urutan' => 1,
        ], $ubah));
    }

    private function dataValid(array $ubah = []): array
    {
        return array_merge([
            'nama' => 'Paket Spesial',
            'harga' => 40000,
            'isi' => "Nasi\nAyam bakar\n\n  Sambal  \n",
            'sudah_termasuk' => 'Es Teh',
        ], $ubah);
    }

    public function test_daftar_menampilkan_semua_paket_termasuk_yang_nonaktif(): void
    {
        $this->buatPaket(['nama' => 'Paket Aktif', 'kode' => 'a']);
        $this->buatPaket(['nama' => 'Paket Mati', 'kode' => 'b', 'aktif' => false]);

        $this->get(route('admin.paket.index'))
            ->assertOk()
            ->assertSee('Paket Aktif')
            ->assertSee('Paket Mati')
            ->assertSee('Nonaktif');
    }

    public function test_tambah_paket_membuat_kode_dari_nama_dan_memecah_isi_per_baris(): void
    {
        $this->post(route('admin.paket.store'), $this->dataValid())
            ->assertRedirect(route('admin.paket.index'))
            ->assertSessionHas('sukses');

        $paket = Paket::firstWhere('kode', 'paket-spesial');

        $this->assertNotNull($paket);
        $this->assertSame(40000, $paket->harga);
        $this->assertTrue($paket->aktif);
        // Baris kosong dibuang dan spasi pinggir dipangkas
        $this->assertSame(['Nasi', 'Ayam bakar', 'Sambal'], $paket->isi);
    }

    public function test_kode_dibuat_unik_kalau_nama_sama(): void
    {
        $this->post(route('admin.paket.store'), $this->dataValid());
        $this->post(route('admin.paket.store'), $this->dataValid());

        $this->assertSame(
            ['paket-spesial', 'paket-spesial-2'],
            Paket::orderBy('id')->pluck('kode')->all()
        );
    }

    public function test_urutan_paket_baru_otomatis_di_belakang(): void
    {
        $this->buatPaket(['urutan' => 3]);

        $this->post(route('admin.paket.store'), $this->dataValid());

        $this->assertSame(4, Paket::firstWhere('kode', 'paket-spesial')->urutan);
    }

    public function test_foto_unggahan_disimpan_dengan_nama_acak_dan_dipakai_fotourl(): void
    {
        $this->post(route('admin.paket.store'), $this->dataValid(['foto' => $this->fotoPng('foto-saya.png')]))
            ->assertSessionHasNoErrors();

        $paket = Paket::firstWhere('kode', 'paket-spesial');

        $this->assertStringStartsWith('paket/', $paket->foto);
        $this->assertStringNotContainsString('foto-saya', $paket->foto);
        Storage::disk('public')->assertExists($paket->foto);
        $this->assertStringContainsString('/storage/' . $paket->foto, $paket->fotoUrl());
    }

    public function test_validasi_menolak_isian_yang_salah(): void
    {
        $this->post(route('admin.paket.store'), [
            'nama' => '',
            'harga' => 'murah',
            'isi' => '',
        ])->assertSessionHasErrors(['nama', 'harga', 'isi']);

        // Harga terlalu kecil (kemungkinan salah ketik)
        $this->post(route('admin.paket.store'), $this->dataValid(['harga' => 25]))
            ->assertSessionHasErrors(['harga' => 'Harga minimal Rp1.000. Tulis angka saja, tanpa titik.']);

        $this->assertSame(0, Paket::count());
    }

    public function test_foto_harus_jpg_png_atau_webp_dan_maksimal_2_mb(): void
    {
        $pdf = UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf');
        $this->post(route('admin.paket.store'), $this->dataValid(['foto' => $pdf]))
            ->assertSessionHasErrors('foto');

        $kebesaran = UploadedFile::fake()->createWithContent(
            'besar.png',
            base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==')
                . str_repeat('0', 3 * 1024 * 1024)
        );
        $this->post(route('admin.paket.store'), $this->dataValid(['foto' => $kebesaran]))
            ->assertSessionHasErrors(['foto' => 'Ukuran foto maksimal 2 MB.']);

        $this->assertSame(0, Paket::count());
    }

    public function test_ubah_paket_menyimpan_data_dan_tidak_mengubah_kode(): void
    {
        $paket = $this->buatPaket();

        $this->put(route('admin.paket.update', $paket), $this->dataValid(['nama' => 'Nama Baru', 'harga' => 31000, 'urutan' => 7]))
            ->assertRedirect(route('admin.paket.index'));

        $paket->refresh();

        $this->assertSame('Nama Baru', $paket->nama);
        $this->assertSame(31000, $paket->harga);
        $this->assertSame(7, $paket->urutan);
        $this->assertSame('paket-contoh', $paket->kode);
    }

    public function test_ganti_foto_menghapus_foto_unggahan_lama(): void
    {
        Storage::disk('public')->put('paket/lama.png', 'isi');
        $paket = $this->buatPaket(['foto' => 'paket/lama.png']);

        $this->put(route('admin.paket.update', $paket), $this->dataValid(['foto' => $this->fotoPng()]))
            ->assertSessionHasNoErrors();

        $paket->refresh();

        Storage::disk('public')->assertMissing('paket/lama.png');
        Storage::disk('public')->assertExists($paket->foto);
    }

    public function test_foto_bawaan_tahap_1_tidak_pernah_dihapus_dan_tetap_kalau_tidak_diganti(): void
    {
        $paket = $this->buatPaket(['foto' => 'images/paket-a.jpg']);

        // Tanpa unggah foto baru: foto lama tetap
        $this->put(route('admin.paket.update', $paket), $this->dataValid())->assertSessionHasNoErrors();
        $this->assertSame('images/paket-a.jpg', $paket->refresh()->foto);
        $this->assertStringContainsString('images/paket-a.jpg', $paket->fotoUrl());

        // Dengan foto baru: path images/ tidak dihapus lewat Storage (file itu milik Tahap 1)
        $this->put(route('admin.paket.update', $paket), $this->dataValid(['foto' => $this->fotoPng()]))
            ->assertSessionHasNoErrors();
        $this->assertStringStartsWith('paket/', $paket->refresh()->foto);
    }

    public function test_nonaktifkan_paket_menyembunyikannya_dari_beranda_lalu_aktifkan_lagi(): void
    {
        $paket = $this->buatPaket(['nama' => 'Paket Tampil']);
        $this->buatPaket(['nama' => 'Paket Lain', 'kode' => 'lain']);

        $this->get('/')->assertSee('Paket Tampil');

        $this->patch(route('admin.paket.aktif', $paket))->assertSessionHas('sukses');
        $this->assertFalse($paket->refresh()->aktif);
        $this->get('/')->assertDontSee('Paket Tampil')->assertSee('Paket Lain');

        $this->patch(route('admin.paket.aktif', $paket))->assertSessionHas('sukses');
        $this->assertTrue($paket->refresh()->aktif);
        $this->get('/')->assertSee('Paket Tampil');
    }

    public function test_menonaktifkan_paket_terakhir_memberi_peringatan(): void
    {
        $paket = $this->buatPaket();

        $this->patch(route('admin.paket.aktif', $paket))->assertSessionHas('peringatan');
    }

    public function test_form_tambah_dan_ubah_bisa_dibuka(): void
    {
        $paket = $this->buatPaket();

        $this->get(route('admin.paket.create'))->assertOk()->assertSee('Tambah Paket');
        $this->get(route('admin.paket.edit', $paket))
            ->assertOk()
            ->assertSee('Ubah Paket')
            ->assertSee('Paket Contoh')
            ->assertSee('Ayam goreng');
    }
}
