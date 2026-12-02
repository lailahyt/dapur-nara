<?php

use App\Http\Controllers\BerandaController;
use Illuminate\Support\Facades\Route;

// Beranda dibaca dari database. Nama rute dipakai tautan menu: route('beranda').
Route::get('/', BerandaController::class)->name('beranda');

// SEMENTARA: nama rute disiapkan agar tombol di beranda dan menu bisa memakai route().
// Isinya diganti controller sungguhan di langkah 8 (/pesan) dan langkah 10 (/cek-status).
Route::get('/pesan', fn() => response('Form pemesanan dibuat di langkah 8.'))->name('pesan');
Route::get('/cek-status', fn() => response('Cek status pesanan dibuat di langkah 10.'))->name('cek-status');
