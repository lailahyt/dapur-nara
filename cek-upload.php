<?php

/*
 * Pemeriksa pengaturan upload file untuk proyek Dapur Nara.
 *
 * Cara pakai (dari folder proyek, memakai PHP yang sama dengan "php artisan serve"):
 *
 *     php cek-upload.php
 *
 * Skrip ini tidak mengubah pengaturan apa pun. Yang dilakukannya hanya membuat dan langsung
 * menghapus file kecil untuk mencoba apakah folder bisa ditulis, serta membuat folder
 * storage/app/private/bukti-dp kalau belum ada. Boleh dihapus setelah masalah selesai.
 */

$masalah = [];
$catatan = [];

function baris(string $label, string $nilai): void
{
    echo str_pad($label, 26) . ': ' . $nilai . PHP_EOL;
}

function ya(bool $nilai): string
{
    return $nilai ? 'ya' : 'TIDAK';
}

function ke_byte(string $nilai): int
{
    $nilai = trim($nilai);
    $angka = (int) $nilai;

    return match (strtolower(substr($nilai, -1))) {
        'g' => $angka * 1024 ** 3,
        'm' => $angka * 1024 ** 2,
        'k' => $angka * 1024,
        default => $angka,
    };
}

function coba_tulis(string $folder): bool
{
    $berkas = rtrim($folder, '/\\') . DIRECTORY_SEPARATOR . 'cek-upload-' . bin2hex(random_bytes(4)) . '.tmp';
    $ok = @file_put_contents($berkas, 'tes') !== false;

    if ($ok) {
        @unlink($berkas);
    }

    return $ok;
}

echo PHP_EOL . '== Pengaturan PHP ==' . PHP_EOL;
baris('Versi PHP', PHP_VERSION);
baris('php.ini yang dipakai', php_ini_loaded_file() ?: '(tidak ada, memakai bawaan PHP)');

$fileUploads = filter_var(ini_get('file_uploads'), FILTER_VALIDATE_BOOLEAN);
baris('file_uploads', $fileUploads ? 'aktif' : 'MATI');
if (! $fileUploads) {
    $masalah[] = 'file_uploads mati. Ubah menjadi file_uploads = On di php.ini.';
}

$maks = ini_get('upload_max_filesize');
$post = ini_get('post_max_size');
baris('upload_max_filesize', $maks);
baris('post_max_size', $post);

if (ke_byte($maks) < 2 * 1024 * 1024) {
    $masalah[] = "upload_max_filesize ({$maks}) lebih kecil dari batas aplikasi 2 MB. Ubah menjadi 8M di php.ini.";
} elseif (ke_byte($maks) === 2 * 1024 * 1024) {
    $catatan[] = 'upload_max_filesize tepat 2M. Foto dari HP sering lebih besar. Disarankan 8M.';
}
if (ke_byte($post) < ke_byte($maks)) {
    $masalah[] = "post_max_size ({$post}) lebih kecil dari upload_max_filesize ({$maks}). Ubah post_max_size menjadi 10M.";
}

echo PHP_EOL . '== Folder sementara upload ==' . PHP_EOL;
$diatur = ini_get('upload_tmp_dir');
$efektif = $diatur !== '' && $diatur !== false ? $diatur : sys_get_temp_dir();

baris('upload_tmp_dir', $diatur !== '' && $diatur !== false ? $diatur : '(kosong, memakai folder sementara sistem)');
baris('Folder yang dipakai', $efektif);

$ada = is_dir($efektif);
baris('Folder ada', ya($ada));

if (! $ada) {
    $masalah[] = "Folder sementara \"{$efektif}\" TIDAK ADA. Ini penyebab paling umum. "
        . ($diatur ? 'Buat foldernya, atau kosongkan baris upload_tmp_dir di php.ini (beri tanda ; di depannya) agar PHP memakai folder sementara sistem.'
                    : 'Periksa variabel lingkungan TEMP dan TMP di sistemmu, atau isi upload_tmp_dir di php.ini dengan folder yang ada.');
} else {
    $bisaTulis = coba_tulis($efektif);
    baris('Bisa ditulis', ya($bisaTulis));

    if (! $bisaTulis) {
        $masalah[] = "Folder \"{$efektif}\" ada tapi TIDAK bisa ditulis. Beri izin tulis, atau arahkan upload_tmp_dir ke folder lain yang bisa ditulis.";
    }

    $sisa = @disk_free_space($efektif);
    if ($sisa !== false) {
        baris('Ruang kosong', round($sisa / 1024 ** 2) . ' MB');
        if ($sisa < 50 * 1024 ** 2) {
            $masalah[] = 'Ruang disk hampir habis (kurang dari 50 MB). Kosongkan disk.';
        }
    }
}

echo PHP_EOL . '== Folder penyimpanan bukti di proyek ==' . PHP_EOL;
$folderBukti = __DIR__ . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'private' . DIRECTORY_SEPARATOR . 'bukti-dp';
$induk = dirname($folderBukti);

if (! is_dir(__DIR__ . DIRECTORY_SEPARATOR . 'storage')) {
    echo '(lewati: jalankan skrip ini dari folder proyek)' . PHP_EOL;
} else {
    if (! is_dir($induk)) {
        @mkdir($induk, 0775, true);
    }
    if (! is_dir($folderBukti)) {
        @mkdir($folderBukti, 0775, true);
    }

    baris('Folder', $folderBukti);
    $adaBukti = is_dir($folderBukti);
    baris('Folder ada', ya($adaBukti));

    if (! $adaBukti || ! coba_tulis($folderBukti)) {
        baris('Bisa ditulis', 'TIDAK');
        $masalah[] = 'Folder storage/app/private/bukti-dp tidak bisa dibuat atau ditulis. Periksa izin folder storage.';
    } else {
        baris('Bisa ditulis', 'ya');
    }
}

echo PHP_EOL . '== Kesimpulan ==' . PHP_EOL;

if ($masalah === []) {
    echo 'Tidak ada masalah yang terdeteksi di PHP command line ini.' . PHP_EOL;
    echo 'Kalau upload masih gagal, kemungkinan server web-mu memakai php.ini yang berbeda dari ini' . PHP_EOL;
    echo '(misalnya Apache atau Nginx di Laragon atau XAMPP). Jalankan "php artisan serve" lalu coba lagi,' . PHP_EOL;
    echo 'dan kirim baris terakhir storage/logs/laravel.log yang berisi "Upload bukti DP ditolak".' . PHP_EOL;
} else {
    foreach ($masalah as $i => $teks) {
        echo ($i + 1) . '. ' . $teks . PHP_EOL;
    }
    echo PHP_EOL . 'Setelah mengubah php.ini, hentikan "php artisan serve" (Ctrl+C) lalu jalankan lagi.' . PHP_EOL;
}

foreach ($catatan as $teks) {
    echo PHP_EOL . 'Catatan: ' . $teks . PHP_EOL;
}

echo PHP_EOL;
