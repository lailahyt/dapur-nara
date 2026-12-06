<?php

namespace Tests\Feature;

use App\Enums\MetodeAmbil;
use App\Enums\StatusBayar;
use App\Enums\StatusPesanan;
use App\Exceptions\AturanPesananException;
use App\Models\Paket;
use App\Models\Pesanan;
use App\Services\KuotaService;
use App\Services\PesananService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Aturan usaha pesanan: total, DP, minimal, H-, kuota, pembatalan, dan status.
 *
 * Catatan: tes memakai SQLite di memori, yang tidak benar-benar menguji kunci baris
 * (lockForUpdate diabaikan SQLite). Tes di sini membuktikan LOGIKA kuotanya benar.
 * Perilaku dua pemesan bersamaan perlu dicoba manual di MySQL (lihat README).
 */
class PesananServiceTest extends TestCase
{
    use RefreshDatabase;

    private PesananService $layanan;

    protected function setUp(): void
    {
        parent::setUp();
        $this->layanan = app(PesananService::class);
    }

    private function paket(string $kode = 'paket-a', int $harga = 25000, bool $aktif = true): Paket
    {
        return Paket::firstOrCreate(
            ['kode' => $kode],
            ['nama' => 'Paket ' . $kode, 'harga' => $harga, 'isi' => ['Nasi'], 'aktif' => $aktif, 'urutan' => 1],
        );
    }

    private function tanggal(int $hariLagi = 5): string
    {
        return now()->addDays($hariLagi)->toDateString();
    }

    /** Data pesanan yang valid. $ganti menimpa isiannya. */
    private function data(array $ganti = []): array
    {
        return array_merge([
            'nama_pemesan' => 'Bu Sari',
            'no_wa' => '0812-3456-7890',
            'tanggal_ambil' => $this->tanggal(),
            'jam' => '10.00',
            'metode' => 'ambil',
            'items' => [['paket_id' => $this->paket()->id, 'jumlah' => 20]],
        ], $ganti);
    }

    private function itemBox(int $box): array
    {
        return [['paket_id' => $this->paket()->id, 'jumlah' => $box]];
    }

    /** Jalankan $aksi dan kembalikan pengecualian aturan yang dilempar. */
    private function tolak(callable $aksi): AturanPesananException
    {
        try {
            $aksi();
        } catch (AturanPesananException $e) {
            return $e;
        }

        $this->fail('Seharusnya ditolak dengan AturanPesananException.');
    }

    // ------------------------------------------------------------------
    // Pesanan valid: total, DP, harga dari database
    // ------------------------------------------------------------------

    public function test_pesanan_valid_tersimpan_dengan_total_dan_dp_yang_benar(): void
    {
        $a = $this->paket('paket-a', 25000);
        $b = $this->paket('paket-b', 30000);

        $pesanan = $this->layanan->buat($this->data([
            'items' => [
                ['paket_id' => $a->id, 'jumlah' => 12],  // 300.000
                ['paket_id' => $b->id, 'jumlah' => 8],   // 240.000
            ],
        ]));

        $this->assertSame(540000, $pesanan->total);
        $this->assertSame(270000, $pesanan->dp);
        $this->assertSame(270000, $pesanan->sisaPelunasan());
        $this->assertSame(20, $pesanan->totalBox());
        $this->assertCount(2, $pesanan->items);
        $this->assertDatabaseHas('item_pesanan', [
            'pesanan_id' => $pesanan->id, 'paket_id' => $a->id, 'nama_paket' => 'Paket paket-a',
            'harga_satuan' => 25000, 'jumlah' => 12, 'subtotal' => 300000,
        ]);
    }

    public function test_status_awal_nomor_wa_kode_dan_batas_dp(): void
    {
        $pesanan = $this->layanan->buat($this->data());

        $this->assertSame(StatusPesanan::Dikonfirmasi, $pesanan->status);
        $this->assertSame(StatusBayar::BelumDp, $pesanan->status_bayar);
        $this->assertSame('6281234567890', $pesanan->no_wa);
        $this->assertMatchesRegularExpression('/^DN-' . now()->format('ymd') . '-[A-HJ-NP-Z2-9]{4}$/', $pesanan->kode);
        $this->assertEqualsWithDelta(
            now()->addHours(24)->timestamp,
            $pesanan->batas_dp->timestamp,
            5,
        );
    }

    public function test_harga_selalu_dari_database_bukan_dari_form(): void
    {
        $paket = $this->paket('paket-a', 25000);

        // Form mencoba mengirim harga 1 rupiah. Isian itu harus diabaikan.
        $pesanan = $this->layanan->buat($this->data([
            'items' => [['paket_id' => $paket->id, 'jumlah' => 20, 'harga' => 1, 'harga_satuan' => 1, 'subtotal' => 20]],
            'total' => 20,
            'dp' => 1,
        ]));

        $this->assertSame(500000, $pesanan->total);
        $this->assertSame(250000, $pesanan->dp);
        $this->assertSame(25000, $pesanan->items->first()->harga_satuan);
    }

    public function test_harga_lama_tetap_tersimpan_walau_harga_paket_berubah(): void
    {
        $paket = $this->paket('paket-a', 25000);
        $pesanan = $this->layanan->buat($this->data());

        $paket->update(['harga' => 40000]);

        $this->assertSame(25000, $pesanan->fresh()->items->first()->harga_satuan);
        $this->assertSame(500000, $pesanan->fresh()->total);
    }

    public function test_dp_dibulatkan_ke_atas_ke_ribuan_dan_tidak_melebihi_total(): void
    {
        // 531.993 x 50% = 265.996,5 -> 266.000
        $this->assertSame(266000, $this->layanan->hitungDp(531993));
        // Sudah pas ribuan
        $this->assertSame(250000, $this->layanan->hitungDp(500000));
        // Total kecil: DP dibulatkan ke 1.000 tapi tidak boleh lebih dari total
        $this->assertSame(500, $this->layanan->hitungDp(500));
        $this->assertSame(1000, $this->layanan->hitungDp(1000));
    }

    public function test_paket_yang_sama_di_dua_baris_digabung(): void
    {
        $paket = $this->paket();

        $pesanan = $this->layanan->buat($this->data([
            'items' => [
                ['paket_id' => $paket->id, 'jumlah' => 10],
                ['paket_id' => (string) $paket->id, 'jumlah' => '10'],
            ],
        ]));

        $this->assertCount(1, $pesanan->items);
        $this->assertSame(20, $pesanan->items->first()->jumlah);
    }

    public function test_kode_pesanan_tidak_kembar(): void
    {
        $kode = [];
        for ($i = 0; $i < 5; $i++) {
            $kode[] = $this->layanan->buat($this->data(['tanggal_ambil' => $this->tanggal(5 + $i)]))->kode;
        }

        $this->assertCount(5, array_unique($kode));
    }

    // ------------------------------------------------------------------
    // Minimal pesan dan batas H-
    // ------------------------------------------------------------------

    public function test_pesanan_di_bawah_minimal_ditolak(): void
    {
        $e = $this->tolak(fn () => $this->layanan->buat($this->data(['items' => $this->itemBox(19)])));

        $this->assertSame('items', $e->kolom);
        $this->assertStringContainsString('Minimal pesanan 20 box', $e->getMessage());
        $this->assertDatabaseCount('pesanan', 0);
    }

    public function test_tepat_minimal_diterima(): void
    {
        $pesanan = $this->layanan->buat($this->data(['items' => $this->itemBox(20)]));

        $this->assertSame(20, $pesanan->totalBox());
    }

    public function test_tanggal_kurang_dari_h_min_2_ditolak(): void
    {
        foreach ([-1, 0, 1] as $hariLagi) {
            $e = $this->tolak(fn () => $this->layanan->buat($this->data(['tanggal_ambil' => $this->tanggal($hariLagi)])));

            $this->assertSame('tanggal_ambil', $e->kolom);
            $this->assertStringContainsString('H-2', $e->getMessage());
        }

        $this->assertDatabaseCount('pesanan', 0);
    }

    public function test_tanggal_tepat_h_min_2_diterima(): void
    {
        $pesanan = $this->layanan->buat($this->data(['tanggal_ambil' => $this->tanggal(2)]));

        $this->assertSame($this->tanggal(2), $pesanan->tanggal_ambil->toDateString());
    }

    public function test_tanggal_yang_tidak_ada_atau_salah_bentuk_ditolak(): void
    {
        foreach (['2027-02-31', '2027-13-01', 'besok', '', null, '5-12-2026'] as $tanggal) {
            $e = $this->tolak(fn () => $this->layanan->buat($this->data(['tanggal_ambil' => $tanggal])));

            $this->assertSame('tanggal_ambil', $e->kolom);
        }
    }

    // ------------------------------------------------------------------
    // Kuota
    // ------------------------------------------------------------------

    public function test_pesanan_melebihi_sisa_kuota_ditolak_dan_yang_pas_diterima(): void
    {
        $tanggal = $this->tanggal();
        app(KuotaService::class)->ubah($tanggal, 40);

        // Sisa 40. Pesanan 20 box diterima, sisa jadi 20.
        $this->layanan->buat($this->data(['items' => $this->itemBox(20)]));

        // 21 box melebihi sisa 20
        $e = $this->tolak(fn () => $this->layanan->buat($this->data(['items' => $this->itemBox(21)])));
        $this->assertSame('tanggal_ambil', $e->kolom);
        $this->assertStringContainsString('Sisa kuota tanggal ini 20 box', $e->getMessage());
        $this->assertDatabaseCount('pesanan', 1);

        // Tepat 20 box (pas dengan sisa) diterima
        $this->layanan->buat($this->data(['items' => $this->itemBox(20)]));
        $this->assertDatabaseCount('pesanan', 2);
        $this->assertSame(0, app(KuotaService::class)->sisaPada($tanggal));

        // Sudah penuh: pesanan berikutnya ditolak dengan pesan penuh
        $e = $this->tolak(fn () => $this->layanan->buat($this->data(['items' => $this->itemBox(20)])));
        $this->assertStringContainsString('sudah penuh', $e->getMessage());
    }

    public function test_pesanan_ditolak_tidak_meninggalkan_data_setengah_jadi(): void
    {
        app(KuotaService::class)->ubah($this->tanggal(), 10);

        $this->tolak(fn () => $this->layanan->buat($this->data(['items' => $this->itemBox(20)])));

        $this->assertDatabaseCount('pesanan', 0);
        $this->assertDatabaseCount('item_pesanan', 0);
    }

    public function test_kuota_bawaan_dipakai_dan_barisnya_dibuat_saat_pesan(): void
    {
        $this->assertDatabaseCount('kuota_harian', 0);

        $this->layanan->buat($this->data());

        $this->assertDatabaseCount('kuota_harian', 1);
        $this->assertDatabaseHas('kuota_harian', ['tanggal' => $this->tanggal(), 'kuota' => 50]);
    }

    public function test_tanggal_yang_ditutup_admin_tidak_bisa_dipesan(): void
    {
        app(KuotaService::class)->ubah($this->tanggal(), 0);

        $e = $this->tolak(fn () => $this->layanan->buat($this->data()));

        $this->assertStringContainsString('sudah penuh', $e->getMessage());
    }

    public function test_pembatalan_mengembalikan_kuota(): void
    {
        $tanggal = $this->tanggal();
        $kuota = app(KuotaService::class);
        $kuota->ubah($tanggal, 40);

        $pertama = $this->layanan->buat($this->data(['items' => $this->itemBox(40)]));
        $this->assertSame(0, $kuota->sisaPada($tanggal));

        // Penuh, pesanan baru ditolak
        $this->tolak(fn () => $this->layanan->buat($this->data(['items' => $this->itemBox(20)])));

        $this->layanan->batalkan($pertama, 'DP tidak dibayar');

        $this->assertSame(40, $kuota->sisaPada($tanggal));
        $this->assertSame(0, $kuota->terpakaiPada($tanggal));

        // Setelah dibatalkan, tanggal itu bisa dipesan lagi
        $this->layanan->buat($this->data(['items' => $this->itemBox(40)]));
        $this->assertSame(0, $kuota->sisaPada($tanggal));
    }

    // ------------------------------------------------------------------
    // Isian lain
    // ------------------------------------------------------------------

    public function test_nomor_wa_tidak_valid_ditolak(): void
    {
        $e = $this->tolak(fn () => $this->layanan->buat($this->data(['no_wa' => '12345'])));

        $this->assertSame('no_wa', $e->kolom);
    }

    public function test_jam_di_luar_daftar_ditolak(): void
    {
        $e = $this->tolak(fn () => $this->layanan->buat($this->data(['jam' => '03.00'])));

        $this->assertSame('jam', $e->kolom);
    }

    public function test_paket_nonaktif_atau_tidak_ada_ditolak(): void
    {
        $nonaktif = $this->paket('paket-lama', 20000, aktif: false);

        foreach ([$nonaktif->id, 99999] as $paketId) {
            $e = $this->tolak(fn () => $this->layanan->buat($this->data([
                'items' => [['paket_id' => $paketId, 'jumlah' => 20]],
            ])));

            $this->assertSame('items', $e->kolom);
        }

        $this->assertDatabaseCount('pesanan', 0);
    }

    public function test_jumlah_harus_bilangan_bulat_minimal_satu(): void
    {
        $paket = $this->paket();

        foreach ([0, -5, 'abc', 2.5, null] as $jumlah) {
            $e = $this->tolak(fn () => $this->layanan->buat($this->data([
                'items' => [['paket_id' => $paket->id, 'jumlah' => $jumlah]],
            ])));

            $this->assertSame('items', $e->kolom);
        }
    }

    public function test_tanpa_item_ditolak(): void
    {
        $e = $this->tolak(fn () => $this->layanan->buat($this->data(['items' => []])));

        $this->assertSame('items', $e->kolom);
    }

    public function test_antar_wajib_kecamatan_dan_alamat(): void
    {
        $e = $this->tolak(fn () => $this->layanan->buat($this->data(['metode' => 'antar', 'area' => 'Kota Lain', 'alamat' => 'Jl. A'])));
        $this->assertSame('area', $e->kolom);

        $e = $this->tolak(fn () => $this->layanan->buat($this->data(['metode' => 'antar', 'area' => 'Banjarmasin Barat', 'alamat' => '  '])));
        $this->assertSame('alamat', $e->kolom);

        $pesanan = $this->layanan->buat($this->data([
            'metode' => 'antar', 'area' => 'Banjarmasin Barat', 'alamat' => 'Jl. Contoh No. 1',
        ]));
        $this->assertSame(MetodeAmbil::Antar, $pesanan->metode);
        $this->assertSame('Banjarmasin Barat', $pesanan->area);
    }

    public function test_ambil_sendiri_mengosongkan_area_dan_alamat(): void
    {
        $pesanan = $this->layanan->buat($this->data(['metode' => 'ambil', 'area' => 'Banjarmasin Barat', 'alamat' => 'Jl. A']));

        $this->assertNull($pesanan->area);
        $this->assertNull($pesanan->alamat);
    }

    // ------------------------------------------------------------------
    // Status bayar, selesai, batal
    // ------------------------------------------------------------------

    public function test_selesai_ditolak_kalau_belum_lunas(): void
    {
        $pesanan = $this->layanan->buat($this->data());

        foreach ([StatusBayar::BelumDp, StatusBayar::DpDiterima] as $status) {
            $this->layanan->ubahStatusBayar($pesanan, $status);

            $this->tolak(fn () => $this->layanan->tandaiSelesai($pesanan));
            $this->assertSame(StatusPesanan::Dikonfirmasi, $pesanan->fresh()->status);
        }
    }

    public function test_selesai_diterima_kalau_lunas(): void
    {
        $pesanan = $this->layanan->buat($this->data());

        $this->layanan->ubahStatusBayar($pesanan, StatusBayar::Lunas);
        $this->layanan->tandaiSelesai($pesanan);

        $this->assertSame(StatusPesanan::Selesai, $pesanan->fresh()->status);
    }

    public function test_pesanan_selesai_atau_dibatalkan_tidak_bisa_diubah_lagi(): void
    {
        $selesai = $this->layanan->buat($this->data(['tanggal_ambil' => $this->tanggal(5)]));
        $this->layanan->ubahStatusBayar($selesai, StatusBayar::Lunas);
        $this->layanan->tandaiSelesai($selesai);

        $batal = $this->layanan->buat($this->data(['tanggal_ambil' => $this->tanggal(6)]));
        $this->layanan->batalkan($batal, 'Pelanggan membatalkan');

        foreach ([$selesai, $batal] as $pesanan) {
            $this->tolak(fn () => $this->layanan->ubahStatusBayar($pesanan, StatusBayar::BelumDp));
            $this->tolak(fn () => $this->layanan->batalkan($pesanan, 'Coba lagi'));
        }

        $this->tolak(fn () => $this->layanan->tandaiSelesai($batal));
        $this->assertSame(StatusBayar::Lunas, $selesai->fresh()->status_bayar);
    }

    public function test_pembatalan_wajib_alasan(): void
    {
        $pesanan = $this->layanan->buat($this->data());

        foreach (['', '   ', str_repeat('a', 501)] as $alasan) {
            $e = $this->tolak(fn () => $this->layanan->batalkan($pesanan, $alasan));
            $this->assertSame('alasan', $e->kolom);
        }

        $this->assertSame(StatusPesanan::Dikonfirmasi, $pesanan->fresh()->status);

        $this->layanan->batalkan($pesanan, '  DP tidak dibayar  ');

        $this->assertSame(StatusPesanan::Dibatalkan, $pesanan->fresh()->status);
        $this->assertSame('DP tidak dibayar', $pesanan->fresh()->alasan_batal);
    }

    public function test_status_bayar_bisa_diubah_antar_tiga_nilai(): void
    {
        $pesanan = $this->layanan->buat($this->data());

        foreach ([StatusBayar::DpDiterima, StatusBayar::Lunas, StatusBayar::DpDiterima, StatusBayar::BelumDp] as $status) {
            $this->layanan->ubahStatusBayar($pesanan, $status);

            $this->assertSame($status, Pesanan::find($pesanan->id)->status_bayar);
        }
    }
}
