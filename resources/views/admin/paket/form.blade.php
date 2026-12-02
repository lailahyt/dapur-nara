@extends('layouts.admin')

@php
    $ubah = $paket->exists;
    $judulForm = $ubah ? 'Ubah Paket' : 'Tambah Paket';

    // Atribut aksesibilitas per kolom: aria-describedby menunjuk ke teks bantuan dan/atau pesan error,
    // aria-invalid hanya muncul kalau kolom bermasalah.
    $attr = function (string $nama, bool $adaBantuan = false) use ($errors): string {
        $id = trim(($adaBantuan ? "{$nama}-bantuan " : '') . ($errors->has($nama) ? "{$nama}-error" : ''));
        $hasil = $id !== '' ? ' aria-describedby="' . $id . '"' : '';

        return $hasil . ($errors->has($nama) ? ' aria-invalid="true"' : '');
    };
@endphp

@section('judul', $judulForm)
@section('judul_halaman', $judulForm)

@section('konten')
    <form class="form-admin" method="POST" enctype="multipart/form-data" novalidate
        action="{{ $ubah ? route('admin.paket.update', $paket) : route('admin.paket.store') }}">
        @csrf
        @if ($ubah)
            @method('PUT')
        @endif

        {{-- Ringkasan error di atas form. Fokus pindah ke sini, tiap pesan menaut ke kolomnya (lihat admin.js) --}}
        @if ($errors->any())
            <div class="notif notif-bahaya" role="alert" tabindex="-1" data-fokus-error>
                @include('admin.partials.ikon', ['nama' => 'bahaya', 'ukuran' => 20])
                <div>
                    <p>Ada isian yang perlu diperbaiki:</p>
                    <ul class="ringkasan-error">
                        @foreach ($errors->keys() as $kolom)
                            <li><a href="#{{ $kolom }}">{{ $errors->first($kolom) }}</a></li>
                        @endforeach
                    </ul>
                </div>
            </div>
        @endif

        <div class="kartu-garis">

            <div class="kolom">
                <label for="nama">Nama paket</label>
                <input type="text" id="nama" name="nama" value="{{ old('nama', $paket->nama) }}" maxlength="100"
                    required class="@error('nama') kolom-salah @enderror" {!! $attr('nama') !!}>
                @error('nama')
                    <p class="kolom-error" id="nama-error">
                        @include('admin.partials.ikon', ['nama' => 'bahaya', 'ukuran' => 18])
                        <span>{{ $message }}</span>
                    </p>
                @enderror
            </div>

            <div class="kolom">
                <label for="harga">Harga per box (Rp)</label>
                <input type="number" id="harga" name="harga" value="{{ old('harga', $paket->harga) }}" min="1000"
                    step="1" inputmode="numeric" required class="@error('harga') kolom-salah @enderror"
                    {!! $attr('harga', true) !!}>
                <p class="kolom-bantuan" id="harga-bantuan">Tulis angka saja, tanpa titik. Contoh: 25000.</p>
                @error('harga')
                    <p class="kolom-error" id="harga-error">
                        @include('admin.partials.ikon', ['nama' => 'bahaya', 'ukuran' => 18])
                        <span>{{ $message }}</span>
                    </p>
                @enderror
            </div>

            <div class="kolom">
                <label for="isi">Isi paket</label>
                <textarea id="isi" name="isi" rows="6" required class="@error('isi') kolom-salah @enderror"
                    {!! $attr('isi', true) !!}>{{ old('isi', implode("\n", $paket->isi ?? [])) }}</textarea>
                <p class="kolom-bantuan" id="isi-bantuan">Satu bahan per baris, misalnya Nasi, lalu Ayam goreng di baris
                    berikutnya.</p>
                @error('isi')
                    <p class="kolom-error" id="isi-error">
                        @include('admin.partials.ikon', ['nama' => 'bahaya', 'ukuran' => 18])
                        <span>{{ $message }}</span>
                    </p>
                @enderror
            </div>

            <div class="kolom">
                <label for="sudah_termasuk">Sudah termasuk (opsional)</label>
                <input type="text" id="sudah_termasuk" name="sudah_termasuk" maxlength="100"
                    value="{{ old('sudah_termasuk', $paket->sudah_termasuk) }}"
                    class="@error('sudah_termasuk') kolom-salah @enderror" {!! $attr('sudah_termasuk', true) !!}>
                <p class="kolom-bantuan" id="sudah_termasuk-bantuan">Tampil di kartu paket, misalnya Es Teh.</p>
                @error('sudah_termasuk')
                    <p class="kolom-error" id="sudah_termasuk-error">
                        @include('admin.partials.ikon', ['nama' => 'bahaya', 'ukuran' => 18])
                        <span>{{ $message }}</span>
                    </p>
                @enderror
            </div>

            <div class="kolom">
                <label for="foto">Foto (opsional)</label>
                @if ($paket->fotoUrl())
                    <img class="form-foto" src="{{ $paket->fotoUrl() }}" alt="Foto paket saat ini" width="160"
                        height="120">
                @endif
                <input type="file" id="foto" name="foto" accept="image/jpeg,image/png,image/webp"
                    class="@error('foto') kolom-salah @enderror" {!! $attr('foto', true) !!}>
                <p class="kolom-bantuan" id="foto-bantuan">
                    jpg, png, atau webp, maksimal 2 MB.
                    @if ($paket->fotoUrl())
                        Kosongkan kalau tidak ingin mengganti foto.
                    @endif
                </p>
                @error('foto')
                    <p class="kolom-error" id="foto-error">
                        @include('admin.partials.ikon', ['nama' => 'bahaya', 'ukuran' => 18])
                        <span>{{ $message }}</span>
                    </p>
                @enderror
            </div>

            <div class="kolom">
                <label for="foto_alt">Deskripsi foto (opsional)</label>
                <input type="text" id="foto_alt" name="foto_alt" maxlength="200"
                    value="{{ old('foto_alt', $paket->foto_alt) }}" class="@error('foto_alt') kolom-salah @enderror"
                    {!! $attr('foto_alt', true) !!}>
                <p class="kolom-bantuan" id="foto_alt-bantuan">Dibacakan pembaca layar. Kalau kosong, dipakai nama
                    paket.</p>
                @error('foto_alt')
                    <p class="kolom-error" id="foto_alt-error">
                        @include('admin.partials.ikon', ['nama' => 'bahaya', 'ukuran' => 18])
                        <span>{{ $message }}</span>
                    </p>
                @enderror
            </div>

            <div class="kolom">
                <label for="urutan">Urutan tampil</label>
                <input type="number" id="urutan" name="urutan" min="0" step="1" inputmode="numeric"
                    value="{{ old('urutan', $urutanBaru) }}" class="@error('urutan') kolom-salah @enderror"
                    {!! $attr('urutan', true) !!}>
                <p class="kolom-bantuan" id="urutan-bantuan">Angka kecil tampil lebih dulu di beranda.</p>
                @error('urutan')
                    <p class="kolom-error" id="urutan-error">
                        @include('admin.partials.ikon', ['nama' => 'bahaya', 'ukuran' => 18])
                        <span>{{ $message }}</span>
                    </p>
                @enderror
            </div>
        </div>

        <div class="form-aksi">
            <button type="submit" class="btn-pil">Simpan</button>
            <a class="btn-sekunder" href="{{ route('admin.paket.index') }}">Batal</a>
        </div>
    </form>
@endsection
