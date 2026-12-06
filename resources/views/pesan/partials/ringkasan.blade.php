{{-- Ringkasan pesanan: badge status, rincian paket, tanggal, pengambilan, total, DP, dan sisa.
     Dipakai halaman berhasil dan halaman status. Butuh: $pesanan (dengan items) dan $dpPersen. --}}
@use('App\Support\Katering')
@php
    $antar = $pesanan->metode === \App\Enums\MetodeAmbil::Antar;
@endphp
    <section class="kartu-garis hasil-kartu reveal" aria-labelledby="judul-ringkasan">
        <h2 id="judul-ringkasan">Ringkasan pesanan</h2>

        <p class="hasil-badge">
            <span class="badge-status badge-{{ $pesanan->status->warna() }}">{{ $pesanan->status->label() }}</span>
            <span class="badge-status badge-{{ $pesanan->status_bayar->warna() }}">{{ $pesanan->status_bayar->label() }}</span>
        </p>

        <ul class="hasil-item">
            @foreach ($pesanan->items as $item)
                <li>
                    <span class="hasil-item-nama">
                        {{ $item->nama_paket }}
                        <span class="hasil-item-jumlah">{{ $item->jumlah }} box x {{ Katering::rupiah($item->harga_satuan) }}</span>
                    </span>
                    <span class="hasil-angka">{{ Katering::rupiah($item->subtotal) }}</span>
                </li>
            @endforeach
        </ul>

        <dl class="hasil-daftar">
            <div>
                <dt>Tanggal</dt>
                <dd>{{ Katering::tanggalIndonesia($pesanan->tanggal_ambil) }}, pukul {{ $pesanan->jam }}</dd>
            </div>
            <div>
                <dt>Pengambilan</dt>
                <dd>
                    @if ($antar)
                        Diantar ke {{ $pesanan->area }}<br>
                        <span class="hasil-alamat">{{ $pesanan->alamat }}</span>
                    @else
                        {{ $pesanan->metode->label() }}<br>
                        <span class="hasil-alamat">{{ config('katering.alamat') }}</span>
                    @endif
                </dd>
            </div>
            @if (filled($pesanan->catatan))
                <div>
                    <dt>Catatan</dt>
                    <dd class="hasil-alamat">{{ $pesanan->catatan }}</dd>
                </div>
            @endif
        </dl>

        <dl class="hasil-total">
            <div>
                <dt>Total</dt>
                <dd class="hasil-angka">{{ Katering::rupiah($pesanan->total) }}</dd>
            </div>
            <div>
                <dt>DP {{ $dpPersen }}%</dt>
                <dd class="hasil-angka">{{ Katering::rupiah($pesanan->dp) }}</dd>
            </div>
            <div>
                <dt>Sisa, dibayar saat {{ $antar ? 'pesanan diantar' : 'pesanan diambil' }}</dt>
                <dd class="hasil-angka">{{ Katering::rupiah($pesanan->sisaPelunasan()) }}</dd>
            </div>
        </dl>
    </section>
