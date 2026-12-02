<?php

/*
|--------------------------------------------------------------------------
| Data Usaha: Dapur Nara
|--------------------------------------------------------------------------
|
| Semua isi yang bisa berubah ada di file ini, bukan di file Blade.
| Ambil di Blade dengan config('katering.nama'), config('katering.paket'), dst.
|
| Bagian bertanda "CONTOH" hanya isi sementara untuk demo. Ganti dengan
| data asli sebelum dipakai untuk usaha sungguhan.
|
| Catatan untuk Tahap 2: data `paket` nanti dipindah ke database. Kunci
| dan bentuknya sengaja dibuat sama dengan kolom tabel agar tampilan
| tidak perlu diubah.
|
*/

return [

    // ---------------------------------------------------------------
    // Identitas
    // ---------------------------------------------------------------
    'nama' => 'Dapur Nara',

    // CONTOH: slogan sementara
    'slogan' => 'Nasi box hangat, siap diantar tepat waktu',

    // Deskripsi singkat untuk Google dan pratinjau link (sekitar 150 karakter)
    'deskripsi' => 'Katering nasi box mulai Rp25.000 per box, sudah termasuk Es Teh. '
        . 'Pilih paket, chat WhatsApp, pesanan diantar tepat waktu.',

    // Teks di bagian hero (paling atas halaman)
    'hero' => [
        'judul'   => 'Nasi box enak untuk acara dan kantormu',
        'kalimat' => 'Pilih paket, lihat harganya, lalu pesan lewat WhatsApp. Tanpa ribet.',
    ],

    // ---------------------------------------------------------------
    // Kontak
    // ---------------------------------------------------------------

    // CONTOH: nomor demo. Format internasional tanpa +, 0, spasi, atau tanda hubung.
    'whatsapp' => '6281234567890',

    // Pesan awal di WhatsApp. :usaha dan :paket diganti lewat helper di Langkah 4.
    'wa_pesan_umum'  => 'Halo :usaha, saya mau tanya soal pesanan nasi box.',
    'wa_pesan_paket' => 'Halo :usaha, saya mau pesan :paket',

    // CONTOH
    'jam_layanan'   => 'Setiap hari, 07.00 - 20.00',
    'area_antar'    => 'Kota Banjarmasin (antar gratis)',
    'instagram'     => 'https://www.instagram.com/dapurnara.contoh',
    'instagram_nama' => '@dapurnara.contoh',

    // CONTOH: alamat dan peta. `embed` diisi URL embed Google Maps kalau mau
    // peta tampil di halaman. Kosongkan (null) untuk memakai tautan saja.
    'alamat' => 'Jl. Contoh No. 12, Kota Contoh',
    'peta'   => [
        'tautan' => 'https://www.google.com/maps/search/?api=1&query=Dapur+Nara',
        'embed'  => 'https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d63722.74467047038!2d114.66284922167972!3d-3.429897000000003!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x2de6830004386ec3%3A0x6323aa1ce8f231ab!2sdapur%20nara!5e0!3m2!1sid!2sid!4v1796104943329!5m2!1sid!2sid" width="600" height="450" style="border:0;" allowfullscreen="" loading="lazy" referrerpolicy="strict-origin-when-cross-origin',
    ],

    // ---------------------------------------------------------------
    // Gambar umum (taruh di public/images/)
    // ---------------------------------------------------------------
    'gambar' => [
        'hero'     => 'images/hero.jpg',
        'og_image' => 'images/og-image.jpg', // gambar pratinjau link, ideal 1200x630
        'hero_alt' => 'Nasi box Dapur Nara berisi nasi, ayam, dan lauk pendamping',
    ],

    // ---------------------------------------------------------------
    // Paket menu
    // ---------------------------------------------------------------
    // `harga` disimpan sebagai ANGKA (rupiah per box). Format "Rp25.000"
    // dibuat lewat helper. `kode` harus unik, dipakai juga di Tahap 2.
    // Es Teh ditulis di `sudah_termasuk`, jadi tidak diulang di `isi`.
    // CONTOH: isi dan harga Paket B dan C belum final.
    'paket' => [
        [
            'kode'           => 'paket-a',
            'nama'           => 'Paket Hemat',
            'harga'          => 25000,
            'isi'            => ['Nasi', 'Ayam goreng', 'Tahu atau tempe', 'Lalapan', 'Sambal'],
            'foto'           => 'images/paket-a.jpg',
            'foto_alt'       => 'Paket Hemat: nasi, ayam goreng, tahu, lalapan, dan sambal',
            'sudah_termasuk' => 'Es Teh',
        ],
        [
            'kode'           => 'paket-b',
            'nama'           => 'Paket Favorit',
            'harga'          => 30000,
            'isi'            => ['Nasi', 'Ayam bakar atau ayam goreng', 'Telur', 'Sayur', 'Sambal'],
            'foto'           => 'images/paket-b.jpg',
            'foto_alt'       => 'Paket Favorit: nasi, ayam bakar, telur, sayur, dan sambal',
            'sudah_termasuk' => 'Es Teh',
        ],
        [
            'kode'           => 'paket-c',
            'nama'           => 'Paket Lengkap',
            'harga'          => 35000,
            'isi'            => ['Nasi', 'Ayam atau ikan', 'Perkedel', 'Orek tempe', 'Sayur', 'Kerupuk', 'Buah'],
            'foto'           => 'images/paket-c.jpg',
            'foto_alt'       => 'Paket Lengkap: nasi, ayam, perkedel, orek tempe, sayur, kerupuk, dan buah',
            'sudah_termasuk' => 'Es Teh',
        ],
    ],

    // ---------------------------------------------------------------
    // Keunggulan (3 sampai 4 poin)
    // `ikon` adalah nama ikon SVG sederhana yang dibuat di Langkah 4.
    // ---------------------------------------------------------------
    'keunggulan' => [
        [
            'ikon'  => 'daun',
            'judul' => 'Bahan segar',
            'teks'  => 'Dimasak di hari pengiriman dengan bahan yang dibeli segar.',
        ],
        [
            'ikon'  => 'jam',
            'judul' => 'Tepat waktu',
            'teks'  => 'Pesanan tiba sesuai jam yang disepakati, pas untuk acara dan rapat.',
        ],
        [
            'ikon'  => 'daftar',
            'judul' => 'Menu bisa disesuaikan',
            'teks'  => 'Ada alergi atau pantangan? Bilang saja, kami bantu atur isinya.',
        ],
        [
            'ikon'  => 'motor',
            'judul' => 'Antar sampai tujuan',
            'teks'  => 'Diantar langsung ke rumah, kantor, atau lokasi acaramu.',
        ],
    ],

    // ---------------------------------------------------------------
    // Cara pesan (3 langkah)
    // ---------------------------------------------------------------
    'cara_pesan' => [
        [
            'judul' => 'Pilih paket',
            'teks'  => 'Lihat menu dan harga di atas, lalu tentukan paket dan jumlah box.',
        ],
        [
            'judul' => 'Chat WhatsApp',
            'teks'  => 'Tekan tombol pesan. Chat terbuka dengan pesan awal, tinggal kirim.',
        ],
        [
            'judul' => 'Konfirmasi dan bayar',
            'teks'  => 'Kami cek jadwal dan alamat, lalu kamu bayar sesuai kesepakatan.',
        ],
    ],

    // ---------------------------------------------------------------
    // Syarat pesanan
    // CONTOH: semua nilai di bawah masih contoh. Putuskan nilai finalnya.
    // ---------------------------------------------------------------
    'syarat' => [
        ['label' => 'Minimal pesan',   'isi' => '20 box per pesanan'],
        ['label' => 'Waktu pesan',     'isi' => 'Paling lambat 2 hari sebelum hari pengiriman'],
        ['label' => 'Area antar',      'isi' => 'Antar gratis di Kota Banjarmasin. Di luar kota, pesanan diambil sendiri'],
        ['label' => 'Cara bayar',      'isi' => 'Transfer bank atau e-wallet. DP 50% saat pesan, pelunasan saat pesanan diambil atau diantar'],
    ],

    // ---------------------------------------------------------------
    // Testimoni (3, CONTOH: nama dan kutipan karangan)
    // ---------------------------------------------------------------
    'testimoni' => [
        [
            'nama'  => 'Bu Sari',
            'peran' => 'Panitia arisan',
            'teks'  => 'Nasinya masih hangat waktu sampai dan porsinya pas. Tamu-tamu arisan pada tanya pesan di mana.',
        ],
        [
            'nama'  => 'Pak Dedi',
            'peran' => 'Staf kantor',
            'teks'  => 'Sudah tiga kali pesan untuk rapat. Selalu tepat waktu, jadi kami tidak perlu khawatir.',
        ],
        [
            'nama'  => 'Mbak Rina',
            'peran' => 'Pesan untuk ulang tahun',
            'teks'  => 'Prosesnya gampang, tinggal chat. Menunya bisa disesuaikan untuk anak saya yang tidak suka pedas.',
        ],
    ],

    // ---------------------------------------------------------------
    // FAQ (5 sampai 6, CONTOH: sesuaikan dengan syarat di atas)
    // ---------------------------------------------------------------
    'faq' => [
        [
            'tanya'  => 'Berapa minimal pemesanan?',
            'jawab'  => 'Minimal 20 box per pesanan. Untuk jumlah lebih sedikit, tanya dulu lewat WhatsApp.',
        ],
        [
            'tanya'  => 'Berapa hari sebelumnya harus memesan?',
            'jawab'  => 'Paling lambat 2 hari sebelum hari pengiriman. Pesanan dalam jumlah besar sebaiknya lebih awal.',
        ],
        [
            'tanya'  => 'Apakah harga sudah termasuk Es Teh?',
            'jawab'  => 'Ya. Semua paket sudah termasuk Es Teh, tanpa biaya tambahan.',
        ],
        [
            'tanya'  => 'Apakah bisa diantar ke kantor atau lokasi acara?',
            'jawab'  => 'Bisa. Antar gratis ke rumah, kantor, atau lokasi acara di Kota Banjarmasin. Untuk lokasi di luar kota, pesanan diambil sendiri.',
        ],
        [
            'tanya'  => 'Bagaimana cara membayar?',
            'jawab'  => 'Lewat transfer bank atau e-wallet. DP 50% saat pesan, sisanya dilunasi saat pesanan diambil atau diantar.',
        ],
        [
            'tanya'  => 'Bisakah isi paket diubah?',
            'jawab'  => 'Bisa untuk penyesuaian ringan, misalnya tanpa pedas atau mengganti lauk. Sampaikan saat chat sebelum konfirmasi.',
        ],
    ],

    // ---------------------------------------------------------------
    // Galeri (minimal 6 foto, taruh di public/images/)
    // ---------------------------------------------------------------
    'galeri' => [
        ['foto' => 'images/galeri-1.jpg', 'alt' => 'Nasi box tersusun rapi siap diantar'],
        ['foto' => 'images/galeri-2.jpg', 'alt' => 'Ayam goreng dan sambal di dalam nasi box'],
        ['foto' => 'images/galeri-3.jpg', 'alt' => 'Lauk dan sayur yang sedang disiapkan di dapur'],
        ['foto' => 'images/galeri-4.jpg', 'alt' => 'Es Teh yang disajikan bersama nasi box'],
        ['foto' => 'images/galeri-5.jpg', 'alt' => 'Pengantaran nasi box ke lokasi acara'],
        ['foto' => 'images/galeri-6.jpg', 'alt' => 'Paket nasi box untuk rapat kantor'],
    ],

    // ---------------------------------------------------------------
    // Akun admin (dibaca AdminSeeder dari .env, jangan ditulis di sini)
    // ---------------------------------------------------------------
    'admin' => [
        'nama'     => env('ADMIN_NAME', 'Admin Dapur Nara'),
        'email'    => env('ADMIN_EMAIL'),
        'password' => env('ADMIN_PASSWORD'),
    ],

    // ---------------------------------------------------------------
    // Aturan pesanan (Tahap 2)
    // ---------------------------------------------------------------
    // Dibaca lewat App\Support\Pengaturan::get('kunci'). Jangan dibaca
    // langsung dengan config() di tempat lain, supaya di Tahap 3 sumbernya
    // bisa diganti ke database tanpa mengubah kode pemakai.
    'pesanan' => [
        // Total box per tanggal. Admin bisa mengubah per tanggal di halaman Kuota.
        'kuota_harian' => 50,

        // Total semua paket dalam satu pesanan (sama dengan teks di landing page).
        'minimal_box' => 20,

        // Pesan paling lambat H-2 sebelum tanggal ambil atau antar.
        'batas_hari' => 2,

        // Besar DP dalam persen dari total (dibulatkan ke atas ke ribuan terdekat).
        'dp_persen' => 50,

        // Batas waktu bayar DP, dalam jam setelah pesan. Tahap 2 hanya menampilkan
        // batasnya, admin yang membatalkan secara manual.
        'batas_jam_dp' => 24,

        // Pilihan jam ambil atau antar, per 1 jam.
        'jam' => [
            '08.00',
            '09.00',
            '10.00',
            '11.00',
            '12.00',
            '13.00',
            '14.00',
            '15.00',
            '16.00',
            '17.00',
        ],

        // Area antar gratis: lima kecamatan di Kota Banjarmasin.
        'kecamatan' => [
            'Banjarmasin Barat',
            'Banjarmasin Selatan',
            'Banjarmasin Tengah',
            'Banjarmasin Timur',
            'Banjarmasin Utara',
        ],

        // CONTOH: data rekening demo. Ganti dengan data asli sebelum dipakai sungguhan.
        'rekening' => [
            'bank'  => 'Bank Contoh',
            'nomor' => '1234567890',
            'nama'  => 'Dapur Nara (contoh)',
        ],
    ],

];
