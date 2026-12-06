<?php

namespace App\Exceptions;

use DomainException;

/**
 * Pesanan atau perubahan pesanan ditolak karena melanggar aturan usaha
 * (di bawah minimal, kuota tidak cukup, status tidak boleh diubah, dan sebagainya).
 *
 * Pesannya sudah berupa kalimat Indonesia yang aman ditampilkan ke pengguna.
 * `kolom` menunjuk ke isian form yang bermasalah (misalnya "items" atau "tanggal_ambil"),
 * jadi controller bisa menaruh pesannya di dekat isian itu.
 */
class AturanPesananException extends DomainException
{
    public function __construct(string $pesan, public readonly ?string $kolom = null)
    {
        parent::__construct($pesan);
    }
}
