<?php

namespace Tests\Feature;

use App\Enums\MetodeAmbil;
use App\Enums\StatusPesanan;
use App\Models\ItemPesanan;
use App\Models\Paket;
use App\Models\Pesanan;
use App\Services\KuotaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

/** GET /kuota?bulan=YYYY-MM : data kuota untuk kalender pelanggan. */
class KuotaJsonTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Jam diatur ke tanggal 15 pada bulan berjalan, supaya "kemarin" sampai "11 hari lagi"
        // selalu jatuh di bulan yang sama (kalender hanya bisa meminta bulan ini dan sesudahnya).
        $this->travelTo(now()->startOfMonth()->addDays(14)->setTime(10, 0));
    }

    private function tanggal(int $hariLagi): string
    {
        return now()->addDays($hariLagi)->toDateString();
    }

    private function buatPesanan(string $tanggal, int $box, StatusPesanan $status = StatusPesanan::Dikonfirmasi): void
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
    }

    /** Ambil data satu tanggal dari JSON bulannya. */
    private function data(string $tanggal): array
    {
        $json = $this->getJson('/kuota?bulan=' . substr($tanggal, 0, 7))->assertOk()->json();

        return $json[$tanggal];
    }

    public function test_mengembalikan_semua_tanggal_dalam_bulan_dengan_empat_isian(): void
    {
        $bulan = now()->format('Y-m');

        $json = $this->getJson('/kuota?bulan=' . $bulan)->assertOk()->json();

        $this->assertCount(now()->daysInMonth, $json);
        $this->assertSame($bulan . '-01', array_key_first($json));
        foreach ($json as $isi) {
            $this->assertSame(['kuota', 'terpakai', 'sisa', 'status'], array_keys($isi));
        }
    }

    public function test_tanpa_parameter_memakai_bulan_ini_dan_tidak_butuh_login(): void
    {
        $json = $this->getJson('/kuota')->assertOk()->json();

        $this->assertCount(now()->daysInMonth, $json);
    }

    public function test_tanggal_kosong_tersedia_dengan_kuota_bawaan(): void
    {
        $this->assertSame(
            ['kuota' => 50, 'terpakai' => 0, 'sisa' => 50, 'status' => 'tersedia'],
            $this->data($this->tanggal(10)),
        );
    }

    public function test_status_hampir_penuh_dan_penuh(): void
    {
        $hampir = $this->tanggal(10);
        $penuh = $this->tanggal(11);
        $this->buatPesanan($hampir, 42);
        $this->buatPesanan($penuh, 50);

        $this->assertSame(
            ['kuota' => 50, 'terpakai' => 42, 'sisa' => 8, 'status' => 'hampir_penuh'],
            $this->data($hampir),
        );
        $this->assertSame(
            ['kuota' => 50, 'terpakai' => 50, 'sisa' => 0, 'status' => 'penuh'],
            $this->data($penuh),
        );
    }

    public function test_sisa_tepat_20_persen_masih_tersedia(): void
    {
        $tanggal = $this->tanggal(10);
        $this->buatPesanan($tanggal, 40); // sisa 10 = 20% dari 50, belum "hampir penuh"

        $this->assertSame('tersedia', $this->data($tanggal)['status']);
    }

    public function test_tanggal_yang_ditutup_admin_berstatus_penuh(): void
    {
        $tanggal = $this->tanggal(10);
        app(KuotaService::class)->ubah($tanggal, 0);

        $this->assertSame(
            ['kuota' => 0, 'terpakai' => 0, 'sisa' => 0, 'status' => 'penuh'],
            $this->data($tanggal),
        );
    }

    public function test_tanggal_lewat_batas_h_min_2_berstatus_tertutup(): void
    {
        // Kemarin, hari ini, dan besok sudah lewat batas. Lusa (H-2) masih bisa.
        foreach ([-1, 0, 1] as $hariLagi) {
            $this->assertSame('tertutup', $this->data($this->tanggal($hariLagi))['status'], "hari ke {$hariLagi}");
        }

        $this->assertSame('tersedia', $this->data($this->tanggal(2))['status']);
    }

    public function test_pesanan_dibatalkan_tidak_dihitung(): void
    {
        $tanggal = $this->tanggal(10);
        $this->buatPesanan($tanggal, 50, StatusPesanan::Dibatalkan);
        $this->buatPesanan($tanggal, 12);

        $data = $this->data($tanggal);

        $this->assertSame(12, $data['terpakai']);
        $this->assertSame(38, $data['sisa']);
    }

    public function test_pesanan_tanggal_lain_tidak_ikut_dihitung(): void
    {
        $this->buatPesanan($this->tanggal(10), 30);

        $this->assertSame(0, $this->data($this->tanggal(11))['terpakai']);
    }

    public function test_hanya_beberapa_kueri_bukan_satu_per_tanggal(): void
    {
        $this->buatPesanan($this->tanggal(10), 5);

        DB::enableQueryLog();
        $this->getJson('/kuota?bulan=' . now()->format('Y-m'))->assertOk();
        $jumlahKueri = count(DB::getQueryLog());
        DB::disableQueryLog();

        $this->assertLessThanOrEqual(3, $jumlahKueri);
    }

    public function test_bulan_yang_tidak_valid_atau_di_luar_jangkauan_dijawab_422(): void
    {
        $tidakValid = [
            'abc',
            '2026-13',
            '2026-1',
            '2026-12-01',
            now()->startOfMonth()->subMonth()->format('Y-m'), // bulan lalu
            now()->startOfMonth()->addMonths(13)->format('Y-m'), // terlalu jauh
        ];

        foreach ($tidakValid as $bulan) {
            $this->getJson('/kuota?bulan=' . $bulan)
                ->assertStatus(422)
                ->assertJsonStructure(['pesan']);
        }
    }

    public function test_bulan_ini_dan_12_bulan_ke_depan_diterima(): void
    {
        $this->getJson('/kuota?bulan=' . now()->startOfMonth()->format('Y-m'))->assertOk();
        $this->getJson('/kuota?bulan=' . now()->startOfMonth()->addMonths(12)->format('Y-m'))->assertOk();
    }
}
