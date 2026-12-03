<?php

/*
|--------------------------------------------------------------------------
| Pesan Validasi (Bahasa Indonesia)
|--------------------------------------------------------------------------
|
| Bahasa sederhana untuk pelanggan. Aturan yang tidak tercantum di sini
| memakai pesan bawaan Laravel (bahasa Inggris) lewat bahasa cadangan.
| Nama kolom yang ramah dibaca ada di bagian `attributes` di bawah.
|
*/

return [

    'accepted'        => ':attribute harus disetujui.',
    'array'           => ':attribute harus berupa daftar.',
    'boolean'         => ':attribute harus berisi ya atau tidak.',
    'date'            => ':attribute bukan tanggal yang benar.',
    'date_format'     => ':attribute tidak sesuai format :format.',
    'after_or_equal'  => ':attribute tidak boleh lebih awal dari :date.',
    'email'           => ':attribute harus berupa alamat email yang benar.',
    'exists'          => ':attribute yang dipilih tidak ditemukan.',
    'file'            => ':attribute harus berupa file.',
    'image'           => ':attribute harus berupa gambar.',
    'in'              => ':attribute yang dipilih tidak sesuai.',
    'integer'         => ':attribute harus berupa angka bulat.',
    'numeric'         => ':attribute harus berupa angka.',
    'regex'           => 'Format :attribute tidak benar.',
    'required'        => ':attribute wajib diisi.',
    'required_if'     => ':attribute wajib diisi.',
    'required_with'   => ':attribute wajib diisi.',
    'string'          => ':attribute harus berupa teks.',
    'unique'          => ':attribute sudah dipakai.',

    'mimes' => ':attribute harus berupa file jenis :values.',

    'min' => [
        'array'   => ':attribute minimal berisi :min pilihan.',
        'file'    => 'Ukuran :attribute minimal :min KB.',
        'numeric' => ':attribute minimal :min.',
        'string'  => ':attribute minimal :min karakter.',
    ],

    'max' => [
        'array'   => ':attribute maksimal berisi :max pilihan.',
        'file'    => 'Ukuran :attribute maksimal :max KB.',
        'numeric' => ':attribute maksimal :max.',
        'string'  => ':attribute maksimal :max karakter.',
    ],

    'between' => [
        'numeric' => ':attribute harus di antara :min dan :max.',
        'string'  => ':attribute harus di antara :min dan :max karakter.',
    ],

    'uploaded' => ':attribute gagal diunggah. Coba lagi.',

    /*
    | Pesan khusus per kolom. Bentuknya 'kolom.aturan'. Pesan untuk form
    | pesanan yang lebih spesifik (misalnya minimal box) dibuat di PesananRequest.
    */
    'custom' => [],

    /*
    | Nama kolom yang tampil di pesan. Kunci memakai nama kolom di form.
    | Untuk daftar paket (items.*.jumlah), Laravel memakai nama di bawah.
    */
    'attributes' => [
        'nama_pemesan'   => 'Nama',
        'no_wa'          => 'Nomor WhatsApp',
        'items'          => 'Paket',
        'items.*.jumlah' => 'Jumlah',
        'items.*.paket_id' => 'Paket',
        'tanggal_ambil'  => 'Tanggal',
        'jam'            => 'Jam',
        'metode'         => 'Cara pengambilan',
        'area'           => 'Kecamatan',
        'alamat'         => 'Alamat',
        'catatan'        => 'Catatan',
        'kode'           => 'Kode pesanan',
        'bukti'          => 'Bukti transfer',
        'alasan'         => 'Alasan',
        'alasan_batal'   => 'Alasan pembatalan',
        'status_bayar'   => 'Status bayar',
        'nama'           => 'Nama',
        'harga'          => 'Harga',
        'isi'            => 'Isi paket',
        'foto'           => 'Foto',
        'kuota'          => 'Kuota',
        'tanggal'        => 'Tanggal',
        'email'          => 'Email',
        'foto_alt'       => 'Teks alternatif foto',
        'sudah_termasuk' => 'Sudah termasuk',
        'urutan'         => 'Urutan tampil',
        'bulan'          => 'Bulan',
        'password'       => 'Kata sandi',
    ],

];
