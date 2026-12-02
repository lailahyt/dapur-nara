{{-- Strip notifikasi di atas isi halaman. Isi dikirim dari controller lewat session:
        return back()->with('sukses', 'Paket disimpan.');
     Kunci yang dikenali: sukses, peringatan, bahaya. Selalu memuat ikon dan teks (bukan hanya warna). --}}
@foreach (['sukses' => 'status', 'peringatan' => 'status', 'bahaya' => 'alert'] as $jenis => $peran)
    @if (session($jenis))
        <div class="notif notif-{{ $jenis }}" role="{{ $peran }}">
            @include('admin.partials.ikon', ['nama' => $jenis, 'ukuran' => 20])
            <p>{{ session($jenis) }}</p>
        </div>
    @endif
@endforeach
