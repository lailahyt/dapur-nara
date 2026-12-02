<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Tamu yang membuka halaman admin dialihkan ke login.
        // Admin yang sudah masuk lalu membuka halaman login dialihkan ke daftar pesanan.
        $middleware->redirectTo(
            guests: fn () => route('admin.login'),
            users: fn () => route('admin.pesanan.index'),
        );
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
