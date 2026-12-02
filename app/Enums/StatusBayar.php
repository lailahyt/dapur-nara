<?php

namespace App\Enums;

/** Status pembayaran: DP dulu, pelunasan saat ambil atau antar. */
enum StatusBayar: string
{
    case BelumDp = 'belum_dp';
    case DpDiterima = 'dp_diterima';
    case Lunas = 'lunas';

    /** Teks yang tampil di badge dan tabel. */
    public function label(): string
    {
        return match ($this) {
            self::BelumDp => 'Belum DP',
            self::DpDiterima => 'DP diterima',
            self::Lunas => 'Lunas',
        };
    }

    /** Jenis warna badge (lihat DESIGN 1.2). */
    public function warna(): string
    {
        return match ($this) {
            self::BelumDp => 'netral',
            self::DpDiterima => 'peringatan',
            self::Lunas => 'sukses',
        };
    }
}
