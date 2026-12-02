<?php

namespace Database\Seeders;

use App\Models\Paket;
use Illuminate\Database\Seeder;

/**
 * Mengisi tabel `paket` dari config('katering.paket') (data Tahap 1).
 *
 * Memakai firstOrCreate: paket yang sudah ada (berdasarkan `kode`) tidak
 * ditimpa, jadi perubahan yang dibuat admin aman kalau seeder dijalankan ulang.
 */
class PaketSeeder extends Seeder
{
    public function run(): void
    {
        foreach (config('katering.paket') as $urutan => $data) {
            Paket::firstOrCreate(
                ['kode' => $data['kode']],
                [
                    'nama' => $data['nama'],
                    'harga' => $data['harga'],
                    'isi' => $data['isi'],
                    'foto' => $data['foto'] ?? null,
                    'foto_alt' => $data['foto_alt'] ?? null,
                    'sudah_termasuk' => $data['sudah_termasuk'] ?? null,
                    'aktif' => true,
                    'urutan' => $urutan + 1,
                ]
            );
        }
    }
}
