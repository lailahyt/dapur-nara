@extends('layouts.app')

@section('judul', 'Status Pesanan | ' . config('katering.nama'))
@section('deskripsi', 'Status pesanan dan pembayaran DP.')
@section('kelas_body', 'halaman-status')

{{-- Halaman ini berisi data pemesan, jadi tidak boleh masuk Google --}}
@push('kepala')
    <meta name="robots" content="noindex, nofollow">
    <link href="{{ asset('css/pesanan.css') }}" rel="stylesheet">
@endpush

@use('App\Support\Katering')
@php
    $dibatalkan = $pesanan->status === \App\Enums\StatusPesanan::Dibatalkan;
    $selesai = $pesanan->status === \App\Enums\StatusPesanan::Selesai;
    $antar = $pesanan->metode === \App\Enums\MetodeAmbil::Antar;
    $berjalan = ! $dibatalkan && ! $selesai;
    $belumDp = $pesanan->status_bayar === \App\Enums\StatusBayar::BelumDp;
    $sudahBayarDp = ! $belumDp;
    $dpTerlambat = $berjalan && $belumDp && $pesanan->batas_dp && $pesanan->batas_dp->isPast();
    $adaBukti = filled($pesanan->bukti_dp);
    $bisaUnggah = $pesanan->bisaUnggahBukti();

    // Pesan error di bagian atas. Error "bukti" tampil di dekat kolom fotonya kalau kolom itu ada.
    $errorAtas = collect($errors->getMessages())
        ->except($bisaUnggah ? ['bukti'] : [])
        ->flatten()
        ->unique()
        ->values();
@endphp

@push('skrip')
    <script src="{{ asset('js/salin.js') }}" defer></script>
    @if ($bisaUnggah)
        <script src="{{ asset('js/bukti.js') }}" defer></script>
    @endif
@endpush

@section('konten')
    <section class="bagian-hasil">
        <div class="container">

            <header class="status-judul status-judul-kiri reveal">
                <h1>Status pesananmu</h1>
                <p>Kode <strong>{{ $pesanan->kode }}</strong> atas nama {{ $pesanan->nama_pemesan }}.</p>
            </header>

            @include('admin.partials.notifikasi')

            @if ($errorAtas->isNotEmpty())
                <div class="notif notif-bahaya" role="alert">
                    @include('admin.partials.ikon', ['nama' => 'bahaya', 'ukuran' => 20])
                    <div>
                        @foreach ($errorAtas as $pesanError)
                            <p>{{ $pesanError }}</p>
                        @endforeach
                    </div>
                </div>
            @endif

            <div class="hasil-grid">

                {{-- ============ Rincian pesanan ============ --}}
                @include('pesan.partials.ringkasan', ['pesanan' => $pesanan, 'dpPersen' => $dpPersen])

                <div class="hasil-kanan">

                    {{-- ============ Status ============ --}}
                    <section class="kartu-garis hasil-kartu reveal" aria-labelledby="judul-status">
                        <h2 id="judul-status">Status</h2>

                        <ol class="garis-waktu">
                            <li class="garis-langkah garis-sudah">
                                <span class="garis-penanda" aria-hidden="true"></span>
                                <div>
                                    <p class="garis-judul">Pesanan dikonfirmasi</p>
                                    <p class="garis-ket">
                                        <span class="garis-label">Sudah</span>
                                        {{ Katering::waktuIndonesia($pesanan->created_at) }}
                                    </p>
                                </div>
                            </li>

                            @if ($dibatalkan)
                                <li class="garis-langkah garis-batal">
                                    <span class="garis-penanda" aria-hidden="true"></span>
                                    <div>
                                        <p class="garis-judul">Pesanan dibatalkan</p>
                                        <p class="garis-ket"><span class="garis-label">Dibatalkan</span></p>
                                    </div>
                                </li>
                            @elseif ($selesai)
                                <li class="garis-langkah garis-sudah">
                                    <span class="garis-penanda" aria-hidden="true"></span>
                                    <div>
                                        <p class="garis-judul">Selesai</p>
                                        <p class="garis-ket"><span class="garis-label">Sudah</span> Pesanan sudah {{ $antar ? 'diantar' : 'diambil' }}.</p>
                                    </div>
                                </li>
                            @else
                                <li class="garis-langkah garis-nanti">
                                    <span class="garis-penanda" aria-hidden="true"></span>
                                    <div>
                                        <p class="garis-judul">Selesai</p>
                                        <p class="garis-ket">
                                            <span class="garis-label">Berikutnya</span>
                                            {{ Katering::tanggalIndonesia($pesanan->tanggal_ambil) }}, pukul {{ $pesanan->jam }}
                                        </p>
                                    </div>
                                </li>
                            @endif
                        </ol>

                        @if ($dibatalkan && filled($pesanan->alasan_batal))
                            <p class="hasil-bantuan"><strong>Alasan pembatalan:</strong> {{ $pesanan->alasan_batal }}</p>
                        @endif
                    </section>

                    {{-- ============ Pembayaran ============ --}}
                    <section class="kartu-garis hasil-kartu reveal" aria-labelledby="judul-bayar">
                        <h2 id="judul-bayar">Pembayaran</h2>

                        <dl class="hasil-daftar">
                            <div>
                                <dt>DP {{ $dpPersen }}%</dt>
                                <dd>
                                    <span class="hasil-angka">{{ Katering::rupiah($pesanan->dp) }}</span>
                                    <span class="badge-status badge-{{ $pesanan->status_bayar->warna() }}">{{ $pesanan->status_bayar->label() }}</span>
                                </dd>
                            </div>
                            <div>
                                <dt>Sisa, dibayar saat {{ $antar ? 'pesanan diantar' : 'pesanan diambil' }}</dt>
                                <dd class="hasil-angka">{{ Katering::rupiah($pesanan->sisaPelunasan()) }}</dd>
                            </div>
                        </dl>

                        @if ($dibatalkan)
                            @if ($sudahBayarDp)
                                <p class="hasil-bantuan">
                                    DP yang sudah kamu bayar dikembalikan.
                                    <a class="tautan-kecil" href="{{ Katering::linkWaPesanan($pesanan) }}" target="_blank" rel="noopener">Hubungi kami lewat WhatsApp</a>
                                    untuk mengatur pengembaliannya.
                                </p>
                            @endif
                        @elseif ($selesai)
                            <p class="hasil-bantuan">Pesanan selesai. Terima kasih sudah memesan di {{ config('katering.nama') }}.</p>
                        @elseif ($belumDp)
                            @if ($dpTerlambat)
                                <div class="notif notif-peringatan" role="status">
                                    @include('admin.partials.ikon', ['nama' => 'peringatan', 'ukuran' => 20])
                                    <p>
                                        Batas waktu DP sudah lewat. Hubungi kami lewat WhatsApp agar pesananmu tidak dibatalkan.
                                    </p>
                                </div>
                            @else
                                <p class="hasil-batas">
                                    Bayar DP sebelum
                                    <strong>{{ Katering::waktuIndonesia($pesanan->batas_dp) }}</strong>.
                                </p>
                            @endif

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

                            <p class="hasil-bantuan">Kalau pesanan dibatalkan, DP yang sudah dibayar dikembalikan.</p>
                        @else
                            <p class="hasil-bantuan">
                                @if ($pesanan->status_bayar === \App\Enums\StatusBayar::Lunas)
                                    Pembayaran sudah lunas. Terima kasih!
                                @else
                                    DP sudah kami terima. Sisanya dibayar saat pesanan {{ $antar ? 'diantar' : 'diambil' }}.
                                @endif
                                Kalau pesanan dibatalkan, DP yang sudah dibayar dikembalikan.
                            </p>
                        @endif
                    </section>

                    {{-- ============ Upload bukti transfer DP ============ --}}
                    @if ($bisaUnggah)
                        <section class="kartu-garis hasil-kartu reveal" aria-labelledby="judul-bukti">
                            <h2 id="judul-bukti">Upload bukti transfer DP</h2>

                            @if ($adaBukti)
                                <p class="hasil-bukti-ada">
                                    <span class="badge-status badge-sukses">Bukti sudah dikirim</span>
                                    Kami akan memeriksanya lalu menandai DP diterima. Salah kirim? Pilih foto baru untuk menggantinya.
                                </p>
                            @endif

                            <form method="POST" action="{{ route('cek-status.bukti') }}" enctype="multipart/form-data" novalidate data-bukti-form>
                                @csrf

                                <div class="kolom">
                                    <label for="bukti">{{ $adaBukti ? 'Ganti foto bukti transfer' : 'Foto bukti transfer' }}</label>
                                    <input type="file" id="bukti" name="bukti" accept="image/jpeg,image/png,image/webp"
                                        aria-describedby="bantuan-bukti pesan-bukti @if ($errors->has('bukti')) err-bukti @endif"
                                        @if ($errors->has('bukti')) class="kolom-salah" aria-invalid="true" @endif>
                                    <p class="kolom-bantuan" id="bantuan-bukti">Foto atau tangkapan layar, jpg, png, atau webp, maksimal 2 MB.</p>

                                    {{-- Peringatan langsung saat memilih file (diisi bukti.js). Server tetap memeriksa saat kirim. --}}
                                    <p class="kolom-error" id="pesan-bukti" role="status" data-bukti-pesan hidden>
                                        @include('admin.partials.ikon', ['nama' => 'bahaya', 'ukuran' => 16])
                                        <span data-bukti-pesan-teks></span>
                                    </p>

                                    @if ($errors->has('bukti'))
                                        <p class="kolom-error" id="err-bukti">
                                            @include('admin.partials.ikon', ['nama' => 'bahaya', 'ukuran' => 16])
                                            <span>{{ $errors->first('bukti') }}</span>
                                        </p>
                                    @endif
                                </div>

                                <figure class="bukti-pratinjau" data-bukti-pratinjau hidden>
                                    <img alt="Pratinjau foto bukti transfer" width="96" height="96">
                                    <figcaption data-bukti-nama></figcaption>
                                </figure>

                                <button type="submit" class="btn-pil status-tombol">Kirim Bukti</button>
                                <p class="hasil-bantuan">Boleh juga kirim bukti lewat WhatsApp.</p>
                            </form>
                        </section>
                    @endif

                    {{-- ============ Tindakan ============ --}}
                    <div class="hasil-aksi reveal">
                        <a class="btn-pil" href="{{ Katering::linkWaPesanan($pesanan) }}" target="_blank" rel="noopener">
                            Tanya via WhatsApp
                        </a>

                        <div class="hasil-tautan">
                            <a class="tautan-kecil" href="{{ route('cek-status') }}">Cek pesanan lain</a>
                            <a class="tautan-kecil" href="{{ route('beranda') }}">Kembali ke beranda</a>
                        </div>

                        <p class="hasil-bantuan">
                            Halaman ini berisi data pesananmu dan berlaku 30 menit. Kalau memakai perangkat bersama, tutup halaman setelah selesai.
                        </p>
                    </div>
                </div>
            </div>

            {{-- Pengumuman untuk pembaca layar saat nomor rekening disalin (diisi salin.js) --}}
            <p class="visually-hidden" role="status" aria-live="polite" id="salin-status"></p>
        </div>
    </section>
@endsection
