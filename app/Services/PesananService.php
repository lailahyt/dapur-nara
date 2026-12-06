<?php

namespace App\Services;

use App\Enums\MetodeAmbil;
use App\Enums\StatusBayar;
use App\Enums\StatusPesanan;
use App\Exceptions\AturanPesananException;
use App\Models\ItemPesanan;
use App\Models\Paket;
use App\Models\Pesanan;
use App\Support\Katering;
use App\Support\Pengaturan;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Semua aturan usaha untuk pesanan ada di sini, bukan di controller:
 * menyimpan pesanan baru, mengubah status bayar, menandai selesai, dan membatalkan.
 *
 * Pemeriksaan isian form (panjang teks, format) dikerjakan PesananRequest. Kelas ini
 * memeriksa ulang aturan yang menyangkut uang dan kuota, karena kalender di browser
 * hanya tampilan dan tidak boleh dipercaya.
 *
 * Pelanggaran aturan dilempar sebagai AturanPesananException dengan pesan Indonesia.
 */
class PesananService
{
    /** Bukti transfer disimpan di disk privat (storage/app/private), bukan folder publik. */
    public const DISK_BUKTI = 'local';

    /** Huruf dan angka untuk kode pesanan, tanpa 0, O, 1, dan I yang mudah tertukar. */
    private const HURUF_KODE = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    public function __construct(private readonly KuotaService $kuota)
    {
    }

    /**
     * Simpan pesanan baru.
     *
     * @param array{
     *     nama_pemesan: string,
     *     no_wa: string,
     *     tanggal_ambil: string,
     *     jam: string,
     *     metode: string|MetodeAmbil,
     *     area?: ?string,
     *     alamat?: ?string,
     *     catatan?: ?string,
     *     items: list<array{paket_id: int|string, jumlah: int|string}>
     * } $data
     *
     * @throws AturanPesananException
     */
    public function buat(array $data): Pesanan
    {
        $noWa = Katering::normalisasiWa((string) ($data['no_wa'] ?? ''));
        if ($noWa === null) {
            throw new AturanPesananException('Nomor WhatsApp tidak valid. Contoh: 0812 3456 7890.', 'no_wa');
        }

        $tanggal = $this->periksaTanggalAmbil($data['tanggal_ambil'] ?? null);

        $jam = (string) ($data['jam'] ?? '');
        if (! in_array($jam, Pengaturan::get('jam', []), true)) {
            throw new AturanPesananException('Jam yang dipilih tidak tersedia.', 'jam');
        }

        $metode = ($data['metode'] ?? null) instanceof MetodeAmbil ? $data['metode'] : MetodeAmbil::tryFrom((string) ($data['metode'] ?? ''));
        if ($metode === null) {
            throw new AturanPesananException('Pilih cara pengambilan: ambil sendiri atau diantar.', 'metode');
        }

        [$area, $alamat] = $this->periksaPengantaran($metode, $data['area'] ?? null, $data['alamat'] ?? null);

        $jumlahPerPaket = $this->gabungkanItem($data['items'] ?? []);
        $totalBox = array_sum($jumlahPerPaket);

        $this->periksaMinimal($totalBox);

        return DB::transaction(function () use ($data, $noWa, $tanggal, $jam, $metode, $area, $alamat, $jumlahPerPaket, $totalBox) {
            $tanggalTeks = $tanggal->toDateString();

            // Kunci baris kuota tanggal ini. Pesanan lain untuk tanggal yang sama menunggu di sini
            // sampai transaksi ini selesai, jadi dua pesanan tidak bisa sama-sama lolos
            // kalau sisa kuota hanya cukup untuk satu.
            $kuota = $this->kuota->kunci($tanggalTeks);
            $sisa = max(0, $kuota - $this->kuota->terpakaiPada($tanggalTeks));

            if ($totalBox > $sisa) {
                throw new AturanPesananException(
                    $sisa > 0
                        ? "Sisa kuota tanggal ini {$sisa} box. Kurangi jumlah pesanan atau pilih tanggal lain."
                        : 'Kuota tanggal ini sudah penuh. Silakan pilih tanggal lain.',
                    'tanggal_ambil',
                );
            }

            // Harga SELALU dari database, tidak pernah dari form
            $paket = Paket::query()
                ->where('aktif', true)
                ->whereIn('id', array_keys($jumlahPerPaket))
                ->get()
                ->keyBy('id');

            if ($paket->count() !== count($jumlahPerPaket)) {
                throw new AturanPesananException(
                    'Ada paket yang sudah tidak tersedia. Muat ulang halaman lalu pilih lagi.',
                    'items',
                );
            }

            $baris = [];
            $total = 0;
            foreach ($jumlahPerPaket as $paketId => $jumlah) {
                $p = $paket[$paketId];
                $subtotal = $p->harga * $jumlah;
                $total += $subtotal;

                $baris[] = [
                    'paket_id' => $p->id,
                    'nama_paket' => $p->nama,
                    'harga_satuan' => $p->harga,
                    'jumlah' => $jumlah,
                    'subtotal' => $subtotal,
                ];
            }

            $pesanan = Pesanan::create([
                'kode' => $this->buatKode(),
                'nama_pemesan' => trim((string) $data['nama_pemesan']),
                'no_wa' => $noWa,
                'tanggal_ambil' => $tanggalTeks,
                'jam' => $jam,
                'metode' => $metode,
                'area' => $area,
                'alamat' => $alamat,
                'catatan' => filled($data['catatan'] ?? null) ? trim((string) $data['catatan']) : null,
                'total' => $total,
                'dp' => $this->hitungDp($total),
                'status' => StatusPesanan::Dikonfirmasi,
                'status_bayar' => StatusBayar::BelumDp,
                'batas_dp' => now()->addHours((int) Pengaturan::get('batas_jam_dp', 24)),
            ]);

            foreach ($baris as $item) {
                ItemPesanan::create($item + ['pesanan_id' => $pesanan->id]);
            }

            return $pesanan->load('items');
        });
    }

    /**
     * Cari pesanan untuk halaman cek status. Cocok hanya kalau kode DAN nomor WhatsApp sama.
     * Kode tidak peka huruf besar-kecil dan spasi diabaikan. Nomor boleh diketik dengan format apa pun.
     *
     * Hasil null untuk SEMUA kegagalan (kode tidak ada, nomor salah, nomor tidak valid), jadi
     * penanya tidak bisa tahu mana yang salah. Perbandingan nomor memakai hash_equals, dan
     * dilakukan juga saat kode tidak ditemukan supaya waktunya tidak membocorkan keberadaan kode.
     */
    public function cariUntukCekStatus(string $kode, string $noWa): ?Pesanan
    {
        $kode = strtoupper((string) preg_replace('/\s+/', '', $kode));
        $noWaBaku = Katering::normalisasiWa($noWa);

        $pesanan = $kode === '' ? null : Pesanan::with('items')->where('kode', $kode)->first();

        $pembanding = $pesanan?->no_wa ?? str_repeat('0', 13);
        $cocok = hash_equals($pembanding, (string) $noWaBaku) && $noWaBaku !== null && $pesanan !== null;

        return $cocok ? $pesanan : null;
    }

    /**
     * Simpan bukti transfer DP dari pelanggan. Bukti baru menggantikan yang lama (file lama dihapus).
     * Nama file diacak oleh Laravel, nama asli dari pelanggan tidak dipakai.
     *
     * @throws AturanPesananException kalau DP sudah diterima atau pesanan sudah selesai atau dibatalkan
     */
    public function simpanBuktiDp(Pesanan $pesanan, UploadedFile $berkas): Pesanan
    {
        return DB::transaction(function () use ($pesanan, $berkas) {
            $pesanan = $this->kunciPesanan($pesanan);

            if (! $pesanan->bisaUnggahBukti()) {
                throw new AturanPesananException(
                    'Bukti hanya bisa dikirim selama DP belum diterima dan pesanan masih berjalan.',
                    'bukti',
                );
            }

            $lama = $pesanan->bukti_dp;
            $baru = Storage::disk(self::DISK_BUKTI)->putFile('bukti-dp', $berkas);

            if ($baru === false) {
                throw new AturanPesananException('Bukti gagal disimpan. Coba kirim sekali lagi.', 'bukti');
            }

            try {
                $pesanan->update(['bukti_dp' => $baru]);
            } catch (\Throwable $e) {
                Storage::disk(self::DISK_BUKTI)->delete($baru);   // jangan tinggalkan file tanpa catatan
                throw $e;
            }

            if (filled($lama)) {
                Storage::disk(self::DISK_BUKTI)->delete($lama);
            }

            return $pesanan;
        });
    }

    /**
     * DP = total x persen DP, dibulatkan ke atas ke ribuan terdekat, tidak lebih dari total.
     * Dihitung dengan bilangan bulat supaya tidak ada selisih pembulatan desimal.
     */
    public function hitungDp(int $total): int
    {
        $persen = (int) Pengaturan::get('dp_persen', 50);

        // ceil(total x persen / 100 / 1000) = ceil(total x persen / 100000)
        $ribuan = intdiv($total * $persen + 99999, 100000);

        return min($total, $ribuan * 1000);
    }

    /**
     * Ubah status pembayaran (admin). Hanya untuk pesanan yang masih berjalan:
     * pesanan selesai atau dibatalkan tidak diubah lagi.
     *
     * @throws AturanPesananException
     */
    public function ubahStatusBayar(Pesanan $pesanan, StatusBayar $statusBaru): Pesanan
    {
        return DB::transaction(function () use ($pesanan, $statusBaru) {
            $pesanan = $this->kunciPesanan($pesanan);
            $this->pastikanMasihBerjalan($pesanan, 'status bayar');

            $pesanan->update(['status_bayar' => $statusBaru]);

            return $pesanan;
        });
    }

    /**
     * Tandai pesanan selesai (sudah diambil atau diantar). Hanya kalau sudah Lunas.
     *
     * @throws AturanPesananException
     */
    public function tandaiSelesai(Pesanan $pesanan): Pesanan
    {
        return DB::transaction(function () use ($pesanan) {
            $pesanan = $this->kunciPesanan($pesanan);
            $this->pastikanMasihBerjalan($pesanan, 'status');

            if ($pesanan->status_bayar !== StatusBayar::Lunas) {
                throw new AturanPesananException(
                    'Pesanan baru bisa ditandai selesai setelah statusnya Lunas. Ubah status bayar ke Lunas dulu.',
                );
            }

            $pesanan->update(['status' => StatusPesanan::Selesai]);

            return $pesanan;
        });
    }

    /**
     * Batalkan pesanan (admin). Alasan wajib diisi. Kuota tanggal itu kembali dengan sendirinya,
     * karena kuota terpakai hanya menghitung pesanan yang tidak dibatalkan.
     *
     * @throws AturanPesananException
     */
    public function batalkan(Pesanan $pesanan, string $alasan): Pesanan
    {
        $alasan = trim($alasan);

        if ($alasan === '') {
            throw new AturanPesananException('Alasan pembatalan wajib diisi.', 'alasan');
        }
        if (mb_strlen($alasan) > 500) {
            throw new AturanPesananException('Alasan pembatalan maksimal 500 karakter.', 'alasan');
        }

        return DB::transaction(function () use ($pesanan, $alasan) {
            $pesanan = $this->kunciPesanan($pesanan);
            $this->pastikanMasihBerjalan($pesanan, 'status');

            $pesanan->update(['status' => StatusPesanan::Dibatalkan, 'alasan_batal' => $alasan]);

            return $pesanan;
        });
    }

    // ------------------------------------------------------------------
    // Bagian dalam
    // ------------------------------------------------------------------

    /** Ambil ulang pesanan dari database dengan baris terkunci, supaya yang diubah data terbaru. */
    private function kunciPesanan(Pesanan $pesanan): Pesanan
    {
        return Pesanan::query()->whereKey($pesanan->getKey())->lockForUpdate()->firstOrFail();
    }

    /** @throws AturanPesananException kalau pesanan sudah selesai atau dibatalkan */
    private function pastikanMasihBerjalan(Pesanan $pesanan, string $yangDiubah): void
    {
        if ($pesanan->status !== StatusPesanan::Dikonfirmasi) {
            throw new AturanPesananException(
                "Pesanan yang sudah {$pesanan->status->label()} tidak bisa diubah {$yangDiubah}-nya lagi.",
            );
        }
    }

    /**
     * Baca "Y-m-d" menjadi tanggal. Memakai regex dan checkdate karena createFromFormat
     * diam-diam membulatkan tanggal yang tidak ada (31 Februari menjadi 3 Maret).
     *
     * @throws AturanPesananException
     */
    private function bacaTanggal(mixed $nilai): CarbonImmutable
    {
        if (is_string($nilai) && preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $nilai, $b) && checkdate((int) $b[2], (int) $b[3], (int) $b[1])) {
            return CarbonImmutable::createFromFormat('!Y-m-d', $nilai);
        }

        throw new AturanPesananException('Pilih tanggal ambil atau antar.', 'tanggal_ambil');
    }

    /**
     * Baca tanggal ambil ("Y-m-d") dan pastikan tidak kurang dari batas H-.
     * Dipakai juga oleh PesananRequest supaya pesan errornya sama persis.
     *
     * @throws AturanPesananException
     */
    public function periksaTanggalAmbil(mixed $nilai): CarbonImmutable
    {
        $tanggal = $this->bacaTanggal($nilai);
        $palingAwal = $this->kuota->tanggalPalingAwal();

        if ($tanggal < $palingAwal) {
            $batas = (int) Pengaturan::get('batas_hari', 2);
            $teks = $palingAwal->locale('id')->translatedFormat('l, j F Y');

            throw new AturanPesananException(
                "Pesanan paling lambat H-{$batas}. Pilih tanggal {$teks} atau setelahnya.",
                'tanggal_ambil',
            );
        }

        return $tanggal;
    }

    /**
     * Total semua paket dalam satu pesanan tidak boleh kurang dari minimal.
     *
     * @throws AturanPesananException
     */
    public function periksaMinimal(int $totalBox): void
    {
        $minimal = (int) Pengaturan::get('minimal_box', 20);

        if ($totalBox < $minimal) {
            throw new AturanPesananException(
                "Minimal pesanan {$minimal} box. Pesananmu baru {$totalBox} box.",
                'items',
            );
        }
    }

    /**
     * Kalau diambil sendiri, area dan alamat dikosongkan. Kalau diantar, keduanya wajib
     * dan area harus salah satu kecamatan yang dilayani.
     *
     * @return array{0: ?string, 1: ?string} area dan alamat
     * @throws AturanPesananException
     */
    private function periksaPengantaran(MetodeAmbil $metode, mixed $area, mixed $alamat): array
    {
        if ($metode === MetodeAmbil::Ambil) {
            return [null, null];
        }

        if (! is_string($area) || ! in_array($area, Pengaturan::get('kecamatan', []), true)) {
            throw new AturanPesananException('Pilih kecamatan tujuan pengantaran.', 'area');
        }

        $alamat = is_string($alamat) ? trim($alamat) : '';
        if ($alamat === '') {
            throw new AturanPesananException('Alamat pengantaran wajib diisi.', 'alamat');
        }

        return [$area, $alamat];
    }

    /**
     * Rapikan daftar item dari form: paket yang sama digabung, jumlah harus bilangan bulat
     * minimal 1. Hasilnya [paket_id => jumlah].
     *
     * @param  mixed $items
     * @return array<int, int>
     * @throws AturanPesananException
     */
    private function gabungkanItem(mixed $items): array
    {
        $hasil = [];

        foreach (is_array($items) ? $items : [] as $item) {
            $paketId = filter_var($item['paket_id'] ?? null, FILTER_VALIDATE_INT);
            $jumlah = filter_var($item['jumlah'] ?? null, FILTER_VALIDATE_INT);

            if ($paketId === false || $paketId < 1 || $jumlah === false || $jumlah < 1) {
                throw new AturanPesananException('Jumlah tiap paket harus bilangan bulat, minimal 1.', 'items');
            }

            $hasil[$paketId] = ($hasil[$paketId] ?? 0) + $jumlah;
        }

        if ($hasil === []) {
            throw new AturanPesananException('Pilih minimal satu paket.', 'items');
        }

        return $hasil;
    }

    /**
     * Kode unik: "DN-" + ymd + "-" + 4 karakter acak, misalnya DN-261202-K7P2.
     * Kalau kebetulan sudah dipakai, dibuat ulang. Kolom `kode` juga unik di database
     * sebagai pengaman terakhir.
     */
    private function buatKode(): string
    {
        $awal = 'DN-' . now()->format('ymd') . '-';

        for ($percobaan = 0; $percobaan < 10; $percobaan++) {
            $acak = '';
            for ($i = 0; $i < 4; $i++) {
                $acak .= self::HURUF_KODE[random_int(0, strlen(self::HURUF_KODE) - 1)];
            }

            if (! Pesanan::where('kode', $awal . $acak)->exists()) {
                return $awal . $acak;
            }
        }

        throw new AturanPesananException('Gagal membuat kode pesanan. Coba kirim sekali lagi.');
    }
}
