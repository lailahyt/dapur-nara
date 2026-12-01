{{-- F4 Galeri: dari config('katering.galeri'). Pas untuk 6 foto (foto pertama dibuat besar di layar lebar). --}}
<section class="bagian bagian-selang" id="galeri">
    <div class="container">

        <div class="judul-bagian reveal">
            <h2>Galeri</h2>
            <p>Makanan yang kami siapkan dan cara kami mengantarnya.</p>
        </div>

        <div class="galeri">
            @foreach (config('katering.galeri') as $foto)
                <figure class="galeri-item {{ $loop->first ? 'galeri-item-besar' : '' }} reveal" data-reveal="zoom">
                    {{-- Semua foto lazy karena galeri ada jauh di bawah. width/height mencegah halaman melompat. --}}
                    <img src="{{ asset($foto['foto']) }}" alt="{{ $foto['alt'] }}" width="800" height="600"
                        loading="lazy" decoding="async">
                </figure>
            @endforeach
        </div>

    </div>
</section>
