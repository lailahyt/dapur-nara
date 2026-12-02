<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;

/**
 * Pesanan di admin. Langkah 4 baru berupa kerangka halaman.
 * Daftar, saringan, detail, dan aksi status dibuat di langkah 11.
 */
class PesananController extends Controller
{
    public function index(): View
    {
        return view('admin.pesanan.index');
    }
}
