{{-- F1 Hero: judul, kalimat singkat, foto nasi box, tombol "Pesan via WhatsApp" --}}
@use('App\Support\Katering')
@php
    $usaha = config('katering');

    // Harga mulai diambil dari paket termurah, jadi otomatis ikut kalau harga diubah
    $hargaMulai = collect($usaha['paket'])->min('harga');

    // Tampilkan "sudah termasuk ..." hanya kalau semua paket sama isinya (sekarang: Es Teh)
    $termasuk = collect($usaha['paket'])->pluck('sudah_termasuk')->unique();
    $keteranganTermasuk = $termasuk->count() === 1 ? ', sudah termasuk ' . $termasuk->first() : '';
@endphp

<section class="bagian hero" id="beranda">
    <div class="container">
        <div class="row align-items-center gy-4 gx-lg-5">

            <div class="col-lg-6">
                <h1>{{ $usaha['hero']['judul'] }}</h1>
                <p class="lead">{{ $usaha['hero']['kalimat'] }}</p>

                <a class="btn-pil" href="{{ Katering::linkWaUmum() }}" target="_blank" rel="noopener">
                    Pesan via WhatsApp
                </a>

                <p class="hero-catatan">
                    Mulai {{ Katering::rupiah($hargaMulai) }} per box{{ $keteranganTermasuk }}.
                </p>
            </div>

            <div class="col-lg-6">
                {{-- Foto hero TIDAK lazy: ini gambar pertama yang dilihat pengunjung.
                     width dan height mencegah halaman melompat saat foto selesai dimuat. --}}
                <img class="hero-foto"
                     src="{{ asset($usaha['gambar']['hero']) }}"
                     alt="{{ $usaha['gambar']['hero_alt'] }}"
                     width="800" height="600"
                     fetchpriority="high">
            </div>

        </div>
    </div>
</section>
