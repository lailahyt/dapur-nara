@extends('layouts.admin')

@section('judul', 'Pesanan')
@section('judul_halaman', 'Pesanan')

@section('konten')
    {{-- Tiga kartu ringkasan. Tidak ikut saringan, dan masing-masing menuju daftar yang bersangkutan. --}}
    <section class="ringkas-daftar" aria-label="Ringkasan">
        <a class="ringkas-kartu" href="{{ route('admin.pesanan.index', ['tanggal' => $hariIni]) }}">
            <span class="ringkas-label">Pesanan hari ini</span>
            <strong class="ringkas-angka">{{ $ringkasan['pesananHariIni'] }}</strong>
            <span class="ringkas-ket">Diambil atau diantar hari ini</span>
        </a>
        <a class="ringkas-kartu" href="{{ route('admin.pesanan.index', ['tanggal' => $hariIni]) }}">
            <span class="ringkas-label">Total box hari ini</span>
            <strong class="ringkas-angka">{{ $ringkasan['boxHariIni'] }}</strong>
            <span class="ringkas-ket">Tidak termasuk yang dibatalkan</span>
        </a>
        <a class="ringkas-kartu" href="{{ route('admin.pesanan.index', ['status' => 'dikonfirmasi', 'bayar' => 'belum_dp']) }}">
            <span class="ringkas-label">Belum DP</span>
            <strong class="ringkas-angka">{{ $ringkasan['belumDp'] }}</strong>
            <span class="ringkas-ket">Menunggu pembayaran DP</span>
        </a>
    </section>

    {{-- Saringan: tanggal ambil, status pesanan, status bayar, dan pencarian --}}
    <form class="saringan kartu-garis" method="GET" action="{{ route('admin.pesanan.index') }}" role="search"
        aria-label="Saring pesanan">
        <div class="saringan-grid">
            <div class="kolom">
                <label for="saring-tanggal">Tanggal ambil</label>
                <input type="date" id="saring-tanggal" name="tanggal" value="{{ $saringan['tanggal'] }}">
            </div>
            <div class="kolom">
                <label for="saring-status">Status pesanan</label>
                <select id="saring-status" name="status">
                    <option value="">Semua</option>
                    @foreach ($daftarStatus as $status)
                        <option value="{{ $status->value }}" @selected($saringan['status'] === $status)>{{ $status->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="kolom">
                <label for="saring-bayar">Status bayar</label>
                <select id="saring-bayar" name="bayar">
                    <option value="">Semua</option>
                    @foreach ($daftarBayar as $bayar)
                        <option value="{{ $bayar->value }}" @selected($saringan['bayar'] === $bayar)>{{ $bayar->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="kolom">
                <label for="saring-cari">Cari</label>
                <input type="search" id="saring-cari" name="cari" value="{{ $saringan['cari'] }}" maxlength="100"
                    placeholder="Kode, nama, atau nomor WA">
            </div>
        </div>
        <div class="saringan-aksi">
            <button type="submit" class="btn-pil btn-kecil">Terapkan</button>
            @if ($adaSaringan)
                <a class="btn-sekunder btn-kecil" href="{{ route('admin.pesanan.index') }}">Hapus saringan</a>
            @endif
        </div>
    </form>

    @if ($daftar->isEmpty())
        <div class="kartu-garis keadaan-kosong">
            @include('admin.partials.ikon', ['nama' => 'pesanan', 'ukuran' => 40])
            @if ($adaSaringan)
                <h2>Tidak ada pesanan yang cocok</h2>
                <p>Coba ubah atau hapus saringannya.</p>
                <a class="btn-sekunder" href="{{ route('admin.pesanan.index') }}">Hapus saringan</a>
            @else
                <h2>Belum ada pesanan</h2>
                <p>Pesanan yang dikirim pelanggan dari halaman Pesan akan muncul di sini.</p>
            @endif
        </div>
    @else
        <p class="daftar-info" role="status">
            Menampilkan {{ $daftar->firstItem() }} sampai {{ $daftar->lastItem() }} dari {{ $daftar->total() }} pesanan.
        </p>

        {{-- Tabel dibungkus agar bisa digeser ke samping di HP (halaman tidak ikut melebar) --}}
        <div class="tabel-bungkus" role="region" aria-label="Daftar pesanan" tabindex="0">
            <table class="tabel tabel-pesanan">
                <caption class="visually-hidden">Daftar pesanan, yang terbaru di atas</caption>
                <thead>
                    <tr>
                        <th scope="col">Kode</th>
                        <th scope="col">Pemesan</th>
                        <th scope="col">Tanggal dan jam</th>
                        <th scope="col">Box</th>
                        <th scope="col">Cara</th>
                        <th scope="col">Status</th>
                        <th scope="col">Bayar</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($daftar as $pesanan)
                        <tr>
                            <th scope="row" class="kode-sel">
                                <a href="{{ route('admin.pesanan.show', $pesanan) }}">{{ $pesanan->kode }}</a>
                            </th>
                            <td>
                                {{ $pesanan->nama_pemesan }}
                                <span class="tabel-kecil">{{ $pesanan->no_wa }}</span>
                            </td>
                            <td class="tabel-angka">
                                {{ $pesanan->tanggal_ambil->locale('id')->translatedFormat('D, j M Y') }}
                                <span class="tabel-kecil">pukul {{ $pesanan->jam }}</span>
                            </td>
                            <td class="tabel-angka">{{ $pesanan->total_box }}</td>
                            <td>{{ $pesanan->metode->label() }}</td>
                            <td>
                                <span class="badge-status badge-{{ $pesanan->status->warna() }}">{{ $pesanan->status->label() }}</span>
                            </td>
                            <td>
                                <span class="badge-status badge-{{ $pesanan->status_bayar->warna() }}">{{ $pesanan->status_bayar->label() }}</span>
                                @if ($pesanan->lewatBatasDp())
                                    {{-- Teks, bukan hanya warna --}}
                                    <span class="tabel-kecil teks-bahaya">Lewat batas DP</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        @if ($daftar->hasPages())
            <div class="daftar-halaman">
                {{ $daftar->links('pagination::bootstrap-5') }}
            </div>
        @endif
    @endif
@endsection
