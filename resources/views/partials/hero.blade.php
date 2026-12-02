{{-- F1 Hero: judul, kalimat singkat, foto nasi box, tombol "Pesan Sekarang" (ke form /pesan)
     dan tombol sekunder "Tanya via WhatsApp" (di samping di laptop, di bawah di HP).
     $paket (paket aktif dari database) dikirim oleh BerandaController. --}}
@use('App\Support\Katering')
@php
    $usaha = config('katering');

    // Harga mulai diambil dari paket aktif termurah, jadi otomatis ikut kalau harga diubah.
    // Kosong (null) kalau belum ada paket aktif: baris keterangan harga disembunyikan.
    $hargaMulai = $paket->min('harga');

    // Tampilkan "sudah termasuk ..." hanya kalau semua paket sama isinya (sekarang: Es Teh)
    $termasuk = $paket->pluck('sudah_termasuk')->unique();
    $keteranganTermasuk = ($termasuk->count() === 1 && filled($termasuk->first()))
        ? ', sudah termasuk ' . $termasuk->first()
        : '';
@endphp

<section class="bagian hero" id="beranda">
    <div class="container">
        <div class="row align-items-center gy-4 gx-lg-5">

            <div class="col-lg-6">
                <h1 class="reveal">{{ $usaha['hero']['judul'] }}</h1>
                <p class="lead reveal">{{ $usaha['hero']['kalimat'] }}</p>

                {{-- Tombol dibungkus div agar motion tidak bentrok dengan efek tekan tombol.
                     Di HP bertumpuk (utama di atas), di layar lebih lebar berdampingan. --}}
                <div class="hero-aksi reveal">
                    <a class="btn-pil" href="{{ route('pesan') }}">Pesan Sekarang</a>
                    <a class="btn-sekunder" href="{{ Katering::linkWaUmum() }}" target="_blank" rel="noopener">
                        Tanya via WhatsApp
                    </a>
                </div>

                @if ($hargaMulai !== null)
                    <p class="hero-catatan reveal">
                        Mulai {{ Katering::rupiah($hargaMulai) }} per box{{ $keteranganTermasuk }}.
                    </p>
                @endif
            </div>

            <div class="col-lg-6">
                {{-- Foto hero TIDAK lazy: ini gambar pertama yang dilihat pengunjung.
                     width dan height mencegah halaman melompat saat foto selesai dimuat. --}}
                {{-- Motion foto hero memakai "skala" (hanya membesar, tanpa memudar) supaya
                     foto langsung terlihat dan tidak menunda LCP di Lighthouse. --}}
                <img class="hero-foto reveal" data-reveal="skala" data-delay="100"
                     src="{{ asset($usaha['gambar']['hero']) }}"
                     alt="{{ $usaha['gambar']['hero_alt'] }}"
                     width="800" height="600"
                     fetchpriority="high">
            </div>

        </div>
    </div>
</section>
