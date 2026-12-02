<?php

namespace App\Support;

/**
 * Pintu tunggal untuk membaca aturan pesanan (kuota, minimal box, DP, dan lainnya).
 *
 * Dipakai begini:
 *
 *     Pengaturan::get('dp_persen');        // 50
 *     Pengaturan::get('jam');              // ['08.00', '09.00', ...]
 *
 * Di Tahap 2 nilainya dibaca dari config/katering.php, bagian `pesanan`.
 * Di Tahap 3 isi method ini diganti agar membaca dari database, tanpa
 * mengubah kode yang memakainya.
 */
class Pengaturan
{
    /** Ambil satu aturan berdasarkan kuncinya. $default dipakai kalau kunci tidak ada. */
    public static function get(string $kunci, mixed $default = null): mixed
    {
        return config('katering.pesanan.' . $kunci, $default);
    }
}
