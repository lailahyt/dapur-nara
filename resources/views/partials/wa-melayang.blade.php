{{-- F10 Tombol WhatsApp melayang: tetap terlihat di pojok layar saat scroll.
     Pesan awalnya pesan umum dari config('katering.wa_pesan_umum').
     Di HP hanya ikon (nama tombol untuk pembaca layar ada di aria-label). --}}
@use('App\Support\Katering')

<a class="wa-melayang" href="{{ Katering::linkWaUmum() }}" target="_blank" rel="noopener"
    aria-label="Chat {{ config('katering.nama') }} via WhatsApp">
    @include('partials.ikon', ['nama' => 'chat'])
    <span class="wa-melayang-teks">Chat WhatsApp</span>
</a>
