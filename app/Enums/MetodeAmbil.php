<?php

namespace App\Enums;

/** Cara pesanan sampai ke pelanggan. */
enum MetodeAmbil: string
{
    case Ambil = 'ambil';
    case Antar = 'antar';

    /** Teks yang tampil di tabel dan ringkasan. */
    public function label(): string
    {
        return match ($this) {
            self::Ambil => 'Ambil sendiri',
            self::Antar => 'Diantar',
        };
    }

    /** Jenis warna badge (lihat DESIGN 1.2). */
    public function warna(): string
    {
        return match ($this) {
            self::Ambil => 'netral',
            self::Antar => 'jalan',
        };
    }
}
