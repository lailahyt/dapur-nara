<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->aturPembatas();
    }

    /**
     * Pembatas percobaan per menit. Dipasang di rute lewat middleware "throttle:nama".
     *
     *  - login      : dipakai di langkah 4 (POST /admin/login)
     *  - pesan      : dipakai di langkah 8 (POST /pesan)
     *  - cek-status : dipakai di langkah 10 (POST /cek-status dan /cek-status/bukti)
     */
    private function aturPembatas(): void
    {
        // Login admin: 5 percobaan per menit untuk pasangan email + alamat IP.
        // Pesan gagal ditampilkan di form login, bukan halaman error 429.
        RateLimiter::for('login', function (Request $request) {
            $kunci = mb_strtolower((string) $request->input('email')) . '|' . $request->ip();

            return Limit::perMinute(5)->by($kunci)->response(function (Request $request, array $headers) {
                return back()
                    ->withInput($request->only('email'))
                    ->withErrors(['email' => trans('auth.throttle', ['seconds' => $headers['Retry-After'] ?? 60])]);
            });
        });

        // Kirim pesanan: 10 percobaan per menit per alamat IP.
        // Kalau terlalu sering, pelanggan kembali ke form (isian tetap terisi) dengan pesan jelas,
        // bukan halaman error 429.
        RateLimiter::for('pesan', function (Request $request) {
            return Limit::perMinute(10)->by($request->ip())->response(function (Request $request, array $headers) {
                $detik = (int) ($headers['Retry-After'] ?? 60);

                return back()
                    ->withInput()
                    ->withErrors(['umum' => "Terlalu banyak percobaan. Tunggu {$detik} detik lalu kirim lagi."]);
            });
        });

        // Cek status dan unggah bukti: 10 percobaan per menit per alamat IP (DESIGN 3.9).
        // Kalau terlalu sering, kembali ke halaman sebelumnya dengan pesan jelas, bukan halaman error 429.
        RateLimiter::for('cek-status', function (Request $request) {
            return Limit::perMinute(10)->by($request->ip())->response(function (Request $request, array $headers) {
                $detik = (int) ($headers['Retry-After'] ?? 60);

                return back()
                    ->withInput($request->only('kode', 'no_wa'))
                    ->withErrors(['umum' => "Terlalu banyak percobaan. Tunggu {$detik} detik lalu coba lagi."]);
            });
        });
    }
}
