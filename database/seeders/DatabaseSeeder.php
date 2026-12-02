<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Mengisi data awal: paket dari config dan satu akun admin.
     * (Pesanan contoh untuk demo ada di PesananContohSeeder, dibuat di langkah 12.)
     */
    public function run(): void
    {
        $this->call([
            PaketSeeder::class,
            AdminSeeder::class,
        ]);
    }
}
