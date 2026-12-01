{{-- F9 Kontak dan lokasi: nomor WhatsApp, jam layanan, area, Instagram, peta. Semua dari config/katering.php. --}}
@use('App\Support\Katering')
@php
    $usaha = config('katering');
    $embed = $usaha['peta']['embed'] ?? null;
@endphp

<section class="bagian" id="kontak">
    <div class="container">

        <div class="judul-bagian reveal">
            <h2>Kontak dan Lokasi</h2>
            <p>Chat kapan saja di jam layanan. Kami balas secepatnya.</p>
        </div>

        <div class="row g-4 g-lg-5 align-items-stretch">

            <div class="col-12 col-lg-5 reveal" data-reveal="kiri">
                <div class="kartu kontak-kartu">
                    <dl class="kontak-daftar">
                        <dt>WhatsApp</dt>
                        <dd><a href="{{ Katering::linkWaUmum() }}" target="_blank"
                                rel="noopener">{{ Katering::nomorWaTampil() }}</a></dd>

                        <dt>Jam layanan</dt>
                        <dd>{{ $usaha['jam_layanan'] }}</dd>

                        <dt>Area antar</dt>
                        <dd>{{ $usaha['area_antar'] }}</dd>

                        <dt>Alamat</dt>
                        <dd>{{ $usaha['alamat'] }}</dd>

                        <dt>Instagram</dt>
                        <dd><a href="{{ $usaha['instagram'] }}" target="_blank"
                                rel="noopener">{{ $usaha['instagram_nama'] }}</a></dd>
                    </dl>

                    <a class="btn-pil" href="{{ Katering::linkWaUmum() }}" target="_blank" rel="noopener">
                        Pesan via WhatsApp
                    </a>
                </div>
            </div>

            <div class="col-12 col-lg-7 reveal" data-reveal="kanan">
                @if ($embed)
                    <div class="peta">
                        <iframe src="{{ $embed }}" title="Peta lokasi {{ $usaha['nama'] }}" loading="lazy"
                            referrerpolicy="no-referrer-when-downgrade" allowfullscreen></iframe>
                    </div>
                @else
                    {{-- Peta sematan belum diisi (config katering.peta.embed): tampilkan tautan saja --}}
                    <div class="peta peta-tautan">
                        <p class="mb-2">{{ $usaha['alamat'] }}</p>
                        <a href="{{ $usaha['peta']['tautan'] }}" target="_blank" rel="noopener">Buka di Google Maps</a>
                    </div>
                @endif
            </div>

        </div>

    </div>
</section>
