{{-- F6 Syarat pesanan: dari config('katering.syarat'). Memakai teks utama (bukan warna redup) karena ini info penting. --}}
@use('App\Support\Katering')

<section class="bagian" id="syarat">
    <div class="container">

        <div class="judul-bagian reveal">
            <h2>Syarat Pesanan</h2>
            <p>Baca sebentar supaya pesananmu lancar dari awal.</p>
        </div>

        <div class="row justify-content-center">
            <div class="col-lg-9 col-xl-8">

                {{-- reveal di kolom pembungkus, bukan di kartu --}}
                <div class="reveal">
                    <dl class="kartu syarat-daftar mb-0">
                        @foreach (config('katering.syarat') as $item)
                            <div class="syarat-baris">
                                <dt>{{ $item['label'] }}</dt>
                                <dd>{{ $item['isi'] }}</dd>
                            </div>
                        @endforeach
                    </dl>
                </div>

                <div class="syarat-tanya reveal">
                    <p>Kebutuhanmu di luar syarat ini? Tanyakan dulu, sering kali masih bisa disesuaikan.</p>
                    <a class="btn-pil" href="{{ Katering::linkWaUmum() }}" target="_blank" rel="noopener">
                        Tanya via WhatsApp
                    </a>
                </div>

            </div>
        </div>

    </div>
</section>
