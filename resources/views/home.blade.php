@extends('layouts.app')

{{-- Judul dan deskripsi memakai nilai bawaan dari config/katering.php --}}

@section('konten')
    {{--
        SEMENTARA (Langkah 3): blok contoh untuk mengecek warna, font, dan tombol.
        Dihapus dan diganti @include bagian-bagian halaman di Langkah 4 dan 5.
    --}}
    <section class="bagian" id="beranda">
        <div class="container">
            <h1>{{ config('katering.hero.judul') }}</h1>
            <p class="lead">{{ config('katering.hero.kalimat') }}</p>
            <a href="#paket" class="btn-pil">Tombol contoh</a>

            <div class="kartu mt-4">
                <h2 class="h5">Contoh kartu</h2>
                <p class="harga">Rp25.000</p>
                <p class="mb-0">Teks isi memakai Poppins, judul memakai Lora.</p>
            </div>
        </div>
    </section>
@endsection
