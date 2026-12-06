<?php

use App\Http\Controllers\Admin\KuotaController;
use App\Http\Controllers\Admin\LoginController;
use App\Http\Controllers\Admin\PaketController;
use App\Http\Controllers\Admin\PesananController;
use App\Http\Controllers\BerandaController;
use App\Http\Controllers\KuotaBulanController;
use App\Http\Controllers\PemesananController;
use Illuminate\Support\Facades\Route;

// Beranda dibaca dari database. Nama rute dipakai tautan menu: route('beranda').
Route::get('/', BerandaController::class)->name('beranda');

// Form pre-order. POST dibatasi lewat pembatas "pesan" (AppServiceProvider).
Route::get('/pesan', [PemesananController::class, 'create'])->name('pesan');
Route::post('/pesan', [PemesananController::class, 'store'])->middleware('throttle:pesan')->name('pesan.simpan');

// SEMENTARA: halaman berhasil lengkap (kode, rekening, tombol WhatsApp) dibuat di langkah 9.
// Rute ini sudah memakai tautan bertanda tangan seperti rencana akhirnya.
Route::get('/pesanan/{kode}/berhasil', fn (string $kode) => response("Pesanan {$kode} tersimpan. Halaman lengkapnya dibuat di langkah 9."))
    ->middleware('signed')->name('pesanan.berhasil');

// SEMENTARA: halaman cek status dibuat di langkah 10.
Route::get('/cek-status', fn() => response('Cek status pesanan dibuat di langkah 10.'))->name('cek-status');

// Data kuota untuk kalender di form pesan (JSON). Hanya data tampilan, server tetap memeriksa saat menyimpan.
Route::get('/kuota', KuotaBulanController::class)->middleware('throttle:60,1')->name('kuota.bulan');

/*
|--------------------------------------------------------------------------
| Admin
|--------------------------------------------------------------------------
| /admin/login hanya untuk tamu (admin yang sudah masuk dialihkan ke daftar pesanan).
| Semua rute lain di bawah /admin wajib login. Tamu dialihkan ke admin.login
| (diatur di bootstrap/app.php).
*/
Route::prefix('admin')->name('admin.')->group(function () {

    Route::middleware('guest')->group(function () {
        Route::get('login', [LoginController::class, 'create'])->name('login');
        Route::post('login', [LoginController::class, 'store'])->middleware('throttle:login');
    });

    Route::middleware('auth')->group(function () {
        Route::get('/', fn() => redirect()->route('admin.pesanan.index'))->name('beranda');
        Route::post('logout', [LoginController::class, 'destroy'])->name('logout');

        Route::get('pesanan', [PesananController::class, 'index'])->name('pesanan.index');

        // Kelola paket: daftar, tambah, ubah. Paket tidak dihapus, hanya dinonaktifkan
        // (item pesanan lama tetap menunjuk ke paketnya).
        Route::resource('paket', PaketController::class)->except(['show', 'destroy']);
        Route::patch('paket/{paket}/aktif', [PaketController::class, 'aktif'])->name('paket.aktif');

        // Kuota harian: lihat per minggu (?mulai=YYYY-MM-DD) dan ubah kuota satu tanggal.
        Route::get('kuota', [KuotaController::class, 'index'])->name('kuota.index');
        Route::put('kuota', [KuotaController::class, 'update'])->name('kuota.update');
    });
});
