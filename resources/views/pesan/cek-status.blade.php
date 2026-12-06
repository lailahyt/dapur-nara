@extends('layouts.app')

@section('judul', 'Cek Status Pesanan | ' . config('katering.nama'))
@section('deskripsi', 'Masukkan kode pesanan dan nomor WhatsApp untuk melihat status pesanan dan pembayaran DP.')
@section('kelas_body', 'halaman-status')

{{-- Halaman cek pesanan tidak perlu masuk Google --}}
@push('kepala')
    <meta name="robots" content="noindex, nofollow">
    <link href="{{ asset('css/pesanan.css') }}" rel="stylesheet">
@endpush

@use('App\Support\Katering')

@section('konten')
    <section class="bagian-hasil">
        <div class="container">

            <header class="status-judul reveal">
                <h1>Cek Status Pesanan</h1>
                <p>Masukkan kode pesanan dan nomor WhatsApp yang kamu pakai saat memesan.</p>
            </header>

            <div class="kartu-garis status-form-kartu reveal">

                @if ($errors->has('umum'))
                    <div class="notif notif-bahaya" role="alert" id="err-umum">
                        @include('admin.partials.ikon', ['nama' => 'bahaya', 'ukuran' => 20])
                        <p>{{ $errors->first('umum') }}</p>
                    </div>
                @endif

                <form method="POST" action="{{ route('cek-status.periksa') }}" novalidate>
                    @csrf

                    <div class="kolom">
                        <label for="kode">Kode pesanan</label>
                        <input type="text" id="kode" name="kode" value="{{ old('kode') }}" maxlength="30"
                            autocomplete="off" autocapitalize="characters" spellcheck="false" placeholder="DN-261202-K7P2"
                            aria-describedby="bantuan-kode @if ($errors->has('kode')) err-kode @endif"
                            @if ($errors->has('kode')) class="kolom-salah" aria-invalid="true" @endif>
                        <p class="kolom-bantuan" id="bantuan-kode">Kode ada di halaman setelah kamu memesan. Huruf besar atau kecil sama saja.</p>
                        @if ($errors->has('kode'))
                            <p class="kolom-error" id="err-kode">
                                @include('admin.partials.ikon', ['nama' => 'bahaya', 'ukuran' => 16])
                                <span>{{ $errors->first('kode') }}</span>
                            </p>
                        @endif
                    </div>

                    <div class="kolom">
                        <label for="no_wa">Nomor WhatsApp</label>
                        <input type="tel" id="no_wa" name="no_wa" value="{{ old('no_wa') }}" maxlength="30"
                            inputmode="tel" autocomplete="tel" placeholder="0812 3456 7890"
                            aria-describedby="bantuan-no_wa @if ($errors->has('no_wa')) err-no_wa @endif"
                            @if ($errors->has('no_wa')) class="kolom-salah" aria-invalid="true" @endif>
                        <p class="kolom-bantuan" id="bantuan-no_wa">Nomor yang sama dengan saat memesan.</p>
                        @if ($errors->has('no_wa'))
                            <p class="kolom-error" id="err-no_wa">
                                @include('admin.partials.ikon', ['nama' => 'bahaya', 'ukuran' => 16])
                                <span>{{ $errors->first('no_wa') }}</span>
                            </p>
                        @endif
                    </div>

                    <button type="submit" class="btn-pil status-tombol">Cek Status</button>
                </form>
            </div>

            <p class="status-bantuan reveal">
                Belum punya pesanan?
                <a class="tautan-kecil" href="{{ route('pesan') }}">Pesan sekarang</a>
                atau
                <a class="tautan-kecil" href="{{ Katering::linkWaUmum() }}" target="_blank" rel="noopener">tanya lewat WhatsApp</a>.
            </p>
        </div>
    </section>
@endsection
