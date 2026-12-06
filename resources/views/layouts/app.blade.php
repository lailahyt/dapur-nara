@use('App\Support\Katering')
@php
    // Semua data usaha diambil dari config/katering.php
    $usaha = config('katering');

    // Judul dan deskripsi bisa diganti per halaman lewat section bernama "judul" dan "deskripsi".
    // Kalau tidak diisi, dipakai nilai bawaan dari config.
    $judulHalaman = $__env->yieldContent('judul', $usaha['nama'] . ' | Katering Nasi Box, Pesan via WhatsApp');
    $deskripsi = $__env->yieldContent('deskripsi', $usaha['deskripsi']);
    $gambarOg = asset($usaha['gambar']['og_image']);

    // Menu navigasi: id bagian di halaman => teks tautan.
    // Pastikan tiap id sama dengan id <section> di partials (dibuat di Langkah 4 dan 5).
    $menu = [
        'paket' => 'Paket',
        'cara-pesan' => 'Cara Pesan',
        'syarat' => 'Syarat',
        'galeri' => 'Galeri',
        'testimoni' => 'Testimoni',
        'faq' => 'FAQ',
        'kontak' => 'Kontak',
    ];

    // Penanda menu "Cek Pesanan" saat halaman cek status sedang dibuka
    $cekAktif = request()->routeIs('cek-status*');
@endphp
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    {{-- Motion scroll: elemen ".reveal" baru disembunyikan kalau JavaScript aktif (class "js").
         Kalau main.js gagal dimuat dalam 4 detik, class "js" dicabut dan semua konten tetap tampil. --}}
    <script>
        (function() {
            var h = document.documentElement;
            h.classList.add('js');
            setTimeout(function() {
                if (!window.__gerakSiap) h.classList.remove('js');
            }, 4000);
        })();
    </script>

    {{-- Google dan pencarian --}}
    <title>{{ $judulHalaman }}</title>
    <meta name="description" content="{{ $deskripsi }}">
    <link rel="canonical" href="{{ url()->current() }}">
    {{-- Warna bilah alamat di HP: sama dengan --latar di style.css --}}
    <meta name="theme-color" content="#F6EFE6">

    {{-- Pratinjau link saat dibagikan (WhatsApp, Instagram, dll.) --}}
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="{{ $usaha['nama'] }}">
    <meta property="og:locale" content="id_ID">
    <meta property="og:title" content="{{ $judulHalaman }}">
    <meta property="og:description" content="{{ $deskripsi }}">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:image" content="{{ $gambarOg }}">
    <meta name="twitter:card" content="summary_large_image">

    {{-- Font: Lora (judul) dan Poppins (isi). display=swap = teks tampil dulu, font menyusul --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Lora:wght@500;600&family=Poppins:wght@400;500;600&display=swap"
        rel="stylesheet">

    {{-- Bootstrap 5 lewat CDN, lalu CSS buatan sendiri (dimuat terakhir agar bisa menimpa) --}}
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="{{ asset('css/style.css') }}" rel="stylesheet">

    @stack('kepala')
</head>

{{-- Scrollspy hanya dipasang di beranda: halaman lain tidak punya bagian #paket, #faq, dst.
     Tautan menu memakai route('beranda') supaya tetap benar dari halaman mana pun. --}}
<body class="@yield('kelas_body')" @if (request()->routeIs('beranda')) data-bs-spy="scroll" data-bs-target="#menuUtama" data-bs-root-margin="-20% 0px -70% 0px" @endif tabindex="0">

    {{-- ============ NAVIGASI (F14) ============ --}}
    <nav class="navbar navbar-expand-lg fixed-top nav-utama" aria-label="Menu utama">
        <div class="container">
            <a class="navbar-brand" href="{{ route('beranda') }}#beranda">
                {{-- Ikon mangkuk nasi sederhana, dekoratif --}}
                <svg class="logo-ikon" width="28" height="28" viewBox="0 0 32 32" fill="none"
                    stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                    aria-hidden="true">
                    <path d="M4 15H28A12 12 0 0 1 4 15Z" />
                    <path d="M11 10c0-2 2-2 2-4M18 10c0-2 2-2 2-4" />
                </svg>
                <span>{{ $usaha['nama'] }}</span>
            </a>

            {{-- Tombol menu ringkas untuk layar kecil --}}
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menuUtama"
                aria-controls="menuUtama" aria-expanded="false" aria-label="Buka atau tutup menu">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="menuUtama">
                <ul class="navbar-nav ms-auto">
                    @foreach ($menu as $id => $teks)
                        <li class="nav-item">
                            <a class="nav-link"
                                href="{{ route('beranda') }}#{{ $id }}">{{ $teks }}</a>
                        </li>
                    @endforeach
                    <li class="nav-item">
                        <a class="nav-link @if ($cekAktif) active @endif"
                            @if ($cekAktif) aria-current="page" @endif
                            href="{{ route('cek-status') }}">Cek Pesanan</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    {{-- ============ ISI HALAMAN ============ --}}
    <main id="konten">
        @yield('konten')
    </main>

    {{-- ============ FOOTER ============ --}}
    <footer class="footer-situs">
        <div class="container reveal" data-reveal="fade">
            <div class="row gy-4">
                <div class="col-md-5">
                    <p class="footer-nama">{{ $usaha['nama'] }}</p>
                    <p class="footer-teks mb-0">{{ $usaha['slogan'] }}</p>
                </div>

                <div class="col-6 col-md-3">
                    <p class="footer-judul">Jelajahi</p>
                    <ul class="list-unstyled mb-0">
                        @foreach ($menu as $id => $teks)
                            <li><a href="{{ route('beranda') }}#{{ $id }}">{{ $teks }}</a></li>
                        @endforeach
                        <li><a href="{{ route('cek-status') }}">Cek Pesanan</a></li>
                    </ul>
                </div>

                <div class="col-6 col-md-4">
                    <p class="footer-judul">Kontak</p>
                    <ul class="list-unstyled mb-0 footer-teks">
                        <li>{{ $usaha['jam_layanan'] }}</li>
                        <li>{{ $usaha['area_antar'] }}</li>
                        <li>
                            <a href="{{ $usaha['instagram'] }}" target="_blank"
                                rel="noopener">{{ $usaha['instagram_nama'] }}</a>
                        </li>
                        <li>
                            <a href="{{ Katering::linkWaUmum() }}" target="_blank" rel="noopener">Chat via WhatsApp</a>
                        </li>
                    </ul>
                </div>
            </div>

            <hr class="footer-garis">
            <p class="footer-hak mb-0">&copy; {{ date('Y') }} {{ $usaha['nama'] }}</p>
        </div>
    </footer>

    {{-- Tombol WhatsApp melayang (F10) --}}
    @include('partials.wa-melayang')

    {{-- JavaScript: dimuat di akhir dengan defer agar tidak menghambat tampilan --}}
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/js/bootstrap.bundle.min.js" defer></script>
    <script src="{{ asset('js/main.js') }}" defer></script>
    @stack('skrip')
</body>

</html>
