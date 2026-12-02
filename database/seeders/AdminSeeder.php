<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Membuat satu akun admin. Tidak ada halaman pendaftaran.
 *
 * Email, kata sandi, dan nama diambil dari .env (ADMIN_EMAIL, ADMIN_PASSWORD,
 * ADMIN_NAME) lewat config('katering.admin'). Kalau seeder dijalankan ulang,
 * kata sandi akun itu ikut diperbarui sesuai .env.
 */
class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $admin = config('katering.admin');

        if (blank($admin['email'] ?? null) || blank($admin['password'] ?? null)) {
            $this->command?->error('ADMIN_EMAIL dan ADMIN_PASSWORD belum diisi di file .env. Akun admin tidak dibuat.');

            return;
        }

        // Kata sandi di-hash otomatis oleh cast 'hashed' pada model User.
        User::updateOrCreate(
            ['email' => $admin['email']],
            [
                'name' => $admin['nama'],
                'password' => $admin['password'],
            ]
        );
    }
}
