{{-- F3 Paket menu + tombol pesan per paket.
     Data dari tabel `paket` (model Paket), dikirim BerandaController sebagai $paket.
     Tombol "Pesan Paket Ini" membuka form /pesan dengan paket itu terpilih.
     Tautan kecil "Tanya via WhatsApp" tetap ada sebagai pilihan kedua. --}}
@use('App\Support\Katering')

<section class="bagian" id="paket">
    <div class="container">

        <div class="judul-bagian reveal">
            <h2>Pilih Paket Menu</h2>
            <p>Harga per box. Tekan Pesan Paket Ini untuk mengisi formulir pemesanan.</p>
        </div>

        <div class="row g-4 justify-content-center">
            @forelse ($paket as $item)
                {{-- class "reveal" ada di kolom (bukan di kartu) agar tidak bentrok dengan efek hover kartu --}}
                <div class="col-12 col-md-6 col-lg-4 reveal">
                    {{-- data-kode menghubungkan kartu dengan data paket --}}
                    <article class="kartu-paket" id="{{ $item->kode }}" data-kode="{{ $item->kode }}">

                        @if ($item->fotoUrl())
                            <img src="{{ $item->fotoUrl() }}"
                                 alt="{{ $item->foto_alt ?: $item->nama }}"
                                 width="600" height="450"
                                 loading="lazy">
                        @endif

                        <div class="kartu-paket-isi">
                            <h3>{{ $item->nama }}</h3>

                            <p class="harga">
                                {{ Katering::rupiah($item->harga) }}
                                <span class="harga-satuan">/ box</span>
                            </p>

                            @if (filled($item->sudah_termasuk))
                                <span class="label-termasuk">Sudah termasuk {{ $item->sudah_termasuk }}</span>
                            @endif

                            <ul class="daftar-isi">
                                @foreach ($item->isi as $bahan)
                                    <li>{{ $bahan }}</li>
                                @endforeach
                            </ul>

                            <a class="btn-pil" href="{{ route('pesan', ['paket' => $item->kode]) }}">
                                Pesan Paket Ini
                            </a>
                            <a class="tautan-kecil"
                               href="{{ Katering::linkWaPaket($item) }}"
                               target="_blank" rel="noopener">
                                Tanya via WhatsApp
                            </a>
                        </div>

                    </article>
                </div>
            @empty
                <div class="col-12 text-center">
                    <p>Paket belum tersedia. Silakan tanya lewat WhatsApp.</p>
                    <a class="btn-pil" href="{{ Katering::linkWaUmum() }}" target="_blank" rel="noopener">
                        Tanya via WhatsApp
                    </a>
                </div>
            @endforelse
        </div>

    </div>
</section>
