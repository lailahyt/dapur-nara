<?php

namespace App\Support;

/**
 * Daftar menu admin. Didefinisikan SATU kali di sini, lalu dipakai oleh menu samping
 * (laptop) maupun navigasi bawah (HP dan tablet tegak), jadi isi keduanya tidak
 * pernah berbeda.
 *
 * Tiap menu punya:
 *  - nama : teks menu
 *  - rute : nama rute tujuan
 *  - ikon : nama ikon di resources/views/admin/partials/ikon.blade.php
 *  - pola : pola nama rute yang membuat menu ini dianggap aktif
 *           (halaman detail dan ubah ikut menyalakan menu induknya)
 *
 * Tahap 3 tinggal menambah item di sini (lengkap dengan aturan peran dan slot "Lainnya").
 */
class AdminMenu
{
    /** @return list<array{nama: string, rute: string, ikon: string, pola: list<string>}> */
    private static function definisi(): array
    {
        return [
            ['nama' => 'Pesanan', 'rute' => 'admin.pesanan.index', 'ikon' => 'pesanan', 'pola' => ['admin.pesanan.*']],
            ['nama' => 'Paket',   'rute' => 'admin.paket.index',   'ikon' => 'paket',   'pola' => ['admin.paket.*']],
            ['nama' => 'Kuota',   'rute' => 'admin.kuota.index',   'ikon' => 'kuota',   'pola' => ['admin.kuota.*']],
        ];
    }

    /**
     * Semua menu lengkap dengan alamat dan penanda aktif.
     *
     * @return list<array{nama: string, url: string, ikon: string, aktif: bool}>
     */
    public static function daftar(): array
    {
        return array_map(fn (array $menu) => [
            'nama' => $menu['nama'],
            'url' => route($menu['rute']),
            'ikon' => $menu['ikon'],
            'aktif' => request()->routeIs(...$menu['pola']),
        ], self::definisi());
    }
}
