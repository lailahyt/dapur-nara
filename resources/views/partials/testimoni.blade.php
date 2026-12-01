{{-- F7 Testimoni: dari config('katering.testimoni'). Isinya CONTOH (lihat config). --}}
<section class="bagian" id="testimoni">
    <div class="container">

        <div class="judul-bagian reveal">
            <h2>Kata Pelanggan</h2>
        </div>

        <div class="row g-4 g-lg-5">
            @foreach (config('katering.testimoni') as $t)
                <div class="col-12 col-md-4 reveal">
                    <figure class="kutipan">
                        <blockquote>
                            <p>{{ $t['teks'] }}</p>
                        </blockquote>
                        <figcaption>
                            <strong>{{ $t['nama'] }}</strong>, {{ $t['peran'] }}
                        </figcaption>
                    </figure>
                </div>
            @endforeach
        </div>

    </div>
</section>
