@extends('layouts.admin')

@section('judul', $judul)
@section('judul_halaman', $judul)

@section('konten')
    {{-- KERANGKA SEMENTARA agar menu admin tidak mengarah ke halaman yang tidak ada.
         Diganti halaman sungguhan di langkah {{ $langkah }}. --}}
    <div class="kartu-garis keadaan-kosong">
        @include('admin.partials.ikon', ['nama' => strtolower($judul), 'ukuran' => 40])
        <h2>Halaman {{ $judul }} belum tersedia</h2>
        <p>Halaman ini dibuat pada langkah {{ $langkah }}.</p>
    </div>
@endsection
