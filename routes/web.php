<?php

use App\Http\Controllers\Admin\KuotaController;
use App\Http\Controllers\Admin\LoginController;
use App\Http\Controllers\Admin\PaketController;
use App\Http\Controllers\Admin\PesananController;
use App\Http\Controllers\BerandaController;
use App\Http\Controllers\CekStatusController;
use App\Http\Controllers\KuotaBulanController;
use App\Http\Controllers\PemesananController;
use Illuminate\Support\Facades\Route;

// Beranda dibaca dari database. Nama rute dipakai tautan menu: route('beranda').
Route::get('/', BerandaController::class)->name('beranda');

// Form pre-order. POST dibatasi lewat pembatas "pesan" (AppServiceProvider).
Route::get('/pesan', [PemesananController::class, 'create'])->name('pesan');
Route::post('/pesan', [PemesananController::class, 'store'])->middleware('throttle:pesan')->name('pesan.simpan');

// Halaman berhasil: hanya lewat tautan bertanda tangan (berlaku 1 jam) dari redirect setelah memesan.
Route::get('/pesanan/{kode}/berhasil', [PemesananController::class, 'berhasil'])
    ->middleware('signed')->name('pesanan.berhasil');

// Cek status pesanan dan upload bukti DP (DESIGN 2.5 dan 3.9).
// Pemilik pesanan dibuktikan dengan kode DAN nomor WhatsApp yang cocok. Setelah cocok, id pesanan
// disimpan di session (30 menit), jadi halaman hasil dan upload tidak menerima id dari browser.
Route::get('/cek-status', [CekStatusController::class, 'form'])->name('cek-status');
Route::post('/cek-status', [CekStatusController::class, 'periksa'])->middleware('throttle:cek-status')->name('cek-status.periksa');
Route::get('/cek-status/hasil', [CekStatusController::class, 'hasil'])->name('cek-status.hasil');
Route::post('/cek-status/bukti', [CekStatusController::class, 'unggahBukti'])->middleware('throttle:cek-status')->name('cek-status.bukti');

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

        // Pesanan: daftar, detail, aksi status, dan bukti DP (disimpan di disk privat, hanya dibuka lewat rute ini).
        Route::get('pesanan', [PesananController::class, 'index'])->name('pesanan.index');
        Route::prefix('pesanan/{pesanan}')->where(['pesanan' => '[0-9]+'])->name('pesanan.')->group(function () {
            Route::get('/', [PesananController::class, 'show'])->name('show');
            Route::patch('status-bayar', [PesananController::class, 'statusBayar'])->name('status-bayar');
            Route::patch('selesai', [PesananController::class, 'selesai'])->name('selesai');
            Route::patch('batalkan', [PesananController::class, 'batalkan'])->name('batalkan');
            Route::get('bukti', [PesananController::class, 'bukti'])->name('bukti');
        });

        // Kelola paket: daftar, tambah, ubah. Paket tidak dihapus, hanya dinonaktifkan
        // (item pesanan lama tetap menunjuk ke paketnya).
        Route::resource('paket', PaketController::class)->except(['show', 'destroy']);
        Route::patch('paket/{paket}/aktif', [PaketController::class, 'aktif'])->name('paket.aktif');

        // Kuota harian: lihat per minggu (?mulai=YYYY-MM-DD) dan ubah kuota satu tanggal.
        Route::get('kuota', [KuotaController::class, 'index'])->name('kuota.index');
        Route::put('kuota', [KuotaController::class, 'update'])->name('kuota.update');
    });
});
