{{--
    Ikon SVG untuk halaman admin, warnanya mengikuti teks sekitarnya (currentColor).
    Dipakai begini: @include('admin.partials.ikon', ['nama' => 'pesanan'])
    Nama: pesanan, paket, kuota, keluar, salin, pengguna, panah-bawah, sukses, peringatan, bahaya.
    Ukuran bawaan 24 px, bisa diubah lewat 'ukuran'. Semua ikon dekoratif (aria-hidden).
--}}
@php($ukuran = $ukuran ?? 24)
<svg width="{{ $ukuran }}" height="{{ $ukuran }}" viewBox="0 0 24 24" fill="none" stroke="currentColor"
    stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
    @if ($nama === 'pesanan')
        <rect x="5" y="4" width="14" height="17" rx="2" />
        <path d="M9 4V3h6v1" />
        <path d="M9 10h6M9 14h6M9 18h3" />
    @elseif ($nama === 'paket')
        <path d="M12 3l8 4.5v9L12 21l-8-4.5v-9L12 3Z" />
        <path d="M4 7.5l8 4.5 8-4.5M12 12v9" />
    @elseif ($nama === 'kuota')
        <rect x="4" y="5" width="16" height="16" rx="2" />
        <path d="M4 10h16M8 3v4M16 3v4" />
        <path d="M8 14h2M14 14h2M8 17.5h2" />
    @elseif ($nama === 'keluar')
        <path d="M10 4H6a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h4" />
        <path d="M16 8l4 4-4 4M20 12H9" />
    @elseif ($nama === 'pengguna')
        <circle cx="12" cy="8" r="4" />
        <path d="M4 20c0-4 3.5-6 8-6s8 2 8 6" />
    @elseif ($nama === 'panah-bawah')
        <path d="M6 9l6 6 6-6" />
    @elseif ($nama === 'salin')
        <rect x="9" y="9" width="11" height="11" rx="2" />
        <path d="M5 15V6a2 2 0 0 1 2-2h8" />
    @elseif ($nama === 'sukses')
        <circle cx="12" cy="12" r="9" />
        <path d="M8 12.5l3 3 5-6" />
    @elseif ($nama === 'peringatan')
        <path d="M12 4l9 16H3L12 4Z" />
        <path d="M12 10v4M12 17.5v.01" />
    @elseif ($nama === 'bahaya')
        <circle cx="12" cy="12" r="9" />
        <path d="M12 7.5v5M12 16v.01" />
    @endif
</svg>
