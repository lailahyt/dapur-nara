@extends('layouts.app')

@section('judul', 'Pesan Nasi Box | ' . config('katering.nama'))
@section('deskripsi', 'Pesan nasi box dari ' . config('katering.nama') . ': pilih paket, tanggal, dan jam. Total dan DP langsung terhitung.')
@section('kelas_body', 'halaman-pesan')

@push('kepala')
    <link href="{{ asset('css/pesan.css') }}" rel="stylesheet">
@endpush

@push('skrip')
    <script src="{{ asset('js/pesan.js') }}" defer></script>
@endpush

@use('App\Support\Katering')
@php
    $usaha = config('katering');

    // Ada isian lama berarti halaman ini dibuka lagi setelah gagal dikirim
    $adaIsianLama = session()->hasOldInput();
    $metode = old('metode', 'ambil') === 'antar' ? 'antar' : 'ambil';
    $tanggalLama = old('tanggal_ambil');
    $tanggalLama = is_string($tanggalLama) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggalLama) ? $tanggalLama : '';

    // Tujuan tautan tiap pesan di ringkasan error: id bagian form yang bersangkutan
    $tujuanError = fn (string $kunci) => match (true) {
        str_starts_with($kunci, 'items') => 'bagian-paket',
        $kunci === 'tanggal_ambil' => 'bagian-tanggal',
        $kunci === 'jam' => 'bagian-jam',
        $kunci === 'metode' => 'metode-ambil',
        in_array($kunci, ['area', 'alamat', 'nama_pemesan', 'no_wa', 'catatan'], true) => $kunci,
        default => null,
    };

    // Satu pesan satu baris (pesan yang sama dari beberapa paket tidak diulang)
    $daftarError = collect($errors->getMessages())
        ->map(fn ($pesan, $kunci) => ['kunci' => $kunci, 'pesan' => $pesan[0]])
        ->unique('pesan')
        ->values();

    // Pesan error + penghubung aria-describedby untuk satu kolom
    $adaError = fn (string $kunci) => $errors->has($kunci);
@endphp

@section('konten')
    <section class="bagian-pesan">
        <div class="container">

            <header class="judul-halaman reveal">
                <h1>Pesan Nasi Box</h1>
                <p>Isi formulir di bawah. Total dan DP langsung terhitung, kode pesanan muncul setelah terkirim.</p>
            </header>

            @if ($paket->isEmpty())
                <div class="kartu-garis keadaan-kosong reveal">
                    <h2>Belum ada paket yang bisa dipesan</h2>
                    <p>Silakan hubungi kami lewat WhatsApp, kami bantu pesankan.</p>
                    <a class="btn-pil" href="{{ Katering::linkWaUmum() }}" target="_blank" rel="noopener">Chat via WhatsApp</a>
                </div>
            @else
                {{-- Ringkasan error di atas form. Fokus pindah ke sini (lihat pesan.js) --}}
                @if ($errors->any())
                    <div class="notif notif-bahaya" role="alert" tabindex="-1" data-fokus-error>
                        @include('admin.partials.ikon', ['nama' => 'bahaya', 'ukuran' => 20])
                        <div>
                            <p>Pesananmu belum terkirim. Mohon periksa:</p>
                            <ul class="ringkasan-error">
                                @foreach ($daftarError as $e)
                                    <li>
                                        @if ($tujuanError($e['kunci']))
                                            <a href="#{{ $tujuanError($e['kunci']) }}">{{ $e['pesan'] }}</a>
                                        @else
                                            {{ $e['pesan'] }}
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    </div>
                @endif

                <form id="form-pesan" class="form-pesan" method="POST" action="{{ route('pesan.simpan') }}" novalidate
                    data-metode="{{ $metode }}"
                    data-kuota-url="{{ route('kuota.bulan') }}"
                    data-minimal="{{ $minimal }}"
                    data-dp-persen="{{ $dpPersen }}"
                    data-bulan-awal="{{ $bulanAwal }}"
                    data-bulan-akhir="{{ $bulanAkhir }}"
                    data-bulan-buka="{{ $bulanBuka }}">
                    @csrf

                    <div class="form-grid">
                        <div class="form-kolom">

                            {{-- ============ 1. PAKET ============ --}}
                            <section class="kartu-garis bagian-form reveal" id="bagian-paket" aria-labelledby="judul-paket"
                                tabindex="-1">
                                <h2 id="judul-paket" class="judul-form"><span class="nomor-bagian" aria-hidden="true">1</span> Pilih paket</h2>

                                <div class="paket-daftar">
                                    @foreach ($paket as $i => $item)
                                        @php
                                            $jumlah = $adaIsianLama
                                                ? (int) old("items.$i.jumlah", 0)
                                                : ($jumlahAwal[$item->id] ?? 0);
                                        @endphp
                                        <div class="paket-baris" data-paket-baris data-harga="{{ $item->harga }}"
                                            data-nama="{{ $item->nama }}">
                                            @if ($item->fotoUrl())
                                                <img class="paket-foto" src="{{ $item->fotoUrl() }}" alt="" width="64"
                                                    height="64" loading="lazy">
                                            @endif

                                            <div class="paket-info">
                                                <label class="paket-nama" for="jumlah-{{ $i }}">{{ $item->nama }}</label>
                                                <span class="paket-harga">{{ Katering::rupiah($item->harga) }} / box</span>
                                                <span class="paket-isi">{{ implode(', ', $item->isi) }}</span>
                                            </div>

                                            <input type="hidden" name="items[{{ $i }}][paket_id]" value="{{ $item->id }}">

                                            <div class="stepper" role="group" aria-label="Jumlah box {{ $item->nama }}">
                                                <button type="button" class="stepper-tombol" data-aksi="kurang"
                                                    aria-label="Kurangi {{ $item->nama }}">&minus;</button>
                                                <input type="number" id="jumlah-{{ $i }}" name="items[{{ $i }}][jumlah]"
                                                    value="{{ $jumlah }}" min="0" max="1000" step="1" inputmode="numeric"
                                                    @if ($adaError("items.$i.jumlah") || $adaError('items')) aria-invalid="true" aria-describedby="err-items" @endif>
                                                <button type="button" class="stepper-tombol" data-aksi="tambah"
                                                    aria-label="Tambah {{ $item->nama }}">+</button>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>

                                <p class="kolom-bantuan">Minimal {{ $minimal }} box dalam satu pesanan. Boleh campur beberapa paket.
                                    @foreach ($paket->pluck('sudah_termasuk')->unique() as $termasuk)
                                        @if ($loop->count === 1 && filled($termasuk))
                                            Semua paket sudah termasuk {{ $termasuk }}.
                                        @endif
                                    @endforeach
                                </p>

                                @php
                                    $errItems = collect($errors->getMessages())
                                        ->filter(fn ($p, $k) => str_starts_with($k, 'items'))
                                        ->flatten()->unique();
                                @endphp
                                @if ($errItems->isNotEmpty())
                                    <p class="kolom-error" id="err-items">
                                        @include('admin.partials.ikon', ['nama' => 'bahaya', 'ukuran' => 16])
                                        <span>{{ $errItems->implode(' ') }}</span>
                                    </p>
                                @endif
                            </section>

                            {{-- ============ 2. TANGGAL DAN JAM ============ --}}
                            <section class="kartu-garis bagian-form bagian-kalender reveal" id="bagian-tanggal"
                                aria-labelledby="judul-tanggal" tabindex="-1">
                                <h2 id="judul-tanggal" class="judul-form"><span class="nomor-bagian" aria-hidden="true">2</span> Tanggal dan jam</h2>

                                <input type="hidden" name="tanggal_ambil" id="tanggal_ambil" value="{{ $tanggalLama }}"
                                    data-tanggal>

                                {{-- Tanpa JavaScript kalender tidak tampil, jadi disediakan isian tanggal biasa --}}
                                <noscript>
                                    <div class="kolom">
                                        <label for="tanggal-biasa">Tanggal ambil atau antar</label>
                                        <input type="date" id="tanggal-biasa" name="tanggal_ambil" value="{{ $tanggalLama }}">
                                        <p class="kolom-bantuan">Pesan paling lambat H-{{ $batasHari }}.</p>
                                    </div>
                                </noscript>

                                <div class="kal" data-kal hidden>
                                    <div class="kal-kepala">
                                        <button type="button" class="kal-nav" data-kal-nav="-1"
                                            aria-label="Bulan sebelumnya">&lsaquo;</button>
                                        <h3 class="kal-judul" id="kal-judul" aria-live="polite" data-kal-judul></h3>
                                        <button type="button" class="kal-nav" data-kal-nav="1"
                                            aria-label="Bulan berikutnya">&rsaquo;</button>
                                    </div>
                                    <div class="kal-nama-hari" aria-hidden="true">
                                        <span>Sen</span><span>Sel</span><span>Rab</span><span>Kam</span><span>Jum</span><span>Sab</span><span>Min</span>
                                    </div>
                                    <div class="kal-grid" role="group" aria-labelledby="kal-judul" data-kal-grid></div>
                                    <p class="kal-status" role="status" data-kal-status></p>
                                </div>

                                <p class="kolom-bantuan kal-keterangan" data-kal-keterangan hidden>
                                    Pesan paling lambat H-{{ $batasHari }}. Tanggal yang penuh atau sudah lewat batas tidak bisa dipilih.
                                    Tanda <span class="kal-tanda-contoh" aria-hidden="true">!</span> berarti sisa kuota tinggal sedikit.
                                </p>

                                <p class="tanggal-terpilih" data-tanggal-terpilih hidden></p>

                                <p class="kolom-error" data-peringatan-kuota role="status" hidden>
                                    @include('admin.partials.ikon', ['nama' => 'peringatan', 'ukuran' => 16])
                                    <span data-peringatan-teks></span>
                                </p>

                                @if ($errors->has('tanggal_ambil'))
                                    <p class="kolom-error" id="err-tanggal_ambil">
                                        @include('admin.partials.ikon', ['nama' => 'bahaya', 'ukuran' => 16])
                                        <span>{{ $errors->first('tanggal_ambil') }}</span>
                                    </p>
                                @endif

                                {{-- Daftar jam muncul setelah tanggal dipilih (disembunyikan oleh pesan.js kalau belum ada tanggal) --}}
                                <fieldset class="jam-wadah" id="bagian-jam" data-jam-wadah tabindex="-1">
                                    <legend>Jam ambil atau antar</legend>
                                    <div class="jam-daftar">
                                        @foreach ($jamList as $j => $jam)
                                            <div class="jam-pilihan">
                                                <input type="radio" name="jam" id="jam-{{ $j }}" value="{{ $jam }}"
                                                    @checked(old('jam') === $jam)
                                                    @if ($errors->has('jam')) aria-describedby="err-jam" @endif>
                                                <label for="jam-{{ $j }}">{{ $jam }}</label>
                                            </div>
                                        @endforeach
                                    </div>
                                    @if ($errors->has('jam'))
                                        <p class="kolom-error" id="err-jam">
                                            @include('admin.partials.ikon', ['nama' => 'bahaya', 'ukuran' => 16])
                                            <span>{{ $errors->first('jam') }}</span>
                                        </p>
                                    @endif
                                </fieldset>
                            </section>

                            {{-- ============ 3. PENGAMBILAN ============ --}}
                            <section class="kartu-garis bagian-form reveal" aria-labelledby="judul-metode">
                                <h2 id="judul-metode" class="judul-form"><span class="nomor-bagian" aria-hidden="true">3</span> Pengambilan</h2>

                                <fieldset class="metode-daftar">
                                    <legend class="visually-hidden">Cara pengambilan</legend>
                                    <div class="metode-pilihan">
                                        <input type="radio" name="metode" id="metode-ambil" value="ambil"
                                            @checked($metode === 'ambil')>
                                        <label for="metode-ambil">Ambil sendiri</label>
                                    </div>
                                    <div class="metode-pilihan">
                                        <input type="radio" name="metode" id="metode-antar" value="antar"
                                            @checked($metode === 'antar')>
                                        <label for="metode-antar">Diantar <span class="metode-kecil">(gratis di Banjarmasin)</span></label>
                                    </div>
                                </fieldset>
                                @if ($errors->has('metode'))
                                    <p class="kolom-error" id="err-metode">
                                        @include('admin.partials.ikon', ['nama' => 'bahaya', 'ukuran' => 16])
                                        <span>{{ $errors->first('metode') }}</span>
                                    </p>
                                @endif

                                <div class="panel-metode panel-ambil">
                                    <p class="mb-0"><strong>Ambil di:</strong> {{ $usaha['alamat'] }}<br>
                                        <span class="kolom-bantuan">{{ $usaha['jam_layanan'] }}</span></p>
                                </div>

                                <div class="panel-metode panel-antar">
                                    <div class="kolom">
                                        <label for="area">Kecamatan</label>
                                        <select id="area" name="area" @if ($errors->has('area')) class="kolom-salah" aria-invalid="true" aria-describedby="err-area" @endif>
                                            <option value="">Pilih kecamatan</option>
                                            @foreach ($kecamatan as $nama)
                                                <option value="{{ $nama }}" @selected(old('area') === $nama)>{{ $nama }}</option>
                                            @endforeach
                                        </select>
                                        @if ($errors->has('area'))
                                            <p class="kolom-error" id="err-area">
                                                @include('admin.partials.ikon', ['nama' => 'bahaya', 'ukuran' => 16])
                                                <span>{{ $errors->first('area') }}</span>
                                            </p>
                                        @endif
                                    </div>

                                    <div class="kolom mb-0">
                                        <label for="alamat">Alamat lengkap</label>
                                        <textarea id="alamat" name="alamat" rows="3" maxlength="300" autocomplete="street-address"
                                            @if ($errors->has('alamat')) class="kolom-salah" aria-invalid="true" aria-describedby="err-alamat" @endif>{{ old('alamat') }}</textarea>
                                        <p class="kolom-bantuan">Nama jalan, nomor rumah, dan patokan.</p>
                                        @if ($errors->has('alamat'))
                                            <p class="kolom-error" id="err-alamat">
                                                @include('admin.partials.ikon', ['nama' => 'bahaya', 'ukuran' => 16])
                                                <span>{{ $errors->first('alamat') }}</span>
                                            </p>
                                        @endif
                                    </div>
                                </div>
                            </section>

                            {{-- ============ 4. DATA PEMESAN ============ --}}
                            <section class="kartu-garis bagian-form reveal" aria-labelledby="judul-data">
                                <h2 id="judul-data" class="judul-form"><span class="nomor-bagian" aria-hidden="true">4</span> Data kamu</h2>

                                <div class="kolom">
                                    <label for="nama_pemesan">Nama</label>
                                    <input type="text" id="nama_pemesan" name="nama_pemesan" value="{{ old('nama_pemesan') }}"
                                        maxlength="100" autocomplete="name"
                                        @if ($errors->has('nama_pemesan')) class="kolom-salah" aria-invalid="true" aria-describedby="err-nama_pemesan" @endif>
                                    @if ($errors->has('nama_pemesan'))
                                        <p class="kolom-error" id="err-nama_pemesan">
                                            @include('admin.partials.ikon', ['nama' => 'bahaya', 'ukuran' => 16])
                                            <span>{{ $errors->first('nama_pemesan') }}</span>
                                        </p>
                                    @endif
                                </div>

                                <div class="kolom mb-0">
                                    <label for="no_wa">Nomor WhatsApp</label>
                                    <input type="tel" id="no_wa" name="no_wa" value="{{ old('no_wa') }}" inputmode="tel"
                                        autocomplete="tel" placeholder="0812 3456 7890" maxlength="30"
                                        aria-describedby="bantuan-no_wa peringatan-no_wa @if ($errors->has('no_wa')) err-no_wa @endif"
                                        @if ($errors->has('no_wa')) class="kolom-salah" aria-invalid="true" @endif>
                                    <p class="kolom-bantuan" id="bantuan-no_wa">Hanya angka, contoh 0812 3456 7890. Dipakai untuk konfirmasi dan cek status pesanan.</p>
                                    {{-- Peringatan langsung saat mengetik (diisi pesan.js). Server tetap memeriksa saat kirim. --}}
                                    <p class="kolom-error" id="peringatan-no_wa" role="status" data-peringatan-wa hidden>
                                        @include('admin.partials.ikon', ['nama' => 'bahaya', 'ukuran' => 16])
                                        <span data-peringatan-wa-teks></span>
                                    </p>
                                    @if ($errors->has('no_wa'))
                                        <p class="kolom-error" id="err-no_wa">
                                            @include('admin.partials.ikon', ['nama' => 'bahaya', 'ukuran' => 16])
                                            <span>{{ $errors->first('no_wa') }}</span>
                                        </p>
                                    @endif
                                </div>
                            </section>

                            {{-- ============ 5. CATATAN ============ --}}
                            <section class="kartu-garis bagian-form reveal" aria-labelledby="judul-catatan">
                                <h2 id="judul-catatan" class="judul-form"><span class="nomor-bagian" aria-hidden="true">5</span> Catatan <span class="judul-opsional">(opsional)</span></h2>

                                <div class="kolom mb-0">
                                    <label for="catatan" class="visually-hidden">Catatan untuk pesanan</label>
                                    <textarea id="catatan" name="catatan" rows="3" maxlength="500"
                                        placeholder="Misalnya: tanpa pedas, atau alergi tertentu"
                                        @if ($errors->has('catatan')) class="kolom-salah" aria-invalid="true" aria-describedby="err-catatan" @endif>{{ old('catatan') }}</textarea>
                                    @if ($errors->has('catatan'))
                                        <p class="kolom-error" id="err-catatan">
                                            @include('admin.partials.ikon', ['nama' => 'bahaya', 'ukuran' => 16])
                                            <span>{{ $errors->first('catatan') }}</span>
                                        </p>
                                    @endif
                                </div>
                            </section>
                        </div>

                        {{-- ============ RINGKASAN (kanan di laptop, di bawah form di HP) ============ --}}
                        <aside class="ringkasan-kartu kartu-garis" aria-labelledby="judul-ringkasan">
                            <h2 id="judul-ringkasan">Ringkasan</h2>

                            <p class="ringkasan-kosong" data-ringkasan-kosong>Belum ada paket dipilih.</p>
                            <ul class="ringkasan-daftar" data-ringkasan-daftar></ul>

                            <dl class="ringkasan-angka">
                                <div class="ringkasan-total">
                                    <dt>Total</dt>
                                    <dd data-total>Rp0</dd>
                                </div>
                                <div>
                                    <dt>DP {{ $dpPersen }}%</dt>
                                    <dd data-dp>Rp0</dd>
                                </div>
                                <div>
                                    <dt>Sisa pelunasan</dt>
                                    <dd data-sisa>Rp0</dd>
                                </div>
                            </dl>

                            <p class="ringkasan-minimal" data-minimal-info>Minimal {{ $minimal }} box.</p>

                            <button type="submit" class="btn-pil tombol-kirim tombol-kirim-kartu" data-kirim>Kirim Pesanan</button>
                            <p class="kolom-bantuan">DP dibayar setelah pesanan terkirim, paling lambat {{ $batasJamDp }} jam. Sisanya dilunasi saat pesanan diambil atau diantar.</p>
                        </aside>
                    </div>

                    {{-- Bilah bawah untuk HP: total dan tombol kirim selalu terlihat --}}
                    <div class="bilah-bawah">
                        <div class="bilah-angka">
                            <span class="bilah-label">Total</span>
                            <strong data-total>Rp0</strong>
                            <span class="bilah-dp">DP <span data-dp>Rp0</span></span>
                        </div>
                        <button type="submit" class="btn-pil tombol-kirim" data-kirim>Kirim Pesanan</button>
                    </div>

                    {{-- Diumumkan pembaca layar saat jumlah berubah (diperbarui pesan.js) --}}
                    <p class="visually-hidden" role="status" aria-live="polite" data-sr-ringkasan></p>
                </form>
            @endif
        </div>
    </section>
@endsection
