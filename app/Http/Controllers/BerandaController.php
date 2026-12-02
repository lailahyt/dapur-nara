<?php

namespace App\Http\Controllers;

use App\Models\Paket;
use Illuminate\Contracts\View\View;

/**
 * Halaman beranda (landing page). Isi tampilan sama dengan Tahap 1,
 * hanya data paketnya sekarang dibaca dari tabel `paket`.
 */
class BerandaController extends Controller
{
    public function __invoke(): View
    {
        return view('home', [
            // Hanya paket aktif, urut sesuai kolom `urutan`
            'paket' => Paket::tampil()->get(),
        ]);
    }
}
