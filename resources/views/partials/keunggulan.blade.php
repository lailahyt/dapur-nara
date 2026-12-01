{{-- F2 Keunggulan: 3 sampai 4 poin singkat dari config('katering.keunggulan') --}}
<section class="bagian bagian-selang" id="keunggulan">
    <div class="container">

        <div class="judul-bagian reveal">
            <h2>Kenapa Pilih {{ config('katering.nama') }}</h2>
        </div>

        <div class="row g-4 justify-content-center">
            @foreach (config('katering.keunggulan') as $item)
                <div class="col-12 col-sm-6 col-lg-3 reveal">
                    <div class="keunggulan-item">
                        <div class="ikon-bulat">
                            @include('partials.ikon', ['nama' => $item['ikon']])
                        </div>
                        <h3>{{ $item['judul'] }}</h3>
                        <p class="mb-0">{{ $item['teks'] }}</p>
                    </div>
                </div>
            @endforeach
        </div>

    </div>
</section>
