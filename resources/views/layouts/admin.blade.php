@use('App\Support\AdminMenu')
@php
    $menuAdmin = AdminMenu::daftar();
    $pengguna = auth()->user();
    // Huruf pertama nama untuk lingkaran kecil di menu pengguna
    $inisial = mb_strtoupper(mb_substr($pengguna->name ?? 'A', 0, 1));
@endphp
<!DOCTYPE html>
<html lang="id">

<head>
    @include('admin.partials.kepala')
</head>

<body class="admin">
    <a class="lompat-ke-isi" href="#konten">Lewati ke isi halaman</a>

    <div class="admin-rangka">

        {{-- ============ MENU SAMPING (laptop, 992 px ke atas) ============ --}}
        <aside class="admin-samping">
            <a class="admin-merek" href="{{ route('admin.pesanan.index') }}">
                <svg class="logo-ikon" width="28" height="28" viewBox="0 0 32 32" fill="none"
                    stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                    aria-hidden="true">
                    <path d="M4 15H28A12 12 0 0 1 4 15Z" />
                    <path d="M11 10c0-2 2-2 2-4M18 10c0-2 2-2 2-4" />
                </svg>
                <span>{{ config('katering.nama') }}</span>
            </a>

            <nav class="admin-menu-samping" aria-label="Navigasi utama">
                <ul>
                    @foreach ($menuAdmin as $menu)
                        <li>
                            <a href="{{ $menu['url'] }}" @if ($menu['aktif']) aria-current="page" @endif>
                                @include('admin.partials.ikon', ['nama' => $menu['ikon']])
                                <span>{{ $menu['nama'] }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </nav>

            {{-- Keluar di bagian bawah menu samping --}}
            <form class="admin-keluar" method="POST" action="{{ route('admin.logout') }}">
                @csrf
                <button type="submit">
                    @include('admin.partials.ikon', ['nama' => 'keluar'])
                    <span>Keluar</span>
                </button>
            </form>
        </aside>

        <div class="admin-utama">

            {{-- ============ BILAH ATAS: judul halaman dan menu pengguna ============ --}}
            <header class="admin-atas">
                <h1 class="admin-judul">@yield('judul_halaman', 'Admin')</h1>

                <div class="dropdown">
                    <button class="admin-pengguna" type="button" data-bs-toggle="dropdown" aria-expanded="false"
                        aria-label="Menu pengguna: {{ $pengguna->name }}">
                        <span class="admin-inisial" aria-hidden="true">{{ $inisial }}</span>
                        <span class="admin-pengguna-nama d-none d-sm-inline-block">{{ $pengguna->name }}</span>
                        @include('admin.partials.ikon', ['nama' => 'panah-bawah', 'ukuran' => 18])
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end admin-menu-pengguna">
                        <li><span class="dropdown-item-text admin-menu-email">{{ $pengguna->email }}</span></li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            {{-- Di HP dan tablet, tombol Keluar ada di sini (menu samping tidak tampil) --}}
                            <form method="POST" action="{{ route('admin.logout') }}">
                                @csrf
                                <button type="submit" class="dropdown-item">
                                    @include('admin.partials.ikon', ['nama' => 'keluar', 'ukuran' => 20])
                                    <span>Keluar</span>
                                </button>
                            </form>
                        </li>
                    </ul>
                </div>
            </header>

            {{-- ============ ISI HALAMAN ============ --}}
            <main class="admin-isi" id="konten" tabindex="-1">
                @include('admin.partials.notifikasi')
                @yield('konten')
            </main>
        </div>
    </div>

    {{-- ============ NAVIGASI BAWAH (HP dan tablet tegak, di bawah 992 px) ============ --}}
    <nav class="admin-bawah" aria-label="Navigasi utama">
        <ul>
            @foreach ($menuAdmin as $menu)
                <li>
                    <a href="{{ $menu['url'] }}" @if ($menu['aktif']) aria-current="page" @endif>
                        @include('admin.partials.ikon', ['nama' => $menu['ikon']])
                        <span>{{ $menu['nama'] }}</span>
                    </a>
                </li>
            @endforeach
        </ul>
    </nav>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/js/bootstrap.bundle.min.js" defer></script>
    <script src="{{ asset('js/admin.js') }}" defer></script>
    @stack('skrip')
</body>

</html>
