<?php

namespace App\Enums;

/**
 * Status pesanan (terpisah dari status pembayaran).
 * Tahap 3 akan menambah "diproduksi", "siap_diambil", dan "diantar".
 */
enum StatusPesanan: string
{
    case Dikonfirmasi = 'dikonfirmasi';
    case Selesai = 'selesai';
    case Dibatalkan = 'dibatalkan';

    /** Teks yang tampil di badge dan tabel. */
    public function label(): string
    {
        return match ($this) {
            self::Dikonfirmasi => 'Dikonfirmasi',
            self::Selesai => 'Selesai',
            self::Dibatalkan => 'Dibatalkan',
        };
    }

    /** Jenis warna badge (lihat DESIGN 1.2): netral, proses, jalan, sukses, peringatan, bahaya. */
    public function warna(): string
    {
        return match ($this) {
            self::Dikonfirmasi => 'proses',
            self::Selesai => 'sukses',
            self::Dibatalkan => 'bahaya',
        };
    }
}
