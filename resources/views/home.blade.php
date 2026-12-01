@extends('layouts.app')

{{-- Judul dan deskripsi memakai nilai bawaan dari config/katering.php --}}

@section('konten')

    {{-- Urutan sesuai PRD bagian 7. Bagian lain ditambahkan di Langkah 5. --}}
    @include('partials.hero')
    @include('partials.keunggulan')
    @include('partials.paket')

    {{-- Langkah 5: cara-pesan, syarat, galeri, testimoni, faq, kontak --}}

@endsection
