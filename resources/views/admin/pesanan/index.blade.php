@extends('layouts.admin')

@section('judul', 'Pesanan')
@section('judul_halaman', 'Pesanan')

@section('konten')
    {{-- KERANGKA. Tiga kartu ringkasan, saringan, dan tabel pesanan dibuat di langkah 11. --}}
    <div class="kartu-garis keadaan-kosong">
        @include('admin.partials.ikon', ['nama' => 'pesanan', 'ukuran' => 40])
        <h2>Daftar pesanan belum tersedia</h2>
        <p>Halaman ini akan memuat semua pesanan masuk, lengkap dengan saringan dan detail.</p>
    </div>
@endsection
