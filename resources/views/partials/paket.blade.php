{{-- F3 Paket menu + F11 tombol pesan per paket.
     Data dari config('katering.paket'). Tombol membuka WhatsApp dengan pesan yang menyebut nama paket. --}}
@use('App\Support\Katering')

<section class="bagian" id="paket">
    <div class="container">

        <div class="judul-bagian reveal">
            <h2>Pilih Paket Menu</h2>
            <p>Harga per box. Tekan tombol pesan, WhatsApp terbuka dengan pesan yang sudah siap dikirim.</p>
        </div>

        <div class="row g-4 justify-content-center">
            @foreach (config('katering.paket') as $paket)
                {{-- class "reveal" ada di kolom (bukan di kartu) agar tidak bentrok dengan efek hover kartu --}}
                <div class="col-12 col-md-6 col-lg-4 reveal">
                    {{-- data-kode dipakai di Tahap 2 untuk menghubungkan kartu dengan data paket --}}
                    <article class="kartu-paket" id="{{ $paket['kode'] }}" data-kode="{{ $paket['kode'] }}">

                        <img src="{{ asset($paket['foto']) }}"
                             alt="{{ $paket['foto_alt'] }}"
                             width="600" height="450"
                             loading="lazy">

                        <div class="kartu-paket-isi">
                            <h3>{{ $paket['nama'] }}</h3>

                            <p class="harga">
                                {{ Katering::rupiah($paket['harga']) }}
                                <span class="harga-satuan">/ box</span>
                            </p>

                            <span class="label-termasuk">Sudah termasuk {{ $paket['sudah_termasuk'] }}</span>

                            <ul class="daftar-isi">
                                @foreach ($paket['isi'] as $bahan)
                                    <li>{{ $bahan }}</li>
                                @endforeach
                            </ul>

                            <a class="btn-pil"
                               href="{{ Katering::linkWaPaket($paket) }}"
                               target="_blank" rel="noopener">
                                Pesan {{ $paket['nama'] }}
                            </a>
                        </div>

                    </article>
                </div>
            @endforeach
        </div>

    </div>
</section>
