@extends('layouts.admin')
@use('App\Support\Katering')
@use('App\Enums\StatusBayar')
@use('App\Enums\StatusPesanan')

@section('judul', 'Pesanan ' . $pesanan->kode)
@section('judul_halaman', 'Detail pesanan')

@php
    $berjalan = $pesanan->status === StatusPesanan::Dikonfirmasi;
    $lunas = $pesanan->status_bayar === StatusBayar::Lunas;
    $totalBox = $pesanan->items->sum('jumlah');
@endphp

@section('konten')
    <div class="admin-toolbar">
        <a class="tautan-kecil" href="{{ route('admin.pesanan.index') }}">&lsaquo; Kembali ke daftar pesanan</a>
    </div>

    <div class="detail-judul">
        <h2 class="detail-kode">{{ $pesanan->kode }}</h2>
        <span class="badge-status badge-{{ $pesanan->status->warna() }}">{{ $pesanan->status->label() }}</span>
        <span class="badge-status badge-{{ $pesanan->status_bayar->warna() }}">{{ $pesanan->status_bayar->label() }}</span>
    </div>

    <div class="detail-grid">

        {{-- ============ KIRI: pemesan dan rincian paket ============ --}}
        <div class="detail-kolom">
            <section class="kartu-garis detail-kartu" aria-labelledby="judul-pemesan">
                <h2 id="judul-pemesan">Pemesan</h2>
                <dl class="detail-dl">
                    <div><dt>Nama</dt><dd>{{ $pesanan->nama_pemesan }}</dd></div>
                    <div>
                        <dt>WhatsApp</dt>
                        <dd>
                            {{ $pesanan->no_wa }}
                            <a class="tautan-kecil" href="https://wa.me/{{ $pesanan->no_wa }}" target="_blank"
                                rel="noopener">Buka chat<span class="visually-hidden"> dengan {{ $pesanan->nama_pemesan }} (tab baru)</span></a>
                        </dd>
                    </div>
                    <div><dt>Tanggal</dt><dd>{{ Katering::tanggalIndonesia($pesanan->tanggal_ambil) }}</dd></div>
                    <div><dt>Jam</dt><dd>{{ $pesanan->jam }}</dd></div>
                    <div><dt>Cara</dt><dd>{{ $pesanan->metode->label() }}</dd></div>
                    @if ($pesanan->area)
                        <div><dt>Kecamatan</dt><dd>{{ $pesanan->area }}</dd></div>
                    @endif
                    @if ($pesanan->alamat)
                        <div><dt>Alamat</dt><dd>{!! nl2br(e($pesanan->alamat)) !!}</dd></div>
                    @endif
                    <div>
                        <dt>Catatan</dt>
                        <dd>{!! filled($pesanan->catatan) ? nl2br(e($pesanan->catatan)) : '<span class="teks-lembut">Tidak ada</span>' !!}</dd>
                    </div>
                    <div><dt>Dipesan</dt><dd>{{ Katering::waktuIndonesia($pesanan->created_at) }}</dd></div>
                </dl>
            </section>

            <section class="kartu-garis detail-kartu" aria-labelledby="judul-rincian">
                <h2 id="judul-rincian">Rincian paket</h2>
                <div class="tabel-bungkus tabel-bungkus-datar" role="region" aria-label="Rincian paket" tabindex="0">
                    <table class="tabel tabel-rincian">
                        <caption class="visually-hidden">Paket dalam pesanan {{ $pesanan->kode }}</caption>
                        <thead>
                            <tr>
                                <th scope="col">Paket</th>
                                <th scope="col">Harga</th>
                                <th scope="col">Jumlah</th>
                                <th scope="col">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($pesanan->items as $item)
                                <tr>
                                    <th scope="row">{{ $item->nama_paket }}</th>
                                    <td class="tabel-angka">{{ Katering::rupiah($item->harga_satuan) }}</td>
                                    <td class="tabel-angka">{{ $item->jumlah }}</td>
                                    <td class="tabel-angka">{{ Katering::rupiah($item->subtotal) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr>
                                <th scope="row" colspan="2">Total ({{ $totalBox }} box)</th>
                                <td></td>
                                <td class="tabel-angka"><strong>{{ Katering::rupiah($pesanan->total) }}</strong></td>
                            </tr>
                            <tr>
                                <th scope="row" colspan="2">DP</th>
                                <td></td>
                                <td class="tabel-angka">{{ Katering::rupiah($pesanan->dp) }}</td>
                            </tr>
                            <tr>
                                <th scope="row" colspan="2">Sisa pelunasan</th>
                                <td></td>
                                <td class="tabel-angka">{{ Katering::rupiah($pesanan->sisaPelunasan()) }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </section>
        </div>

        {{-- ============ KANAN: status, aksi, dan bukti DP ============ --}}
        <div class="detail-kolom">
            <section class="kartu-garis detail-kartu" aria-labelledby="judul-status">
                <h2 id="judul-status">Status</h2>

                <dl class="detail-dl">
                    <div><dt>Pesanan</dt><dd><span class="badge-status badge-{{ $pesanan->status->warna() }}">{{ $pesanan->status->label() }}</span></dd></div>
                    <div><dt>Pembayaran</dt><dd><span class="badge-status badge-{{ $pesanan->status_bayar->warna() }}">{{ $pesanan->status_bayar->label() }}</span></dd></div>
                    @if ($pesanan->batas_dp && $pesanan->status_bayar === StatusBayar::BelumDp && $berjalan)
                        <div>
                            <dt>Batas bayar DP</dt>
                            <dd>
                                {{ Katering::waktuIndonesia($pesanan->batas_dp) }}
                                @if ($pesanan->lewatBatasDp())
                                    <span class="teks-bahaya"><strong>Sudah lewat.</strong> Batalkan pesanan kalau DP tidak jadi dibayar.</span>
                                @endif
                            </dd>
                        </div>
                    @endif
                    @if ($pesanan->status === StatusPesanan::Dibatalkan)
                        <div><dt>Alasan batal</dt><dd>{!! nl2br(e($pesanan->alasan_batal)) !!}</dd></div>
                    @endif
                </dl>

                @if ($berjalan)
                    <div class="aksi-status">
                        {{-- Langkah berikutnya untuk pembayaran --}}
                        @if ($pesanan->status_bayar === StatusBayar::BelumDp)
                            <form method="POST" action="{{ route('admin.pesanan.status-bayar', $pesanan) }}">
                                @csrf @method('PATCH')
                                <input type="hidden" name="status_bayar" value="{{ StatusBayar::DpDiterima->value }}">
                                <button type="submit" class="btn-pil aksi-penuh">Tandai DP diterima</button>
                            </form>
                        @elseif ($pesanan->status_bayar === StatusBayar::DpDiterima)
                            <form method="POST" action="{{ route('admin.pesanan.status-bayar', $pesanan) }}">
                                @csrf @method('PATCH')
                                <input type="hidden" name="status_bayar" value="{{ StatusBayar::Lunas->value }}">
                                <button type="submit" class="btn-pil aksi-penuh">Tandai Lunas</button>
                            </form>
                        @endif

                        {{-- Tandai selesai: baru aktif setelah Lunas (server juga memeriksa) --}}
                        <form method="POST" action="{{ route('admin.pesanan.selesai', $pesanan) }}">
                            @csrf @method('PATCH')
                            <button type="submit" class="{{ $lunas ? 'btn-pil' : 'btn-sekunder' }} aksi-penuh"
                                @disabled(! $lunas) aria-describedby="petunjuk-selesai">Tandai Selesai</button>
                            <p class="kolom-bantuan" id="petunjuk-selesai">
                                {{ $lunas ? 'Pesanan sudah diambil atau diantar.' : 'Aktif setelah status bayar Lunas.' }}
                            </p>
                        </form>

                        {{-- Koreksi kalau salah menandai --}}
                        @if ($pesanan->status_bayar !== StatusBayar::BelumDp)
                            @php $mundur = $lunas ? StatusBayar::DpDiterima : StatusBayar::BelumDp; @endphp
                            <form method="POST" action="{{ route('admin.pesanan.status-bayar', $pesanan) }}">
                                @csrf @method('PATCH')
                                <input type="hidden" name="status_bayar" value="{{ $mundur->value }}">
                                <button type="submit" class="tombol-teks">Salah tandai? Kembalikan ke {{ $mundur->label() }}</button>
                            </form>
                        @endif

                        <button type="button" class="btn-bahaya aksi-penuh" data-bs-toggle="modal"
                            data-bs-target="#modal-batal">Batalkan Pesanan</button>
                    </div>
                @else
                    <p class="detail-catatan">
                        Pesanan ini sudah {{ mb_strtolower($pesanan->status->label()) }}, jadi statusnya tidak bisa diubah lagi.
                    </p>
                @endif
            </section>

            <section class="kartu-garis detail-kartu" aria-labelledby="judul-bukti">
                <h2 id="judul-bukti">Bukti DP</h2>
                @if ($adaBukti)
                    <a href="{{ route('admin.pesanan.bukti', $pesanan) }}" target="_blank" rel="noopener"
                        class="bukti-tautan">
                        <img class="bukti-foto" src="{{ route('admin.pesanan.bukti', $pesanan) }}"
                            alt="Bukti transfer DP dari {{ $pesanan->nama_pemesan }}" loading="lazy">
                        <span class="tautan-kecil">Buka ukuran penuh (tab baru)</span>
                    </a>
                    <p class="kolom-bantuan">Periksa nominal dan nama pengirim sebelum menandai DP diterima.</p>
                @else
                    <p class="detail-catatan">Pelanggan belum mengunggah bukti transfer.
                        Bukti juga bisa dikirim lewat WhatsApp.</p>
                @endif
            </section>
        </div>
    </div>

    {{-- ============ DIALOG BATALKAN (wajib alasan) ============ --}}
    @if ($berjalan)
        <div class="modal fade" id="modal-batal" tabindex="-1" aria-labelledby="judul-batal" aria-hidden="true"
            @if ($errors->has('alasan')) data-buka-modal @endif>
            <div class="modal-dialog modal-dialog-centered">
                <form class="modal-content" method="POST" action="{{ route('admin.pesanan.batalkan', $pesanan) }}">
                    @csrf @method('PATCH')
                    <div class="modal-header">
                        <h2 class="modal-title" id="judul-batal">Batalkan pesanan {{ $pesanan->kode }}?</h2>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body">
                        <p>Kuota {{ Katering::tanggalIndonesia($pesanan->tanggal_ambil) }} akan bertambah
                            {{ $totalBox }} box. Pembatalan tidak bisa diurungkan.</p>

                        @if ($pesanan->status_bayar !== StatusBayar::BelumDp)
                            <p class="notif notif-peringatan">
                                @include('admin.partials.ikon', ['nama' => 'peringatan', 'ukuran' => 20])
                                <span>DP sudah diterima. Pengembalian DP dicatat di luar sistem (misalnya lewat transfer).</span>
                            </p>
                        @endif

                        <div class="kolom mb-0">
                            <label for="alasan">Alasan pembatalan</label>
                            <textarea id="alasan" name="alasan" rows="3" maxlength="500" required
                                @if ($errors->has('alasan')) class="kolom-salah" aria-invalid="true" aria-describedby="err-alasan" @endif>{{ old('alasan') }}</textarea>
                            @if ($errors->has('alasan'))
                                <p class="kolom-error" id="err-alasan">
                                    @include('admin.partials.ikon', ['nama' => 'bahaya', 'ukuran' => 16])
                                    <span>{{ $errors->first('alasan') }}</span>
                                </p>
                            @endif
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn-sekunder" data-bs-dismiss="modal">Kembali</button>
                        <button type="submit" class="btn-bahaya">Batalkan Pesanan</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
@endsection
