<?php

use Illuminate\Support\Facades\Route;

// Tahap 1: satu halaman saja. Diberi nama agar tautan menu bisa memakai route('beranda').
Route::view('/', 'home')->name('beranda');
