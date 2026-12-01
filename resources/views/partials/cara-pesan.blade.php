{{-- F5 Cara pesan: 3 langkah dari config('katering.cara_pesan'), tersambung garis putus-putus.
     Ikon bawaan per langkah ada di $ikonBawaan. Untuk mengganti, tambahkan kunci 'ikon' di config
     (nama ikon ada di partials/ikon.blade.php). Langkah ke-2 menampilkan contoh pesan WhatsApp
     yang diambil dari paket pertama di config. --}}
@use('App\Support\Katering')
@php
    $ikonBawaan = ['daftar', 'chat', 'dompet'];
    $paketContoh = collect(config('katering.paket'))->first();
@endphp

<section class="bagian bagian-selang" id="cara-pesan">
    <div class="container">

        <div class="judul-bagian reveal">
            <h2>Cara Pesan</h2>
            <p>Tiga langkah dari memilih paket sampai nasi box tiba di tempatmu.</p>
        </div>

        <ol class="langkah-jalur list-unstyled">
            @foreach (config('katering.cara_pesan') as $langkah)
                {{-- reveal di <li> (pembungkus), bukan di kartu --}}
                <li class="langkah reveal">
                    <span class="langkah-nomor" aria-hidden="true">{{ $loop->iteration }}</span>

                    <div class="langkah-kartu">
                        <span class="langkah-ikon">
                            @include('partials.ikon', [
                                'nama' => $langkah['ikon'] ?? ($ikonBawaan[$loop->index] ?? 'daftar'),
                            ])
                        </span>

                        <h3>{{ $langkah['judul'] }}</h3>
                        <p class="mb-0">{{ $langkah['teks'] }}</p>

                        {{-- @if ($loop->iteration === 2 && $paketContoh)
                            <div class="langkah-chat">
                                <span class="langkah-chat-label">Contoh pesan yang terkirim</span>
                                <p class="langkah-chat-isi">{{ Katering::pesanPaket($paketContoh) }}</p>
                            </div>
                        @endif --}}
                    </div>
                </li>
            @endforeach
        </ol>

        <div class="langkah-cta reveal">
            <p>Sudah tahu mau pesan apa? Langsung chat saja.</p>
            <a class="btn-pil" href="{{ Katering::linkWaUmum() }}" target="_blank" rel="noopener">
                Mulai pesan via WhatsApp
            </a>
        </div>

    </div>
</section>
