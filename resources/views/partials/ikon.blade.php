{{--
    Ikon SVG sederhana, warnanya mengikuti warna teks sekitarnya (currentColor).
    Dipakai begini: @include('partials.ikon', ['nama' => 'jam'])
    Nama yang tersedia: daun, jam, daftar, motor. Nama harus sama dengan kolom `ikon` di config/katering.php.
--}}
<svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor"
     stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
    @if ($nama === 'daun')
        <path d="M5 19C5 10 11 5 20 5C20 14 15 19 5 19Z"/>
        <path d="M5 19L15 9"/>
    @elseif ($nama === 'jam')
        <circle cx="12" cy="12" r="9"/>
        <path d="M12 7v5l3 2"/>
    @elseif ($nama === 'daftar')
        <path d="M4 7l2 2 3-3"/>
        <path d="M12 7h8"/>
        <path d="M4 16l2 2 3-3"/>
        <path d="M12 16h8"/>
    @elseif ($nama === 'motor')
        <circle cx="6" cy="17" r="3"/>
        <circle cx="18" cy="17" r="3"/>
        <path d="M9 17h6"/>
        <path d="M18 17L16 6H13"/>
    @endif
</svg>
