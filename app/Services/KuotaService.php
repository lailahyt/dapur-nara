<?php

namespace App\Services;

use App\Enums\StatusPesanan;
use App\Support\Pengaturan;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use DomainException;
use Illuminate\Support\Facades\DB;

/**
 * Kuota harian: berapa box yang boleh dipesan di satu tanggal.
 *
 * Aturan:
 *  - Tanggal tanpa baris di tabel `kuota_harian` memakai kuota bawaan
 *    (Pengaturan::get('kuota_harian')).
 *  - Kuota terpakai = jumlah box semua pesanan di tanggal itu yang TIDAK dibatalkan.
 *  - Sisa = kuota dikurangi terpakai (tidak pernah negatif).
 *
 * Catatan teknis: tabel `kuota_harian` dan `pesanan` dibaca dan ditulis lewat query
 * builder dengan tanggal berbentuk teks "Y-m-d". Ini disengaja. Model Eloquent dengan
 * cast "date" bisa menyimpan "Y-m-d 00:00:00" di SQLite (dipakai tes), sehingga
 * kolom unik `tanggal` bisa terisi dua kali untuk tanggal yang sama.
 *
 * Kelas ini dipakai admin (halaman Kuota), PesananService (memeriksa kuota saat pesanan
 * disimpan), dan endpoint JSON untuk kalender pelanggan.
 */
class KuotaService
{
    /** Kuota untuk tanggal yang belum diatur khusus. */
    public function kuotaBawaan(): int
    {
        return (int) Pengaturan::get('kuota_harian', 50);
    }

    /**
     * Kuota, terpakai, dan sisa untuk sederet tanggal berurutan, mulai dari $mulai
     * sebanyak $jumlahHari hari (halaman admin memakai 7 hari, satu minggu).
     * Hanya dua kueri (kuota yang diatur dan jumlah box), bukan satu kueri per tanggal.
     *
     * @return list<array{tanggal: CarbonImmutable, kuota: int, terpakai: int, sisa: int, diatur: bool, status: string, lewat: bool}>
     */
    public function rentang(CarbonInterface $mulai, int $jumlahHari): array
    {
        $awal = $mulai->toImmutable()->startOfDay();
        $akhirEksklusif = $awal->addDays($jumlahHari);
        $hariIni = now()->startOfDay()->toImmutable();

        $diatur = DB::table('kuota_harian')
            ->where('tanggal', '>=', $awal->toDateString())
            ->where('tanggal', '<', $akhirEksklusif->toDateString())
            ->pluck('kuota', 'tanggal')
            ->mapWithKeys(fn ($kuota, $tanggal) => [substr((string) $tanggal, 0, 10) => (int) $kuota]);

        $terpakai = $this->terpakaiPerTanggal($awal, $akhirEksklusif);

        $hasil = [];
        for ($hari = $awal; $hari < $akhirEksklusif; $hari = $hari->addDay()) {
            $kunci = $hari->toDateString();
            $kuota = $diatur->get($kunci, $this->kuotaBawaan());
            $dipakai = (int) ($terpakai[$kunci] ?? 0);
            $sisa = max(0, $kuota - $dipakai);

            $hasil[] = [
                'tanggal' => $hari,
                'kuota' => $kuota,
                'terpakai' => $dipakai,
                'sisa' => $sisa,
                'diatur' => $diatur->has($kunci),
                'status' => $this->statusSisa($kuota, $sisa),
                'lewat' => $hari < $hariIni,
            ];
        }

        return $hasil;
    }

    /**
     * Status ketersediaan satu tanggal: "tersedia", "hampir_penuh" (sisa di bawah 20% kuota),
     * atau "penuh" (sisa 0, termasuk tanggal yang ditutup dengan kuota 0).
     */
    public function statusSisa(int $kuota, int $sisa): string
    {
        if ($sisa <= 0) {
            return 'penuh';
        }

        return $sisa < $kuota * 0.2 ? 'hampir_penuh' : 'tersedia';
    }

    /**
     * Ubah kuota satu tanggal.
     *
     * Dikerjakan dalam satu transaksi dengan baris tanggal itu dikunci (lockForUpdate),
     * cara yang sama dengan penyimpanan pesanan, jadi pesanan yang masuk bersamaan
     * tidak bisa menyelip di antara pemeriksaan dan penyimpanan.
     *
     * @throws DomainException kalau kuota baru lebih kecil dari box yang sudah dipesan
     */
    public function ubah(string $tanggal, int $kuota): void
    {
        DB::transaction(function () use ($tanggal, $kuota) {
            $this->kunci($tanggal);

            $terpakai = $this->terpakaiPada($tanggal);

            if ($kuota < $terpakai) {
                $teksTanggal = CarbonImmutable::parse($tanggal)->locale('id')->translatedFormat('l, j F Y');

                // Melempar pengecualian membatalkan transaksi, jadi baris yang baru dibuat ikut hilang
                throw new DomainException(
                    "Kuota {$teksTanggal} tidak bisa kurang dari {$terpakai} box, karena sudah ada pesanan sebanyak itu. "
                    . 'Pilih angka yang lebih besar, atau batalkan pesanan lebih dulu.'
                );
            }

            DB::table('kuota_harian')
                ->where('tanggal', $tanggal)
                ->update(['kuota' => $kuota, 'updated_at' => now()]);
        });
    }

    /**
     * Pastikan baris kuota untuk satu tanggal ada, lalu kunci (lockForUpdate) dan kembalikan kuotanya.
     *
     * HARUS dipanggil di dalam DB::transaction. Kunci baru dilepas saat transaksi selesai, jadi dua
     * proses yang menyentuh tanggal yang sama berjalan bergantian: yang kedua menunggu sampai yang
     * pertama selesai, lalu menghitung kuota terpakai dengan pesanan pertama sudah ikut terhitung.
     * Dipakai oleh ubah() dan PesananService::buat().
     */
    public function kunci(string $tanggal): int
    {
        $sekarang = now();

        // Pastikan barisnya ada (tidak error kalau sudah ada)
        DB::table('kuota_harian')->insertOrIgnore([
            'tanggal' => $tanggal,
            'kuota' => $this->kuotaBawaan(),
            'created_at' => $sekarang,
            'updated_at' => $sekarang,
        ]);

        $baris = DB::table('kuota_harian')->where('tanggal', $tanggal)->lockForUpdate()->first();

        return (int) $baris->kuota;
    }

    /**
     * Tanggal paling awal yang boleh dipilih pelanggan: hari ini ditambah batas H-.
     * Tanggal sebelum ini "tertutup" (tidak bisa dipesan lagi).
     */
    public function tanggalPalingAwal(): CarbonImmutable
    {
        return now()->startOfDay()->addDays((int) Pengaturan::get('batas_hari', 2))->toImmutable();
    }

    /**
     * Data kuota satu bulan untuk kalender pelanggan (GET /kuota?bulan=YYYY-MM).
     * Kunci berupa tanggal "Y-m-d". Status: tersedia, hampir_penuh, penuh, atau tertutup
     * (sudah lewat batas H-). Tanggal yang ditutup admin (kuota 0) berstatus "penuh".
     *
     * @return array<string, array{kuota: int, terpakai: int, sisa: int, status: string}>
     */
    public function bulan(CarbonInterface $bulan): array
    {
        $awal = $bulan->toImmutable()->startOfMonth();
        $palingAwal = $this->tanggalPalingAwal();

        $hasil = [];
        foreach ($this->rentang($awal, $awal->daysInMonth) as $hari) {
            $hasil[$hari['tanggal']->toDateString()] = [
                'kuota' => $hari['kuota'],
                'terpakai' => $hari['terpakai'],
                'sisa' => $hari['sisa'],
                'status' => $hari['tanggal'] < $palingAwal ? 'tertutup' : $hari['status'],
            ];
        }

        return $hasil;
    }

    /** Sisa kuota satu tanggal ("Y-m-d"), tidak pernah negatif. Hanya untuk dibaca (tidak mengunci). */
    public function sisaPada(string $tanggal): int
    {
        $kuota = DB::table('kuota_harian')->where('tanggal', $tanggal)->value('kuota');

        return max(0, (int) ($kuota ?? $this->kuotaBawaan()) - $this->terpakaiPada($tanggal));
    }

    /** Jumlah box terpakai di satu tanggal ("Y-m-d"). */
    public function terpakaiPada(string $tanggal): int
    {
        $awal = CarbonImmutable::parse($tanggal)->startOfDay();

        return (int) ($this->terpakaiPerTanggal($awal, $awal->addDay())[$awal->toDateString()] ?? 0);
    }

    /**
     * Jumlah box per tanggal untuk pesanan yang tidak dibatalkan, dalam rentang
     * [$awal, $akhirEksklusif). Satu kueri dengan GROUP BY.
     *
     * @return array<string, int> kunci "Y-m-d"
     */
    private function terpakaiPerTanggal(CarbonInterface $awal, CarbonInterface $akhirEksklusif): array
    {
        return DB::table('item_pesanan')
            ->join('pesanan', 'pesanan.id', '=', 'item_pesanan.pesanan_id')
            ->where('pesanan.status', '!=', StatusPesanan::Dibatalkan->value)
            ->where('pesanan.tanggal_ambil', '>=', $awal->toDateString())
            ->where('pesanan.tanggal_ambil', '<', $akhirEksklusif->toDateString())
            ->groupBy(DB::raw('DATE(pesanan.tanggal_ambil)'))
            ->selectRaw('DATE(pesanan.tanggal_ambil) as tanggal, SUM(item_pesanan.jumlah) as terpakai')
            ->pluck('terpakai', 'tanggal')
            ->map(fn ($jumlah) => (int) $jumlah)
            ->all();
    }
}
