<?php

/*
 * Dapur Nara - Langkah 1
 *
 * Menyiapkan proyek Laravel agar bisa jalan tanpa database:
 *   - .env dan .env.example: SESSION_DRIVER=file, CACHE_STORE=file,
 *     serta nama aplikasi dan bahasa Indonesia
 *   - .gitignore: memastikan file yang tidak boleh masuk Git sudah terdaftar
 *
 * Cara pakai (dari folder proyek Laravel, yaitu yang berisi file "artisan"):
 *   php siapkan-langkah-1.php
 *
 * Aman dijalankan berulang kali. Baris yang sudah benar tidak diubah.
 */

if (!file_exists('artisan')) {
    fwrite(STDERR, "Jalankan skrip ini dari folder proyek Laravel (yang berisi file 'artisan').\n");
    exit(1);
}

// Nilai yang diatur. Kunci yang belum ada akan ditambahkan di akhir file.
$pengaturan = [
    'APP_NAME'       => '"Dapur Nara"',
    'APP_LOCALE'     => 'id',
    'SESSION_DRIVER' => 'file',
    'CACHE_STORE'    => 'file',
];

// Baris yang harus ada di .gitignore (Laravel biasanya sudah punya sebagian).
$gitignoreWajib = [
    '.env',
    '/vendor',
    '/node_modules',
    '/public/hot',
    '/public/storage',
    '.DS_Store',
    'Thumbs.db',
];

/** Atur satu file .env. Mengembalikan daftar perubahan untuk dilaporkan. */
function aturEnv(string $berkas, array $pengaturan): array
{
    $isi = file_get_contents($berkas);
    $akhirBaris = str_contains($isi, "\r\n") ? "\r\n" : "\n";
    $laporan = [];

    foreach ($pengaturan as $kunci => $nilai) {
        // Hanya baris aktif (tidak diawali #). [^\r\n]* menjaga akhir baris CRLF.
        $pola = '/^' . preg_quote($kunci, '/') . '=[^\r\n]*/m';

        if (preg_match($pola, $isi, $cocok)) {
            $baru = $kunci . '=' . $nilai;
            if ($cocok[0] !== $baru) {
                $isi = preg_replace($pola, str_replace('\\', '\\\\', $baru), $isi, 1);
                $laporan[] = "diubah   $baru";
            }
        } else {
            $isi = rtrim($isi, "\r\n") . $akhirBaris . $kunci . '=' . $nilai . $akhirBaris;
            $laporan[] = "ditambah $kunci=$nilai";
        }
    }

    if ($laporan) {
        file_put_contents($berkas, $isi);
    }

    return $laporan;
}

// 1. .env.example (masuk Git) dan .env (lokal, tidak masuk Git)
foreach (['.env.example', '.env'] as $berkas) {
    if (!file_exists($berkas)) {
        echo "$berkas: tidak ditemukan, dilewati";
        echo $berkas === '.env' ? " (salin dari .env.example lalu jalankan skrip lagi)\n" : "\n";
        continue;
    }

    $laporan = aturEnv($berkas, $pengaturan);
    echo "$berkas: " . ($laporan ? "\n  " . implode("\n  ", $laporan) : 'sudah sesuai') . "\n";
}

// 2. .gitignore
$berkas = '.gitignore';
$isi = file_exists($berkas) ? file_get_contents($berkas) : '';
$akhirBaris = str_contains($isi, "\r\n") ? "\r\n" : "\n";
$ada = array_map('trim', preg_split('/\r\n|\n/', $isi));
$kurang = array_values(array_filter($gitignoreWajib, fn($baris) => !in_array($baris, $ada, true)));

if ($kurang) {
    $isi = ($isi === '' ? '' : rtrim($isi, "\r\n") . $akhirBaris)
        . implode($akhirBaris, $kurang) . $akhirBaris;
    file_put_contents($berkas, $isi);
    echo ".gitignore: ditambah " . implode(', ', $kurang) . "\n";
} else {
    echo ".gitignore: sudah lengkap\n";
}

echo "\nSelesai. Cek dengan: git status (pastikan .env tidak muncul).\n";
