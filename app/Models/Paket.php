<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['kode', 'nama', 'harga', 'isi', 'foto', 'foto_alt', 'sudah_termasuk', 'aktif', 'urutan'])]
class Paket extends Model
{
    // Nama tabel dibuat tunggal (bukan "pakets").
    protected $table = 'paket';

    protected function casts(): array
    {
        return [
            'harga' => 'integer',
            'isi' => 'array',
            'aktif' => 'boolean',
            'urutan' => 'integer',
        ];
    }

    /** Paket yang tampil ke pelanggan: hanya yang aktif, urut sesuai `urutan`. */
    public function scopeTampil(Builder $query): Builder
    {
        return $query->where('aktif', true)->orderBy('urutan')->orderBy('id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(ItemPesanan::class);
    }

    /**
     * Alamat gambar untuk <img>. Kolom `foto` bisa berisi dua jenis path:
     *  - "images/paket-a.jpg"  : file di public/ (data awal dari Tahap 1)
     *  - "paket/xxxx.jpg"      : hasil unggahan admin, disimpan di disk "public" (storage/app/public)
     * Mengembalikan null kalau paket belum punya foto.
     */
    public function fotoUrl(): ?string
    {
        if (blank($this->foto)) {
            return null;
        }

        if (str_starts_with($this->foto, 'images/')) {
            return asset($this->foto);
        }

        // asset() memakai alamat yang sedang dibuka (mis. 127.0.0.1:8000), jadi foto tetap
        // tampil walaupun APP_URL di .env belum disesuaikan. Butuh: php artisan storage:link
        return asset('storage/' . $this->foto);
    }
}
