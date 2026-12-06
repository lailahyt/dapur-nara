<?php

namespace App\Support;

use App\Enums\MetodeAmbil;
use App\Models\Pesanan;
use Carbon\CarbonInterface;

/**
 * Fungsi pembantu (helper) untuk halaman Dapur Nara.
 *
 * Dibuat sebagai class dengan method static supaya langsung dikenali Laravel
 * (autoload PSR-4), tanpa mengubah composer.json. Di Blade dipakai begini:
 *
 *     @use('App\Support\Katering')
 *     {{ Katering::rupiah(25000) }}                       -> Rp25.000
 *     {{ Katering::linkWaPaket($paket) }}                 -> https://wa.me/...?text=...
 *
 * Semua teks dan nomor diambil dari config/katering.php.
 */
class Katering
{
    /** 25000 -> "Rp25.000". Harga disimpan sebagai angka, format dibuat di sini. */
    public static function rupiah(int|float $angka): string
    {
        return 'Rp' . number_format($angka, 0, ',', '.');
    }

    /**
     * Link WhatsApp: https://wa.me/<nomor>?text=<teks yang sudah di-encode>
     * Tanpa $pesan, dipakai pesan umum dari config.
     */
    public static function linkWa(?string $pesan = null): string
    {
        $pesan ??= self::pesanUmum();

        return 'https://wa.me/' . self::nomorWa() . '?text=' . rawurlencode($pesan);
    }

    /** Link WhatsApp dengan pesan umum (tombol hero, footer, tombol melayang). */
    public static function linkWaUmum(): string
    {
        return self::linkWa(self::pesanUmum());
    }

    /** Link WhatsApp dengan pesan yang menyebut nama paket. Menerima array atau model Paket. */
    public static function linkWaPaket(array|\ArrayAccess $paket): string
    {
        return self::linkWa(self::pesanPaket($paket));
    }

    /** Contoh hasil: "Halo Dapur Nara, saya mau pesan Paket Hemat" */
    public static function pesanPaket(array|\ArrayAccess $paket): string
    {
        return strtr(config('katering.wa_pesan_paket'), [
            ':usaha' => config('katering.nama'),
            ':paket' => $paket['nama'],
        ]);
    }

    public static function pesanUmum(): string
    {
        return strtr(config('katering.wa_pesan_umum'), [
            ':usaha' => config('katering.nama'),
        ]);
    }

    /**
     * Nomor WhatsApp dalam format internasional tanpa tanda apa pun (6281234567890).
     * Tanda +, spasi, dan tanda hubung dibuang. Awalan 0 diganti 62 (Indonesia).
     */
    public static function nomorWa(): string
    {
        $nomor = preg_replace('/\D+/', '', (string) config('katering.whatsapp'));

        if (str_starts_with($nomor, '0')) {
            $nomor = '62' . substr($nomor, 1);
        }

        return $nomor;
    }

    /**
     * Nomor WhatsApp untuk ditampilkan di halaman: "+62 812-3456-7890".
     * Hanya untuk tampilan. Tautan tetap memakai nomorWa().
     */
    public static function nomorWaTampil(): string
    {
        $lokal = substr(self::nomorWa(), 2); // buang awalan 62

        return '+62 ' . substr($lokal, 0, 3) . '-' . substr($lokal, 3, 4) . '-' . substr($lokal, 7);
    }

    /**
     * Ubah nomor WhatsApp yang diketik pelanggan menjadi bentuk baku "628...".
     * Menerima 0812-3456-7890, 62 812 3456 7890, atau +62 812 3456 7890.
     * Mengembalikan null kalau bukan nomor seluler Indonesia yang masuk akal
     * (ada huruf, bukan awalan 08 atau 628, atau terlalu pendek atau panjang).
     */
    public static function normalisasiWa(string $nomor): ?string
    {
        $nomor = trim($nomor);

        // Hanya angka dan tanda pemisah yang lazim. "+" hanya boleh di depan.
        if (! preg_match('/^\+?[\d\s\-().]+$/', $nomor)) {
            return null;
        }

        $angka = preg_replace('/\D+/', '', $nomor);

        if (str_starts_with($angka, '0')) {
            $angka = '62' . substr($angka, 1);
        }

        // 628 + 8 sampai 11 angka (total 11 sampai 14 angka)
        return preg_match('/^628\d{8,11}$/', $angka) ? $angka : null;
    }

    /** Tanggal dalam bahasa Indonesia: "Sabtu, 12 Desember 2026". */
    public static function tanggalIndonesia(CarbonInterface $tanggal): string
    {
        return $tanggal->copy()->locale('id')->translatedFormat('l, j F Y');
    }

    /** Tanggal dan jam dengan zona waktu: "Minggu, 6 Desember 2026, pukul 14.30 WITA". */
    public static function waktuIndonesia(CarbonInterface $waktu): string
    {
        return self::tanggalIndonesia($waktu) . ', pukul ' . $waktu->format('H.i T');
    }

    /**
     * Teks ringkasan pesanan untuk dikirim pelanggan ke WhatsApp admin:
     * kode, rincian paket, tanggal dan jam, cara pengambilan, total, dan DP.
     * Memakai data yang sudah tersimpan di database, bukan isian form.
     */
    public static function ringkasanPesanan(Pesanan $pesanan): string
    {
        $pesanan->loadMissing('items');

        $baris = [
            'Halo ' . config('katering.nama') . ', saya sudah memesan lewat website.',
            '',
            'Kode pesanan: ' . $pesanan->kode,
            'Nama: ' . $pesanan->nama_pemesan,
            '',
            'Pesanan:',
        ];

        foreach ($pesanan->items as $item) {
            $baris[] = '- ' . $item->nama_paket . ' x ' . $item->jumlah . ' = ' . self::rupiah($item->subtotal);
        }

        $baris[] = '';
        $baris[] = 'Tanggal: ' . self::tanggalIndonesia($pesanan->tanggal_ambil) . ', pukul ' . $pesanan->jam;

        if ($pesanan->metode === MetodeAmbil::Antar) {
            $baris[] = 'Pengambilan: Diantar ke ' . $pesanan->area;
            $baris[] = 'Alamat: ' . $pesanan->alamat;
        } else {
            $baris[] = 'Pengambilan: ' . $pesanan->metode->label();
        }

        if (filled($pesanan->catatan)) {
            $baris[] = 'Catatan: ' . $pesanan->catatan;
        }

        $baris[] = '';
        $baris[] = 'Total: ' . self::rupiah($pesanan->total);
        $baris[] = 'DP ' . (int) Pengaturan::get('dp_persen', 50) . '%: ' . self::rupiah($pesanan->dp);

        return implode("\n", $baris);
    }

    /**
     * Link wa.me ke WhatsApp admin dengan ringkasan pesanan sudah terisi.
     * Teks di-encode dengan rawurlencode, jadi baris baru, &, #, dan + aman.
     */
    public static function linkWaPesanan(Pesanan $pesanan): string
    {
        return self::linkWa(self::ringkasanPesanan($pesanan));
    }
}
