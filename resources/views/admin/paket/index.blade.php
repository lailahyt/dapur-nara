@extends('layouts.admin')
@use('App\Support\Katering')

@section('judul', 'Paket')
@section('judul_halaman', 'Paket')

@section('konten')
    <div class="admin-toolbar">
        <p>Paket yang aktif tampil di beranda dan di form pesanan.</p>
        <a class="btn-pil" href="{{ route('admin.paket.create') }}">Tambah Paket</a>
    </div>

    @if ($daftarPaket->isEmpty())
        <div class="kartu-garis keadaan-kosong">
            @include('admin.partials.ikon', ['nama' => 'paket', 'ukuran' => 40])
            <h2>Belum ada paket</h2>
            <p>Tambahkan paket pertama agar pelanggan bisa memesan.</p>
            <a class="btn-pil" href="{{ route('admin.paket.create') }}">Tambah Paket</a>
        </div>
    @else
        {{-- Tabel dibungkus agar bisa digeser ke samping di HP (halaman tidak ikut melebar) --}}
        <div class="tabel-bungkus" role="region" aria-label="Daftar paket" tabindex="0">
            <table class="tabel">
                <caption class="visually-hidden">Daftar paket, urut sesuai urutan tampil</caption>
                <thead>
                    <tr>
                        <th scope="col">Foto</th>
                        <th scope="col">Paket</th>
                        <th scope="col">Harga</th>
                        <th scope="col">Urutan</th>
                        <th scope="col">Status</th>
                        <th scope="col">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($daftarPaket as $item)
                        <tr>
                            <td>
                                @if ($item->fotoUrl())
                                    {{-- alt kosong: nama paket sudah tertulis di kolom sebelahnya --}}
                                    <img class="tabel-foto" src="{{ $item->fotoUrl() }}" alt="" width="56" height="56"
                                        loading="lazy">
                                @else
                                    <span class="tabel-foto tabel-foto-kosong">Tanpa foto</span>
                                @endif
                            </td>
                            <td>
                                <strong>{{ $item->nama }}</strong>
                                <span class="tabel-kecil">{{ $item->kode }}</span>
                            </td>
                            <td class="tabel-angka">{{ Katering::rupiah($item->harga) }}</td>
                            <td class="tabel-angka">{{ $item->urutan }}</td>
                            <td>
                                {{-- Status selalu berupa teks, bukan hanya warna --}}
                                <span class="badge-status badge-{{ $item->aktif ? 'sukses' : 'netral' }}">
                                    {{ $item->aktif ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            <td>
                                <div class="tabel-aksi">
                                    <a class="btn-sekunder btn-kecil" href="{{ route('admin.paket.edit', $item) }}"
                                        aria-label="Ubah {{ $item->nama }}">Ubah</a>
                                    <form method="POST" action="{{ route('admin.paket.aktif', $item) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="btn-sekunder btn-kecil"
                                            aria-label="{{ $item->aktif ? 'Nonaktifkan' : 'Aktifkan' }} {{ $item->nama }}">
                                            {{ $item->aktif ? 'Nonaktifkan' : 'Aktifkan' }}
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
@endsection
