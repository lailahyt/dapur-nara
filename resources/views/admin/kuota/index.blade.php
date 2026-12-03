@extends('layouts.admin')

@section('judul', 'Kuota')
@section('judul_halaman', 'Kuota')

@php
    // Judul rentang: "1 – 7 Des 2026", "30 Nov – 6 Des 2026", atau "28 Des 2026 – 3 Jan 2027"
    $awalId = $mulai->locale('id');
    $akhirId = $selesai->locale('id');
    if ($mulai->year !== $selesai->year) {
        $namaRentang = $awalId->translatedFormat('j M Y') . ' – ' . $akhirId->translatedFormat('j M Y');
    } elseif ($mulai->month !== $selesai->month) {
        $namaRentang = $awalId->translatedFormat('j M') . ' – ' . $akhirId->translatedFormat('j M Y');
    } else {
        $namaRentang = $awalId->translatedFormat('j') . ' – ' . $akhirId->translatedFormat('j M Y');
    }
    $tanggalLama = old('tanggal');
    // Tautan di ringkasan error hanya dibuat kalau tanggalnya berbentuk benar
    $barisLama = is_string($tanggalLama) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggalLama) ? $tanggalLama : null;
@endphp

@section('konten')
    {{-- Ringkasan error di atas halaman. Fokus pindah ke sini (lihat admin.js) --}}
    @if ($errors->any())
        <div class="notif notif-bahaya" role="alert" tabindex="-1" data-fokus-error>
            @include('admin.partials.ikon', ['nama' => 'bahaya', 'ukuran' => 20])
            <div>
                <p>Kuota belum disimpan:</p>
                <ul class="ringkasan-error">
                    @foreach ($errors->all() as $pesan)
                        <li>
                            @if ($barisLama)
                                <a href="#tgl-{{ $barisLama }}">{{ $pesan }}</a>
                            @else
                                {{ $pesan }}
                            @endif
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>
    @endif

    {{-- Kuota bawaan hanya keterangan. Angkanya diubah di config/katering.php (Tahap 3: halaman Pengaturan) --}}
    <div class="kartu-garis kuota-info">
        <p><strong>Kuota harian bawaan: {{ $kuotaBawaan }} box</strong></p>
        <p class="tabel-kecil">
            Tanggal yang belum diatur memakai angka ini. Ubah kuota di baris tanggal yang dimaksud, tanggal lain tidak ikut
            berubah. Isi 0 untuk menutup tanggal. Kuota tidak bisa dibuat lebih kecil dari box yang sudah dipesan.
        </p>
    </div>

    {{-- Pilih minggu (Senin sampai Minggu) --}}
    <nav class="rentang-nav" aria-label="Pilih minggu">
        @if ($mingguSebelumnya)
            <a class="btn-sekunder btn-kecil" rel="prev"
                href="{{ route('admin.kuota.index', ['mulai' => $mingguSebelumnya->toDateString()]) }}"
                aria-label="Minggu sebelumnya, mulai {{ $mingguSebelumnya->locale('id')->translatedFormat('j F Y') }}">
                <span aria-hidden="true">&lsaquo;</span> Sebelumnya
            </a>
        @else
            <span class="rentang-nav-kosong" aria-hidden="true"></span>
        @endif

        <h2 class="rentang-nav-judul">{{ $namaRentang }}</h2>

        @if ($mingguBerikutnya)
            <a class="btn-sekunder btn-kecil" rel="next"
                href="{{ route('admin.kuota.index', ['mulai' => $mingguBerikutnya->toDateString()]) }}"
                aria-label="Minggu berikutnya, mulai {{ $mingguBerikutnya->locale('id')->translatedFormat('j F Y') }}">
                Berikutnya <span aria-hidden="true">&rsaquo;</span>
            </a>
        @else
            <span class="rentang-nav-kosong" aria-hidden="true"></span>
        @endif
    </nav>

    @unless ($mulai->equalTo($mingguIni))
        <p class="rentang-nav-pintas">
            <a class="tautan-kecil" href="{{ route('admin.kuota.index') }}">Kembali ke minggu ini</a>
        </p>
    @endunless

    {{-- Tabel dibungkus agar bisa digeser ke samping di HP (halaman tidak ikut melebar) --}}
    <div class="tabel-bungkus" role="region" aria-label="Kuota per tanggal, {{ $namaRentang }}" tabindex="0">
        <table class="tabel tabel-kuota">
            <caption class="visually-hidden">Kuota, box terpakai, dan sisa untuk tiap tanggal pada {{ $namaRentang }}</caption>
            <thead>
                <tr>
                    <th scope="col">Tanggal</th>
                    <th scope="col">Kuota (box)</th>
                    <th scope="col">Terpakai</th>
                    <th scope="col">Sisa</th>
                    <th scope="col">Status</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($hari as $h)
                    @php
                        $iso = $h['tanggal']->toDateString();
                        $teksPanjang = $h['tanggal']->locale('id')->translatedFormat('l, j F Y');
                        $adalahHariIni = $h['tanggal']->isSameDay($hariIni);
                        // Belum lewat, tapi sudah di dalam batas pesan (kurang dari H-2): pelanggan tidak bisa memilihnya
                        $terlaluDekat = ! $h['lewat'] && $h['tanggal'] < $hariIni->addDays($batasHari);
                        $salah = $errors->any() && $tanggalLama === $iso;
                        $baru = session('kuota_tersimpan') === $iso;

                        // Status selalu berupa teks, bukan hanya warna
                        if ($h['lewat']) {
                            [$teksStatus, $warnaStatus] = ['Lewat', 'netral'];
                        } elseif ($h['kuota'] === 0) {
                            [$teksStatus, $warnaStatus] = ['Ditutup', 'bahaya'];
                        } else {
                            [$teksStatus, $warnaStatus] = match ($h['status']) {
                                'penuh' => ['Penuh', 'bahaya'],
                                'hampir_penuh' => ['Hampir penuh', 'peringatan'],
                                default => ['Tersedia', 'sukses'],
                            };
                        }
                    @endphp
                    <tr id="tgl-{{ $iso }}" @class(['baris-lewat' => $h['lewat'], 'baris-hari-ini' => $adalahHariIni, 'baris-baru' => $baru])>
                        <th scope="row">
                            {{ $h['tanggal']->locale('id')->translatedFormat('D, j M') }}
                            @if ($adalahHariIni)
                                <span class="tabel-kecil">Hari ini</span>
                            @elseif ($terlaluDekat)
                                <span class="tabel-kecil">Lewat batas pesan (H-{{ $batasHari }})</span>
                            @endif
                        </th>

                        <td>
                            @if ($h['lewat'])
                                <span class="tabel-angka">{{ $h['kuota'] }}</span>
                            @else
                                <form class="kuota-form" method="POST" action="{{ route('admin.kuota.update') }}" novalidate>
                                    @csrf
                                    @method('PUT')
                                    <input type="hidden" name="tanggal" value="{{ $iso }}">
                                    <label class="visually-hidden" for="kuota-{{ $iso }}">Kuota {{ $teksPanjang }}</label>
                                    <input class="kuota-input @if ($salah) kolom-salah @endif" type="number"
                                        id="kuota-{{ $iso }}" name="kuota" min="0" max="1000" step="1" inputmode="numeric"
                                        value="{{ $salah ? old('kuota') : $h['kuota'] }}"
                                        @if ($salah) aria-invalid="true" @endif>
                                    <button type="submit" class="btn-sekunder btn-kecil"
                                        aria-label="Simpan kuota {{ $teksPanjang }}">Simpan</button>
                                </form>
                            @endif
                            <span class="tabel-kecil">
                                {{ $h['diatur'] ? 'Diatur khusus' : 'Bawaan' }}
                                @if ($baru)
                                    <span class="kuota-tersimpan" role="status">&middot; Tersimpan</span>
                                @endif
                            </span>
                        </td>

                        <td class="tabel-angka">{{ $h['terpakai'] }}</td>
                        <td class="tabel-angka">{{ $h['sisa'] }}</td>
                        <td><span class="badge-status badge-{{ $warnaStatus }}">{{ $teksStatus }}</span></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endsection
