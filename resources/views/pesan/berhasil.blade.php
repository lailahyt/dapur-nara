@extends('layouts.app')

@section('judul', 'Pesanan Terkirim | ' . config('katering.nama'))
@section('deskripsi', 'Pesananmu sudah tercatat. Simpan kode pesanan dan bayar DP untuk mengamankan tanggalmu.')
@section('kelas_body', 'halaman-berhasil')

{{-- Halaman ini berisi data pemesan, jadi tidak boleh masuk Google --}}
@push('kepala')
    <meta name="robots" content="noindex, nofollow">
    <link href="{{ asset('css/pesanan.css') }}" rel="stylesheet">
@endpush

@push('skrip')
    <script src="{{ asset('js/salin.js') }}" defer></script>
@endpush

@use('App\Support\Katering')
@section('konten')
    <section class="bagian-hasil">
        <div class="container">

            {{-- ============ Judul ============ --}}
            <header class="hasil-judul reveal">
                <span class="hasil-ikon" aria-hidden="true">
                    @include('admin.partials.ikon', ['nama' => 'sukses', 'ukuran' => 32])
                </span>
                <div>
                    <h1>Pesananmu sudah terkirim</h1>
                    <p>
                        Terima kasih, {{ $pesanan->nama_pemesan }}. Pesanan tercatat dan tanggalnya kami pesan untukmu.
                        Bayar DP sebelum batas waktu di bawah agar pesanan tetap aman.
                    </p>
                </div>
            </header>

            {{-- ============ Kode pesanan ============ --}}
            <div class="kartu-garis hasil-kode reveal" data-reveal="zoom">
                <p class="hasil-kode-label">Kode pesanan</p>
                <p class="hasil-kode-isi">{{ $pesanan->kode }}</p>

                {{-- Tombol salin hanya muncul kalau JavaScript aktif (dibuka oleh salin.js) --}}
                <button type="button" class="btn-sekunder" data-salin="{{ $pesanan->kode }}"
                    data-salin-nama="Kode pesanan" hidden>
                    @include('admin.partials.ikon', ['nama' => 'salin', 'ukuran' => 20])
                    <span class="salin-teks">Salin Kode</span>
                </button>

                <p class="hasil-kode-catatan">Simpan kode pesananmu untuk cek status nanti.</p>
            </div>

            <div class="hasil-grid">

                {{-- ============ Ringkasan pesanan ============ --}}
                @include('pesan.partials.ringkasan', ['pesanan' => $pesanan, 'dpPersen' => $dpPersen])

                <div class="hasil-kanan">

                    {{-- ============ Bayar DP ============ --}}
                    <section class="kartu-garis hasil-kartu reveal" aria-labelledby="judul-dp">
                        <h2 id="judul-dp">Bayar DP</h2>

                        <p class="hasil-dp-label">Jumlah DP yang ditransfer</p>
                        <p class="hasil-dp-jumlah">{{ Katering::rupiah($pesanan->dp) }}</p>

                        @if (filled($rekening['nomor'] ?? null))
                            <dl class="hasil-daftar hasil-rekening">
                                <div>
                                    <dt>Bank</dt>
                                    <dd>{{ $rekening['bank'] ?? '' }}</dd>
                                </div>
                                <div>
                                    <dt>Nomor rekening</dt>
                                    <dd class="hasil-nomor-baris">
                                        <span class="hasil-nomor">{{ $rekening['nomor'] }}</span>
                                        <button type="button" class="btn-sekunder btn-kecil"
                                            data-salin="{{ $rekening['nomor'] }}" data-salin-nama="Nomor rekening" hidden>
                                            @include('admin.partials.ikon', ['nama' => 'salin', 'ukuran' => 18])
                                            <span class="salin-teks">Salin</span>
                                        </button>
                                    </dd>
                                </div>
                                <div>
                                    <dt>Atas nama</dt>
                                    <dd>{{ $rekening['nama'] ?? '' }}</dd>
                                </div>
                            </dl>
                        @endif

                        <p class="hasil-batas">
                            Bayar sebelum
                            <strong>{{ Katering::waktuIndonesia($pesanan->batas_dp) }}</strong>.
                        </p>
                        <p class="hasil-bantuan">
                            Setelah transfer, upload bukti di halaman Cek Pesanan atau kirim lewat WhatsApp.
                            Kami akan menandai DP diterima setelah memeriksanya.
                        </p>
                    </section>

                    {{-- ============ Tindakan ============ --}}
                    <div class="hasil-aksi reveal">
                        <a class="btn-pil" href="{{ Katering::linkWaPesanan($pesanan) }}" target="_blank" rel="noopener">
                            Kirim Ringkasan ke WhatsApp Admin
                        </a>

                        <div class="hasil-tautan">
                            <a class="tautan-kecil" href="{{ route('cek-status') }}">Cek status pesanan</a>
                            <a class="tautan-kecil" href="{{ route('beranda') }}">Kembali ke beranda</a>
                        </div>

                        <p class="hasil-bantuan">
                            Halaman ini hanya bisa dibuka lewat tautan setelah memesan dan berlaku 1 jam.
                            Sesudahnya, pakai Cek Pesanan dengan kode dan nomor WhatsApp.
                        </p>
                    </div>
                </div>
            </div>

            {{-- Pengumuman untuk pembaca layar saat kode disalin (diisi salin.js) --}}
            <p class="visually-hidden" role="status" aria-live="polite" id="salin-status"></p>
        </div>
    </section>
@endsection
