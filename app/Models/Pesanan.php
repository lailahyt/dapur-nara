<?php

namespace App\Models;

use App\Enums\MetodeAmbil;
use App\Enums\StatusBayar;
use App\Enums\StatusPesanan;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'kode', 'nama_pemesan', 'no_wa', 'tanggal_ambil', 'jam', 'metode', 'area', 'alamat',
    'catatan', 'total', 'dp', 'status', 'status_bayar', 'bukti_dp', 'alasan_batal', 'batas_dp',
])]
class Pesanan extends Model
{
    // Nama tabel dibuat tunggal (bukan "pesanans").
    protected $table = 'pesanan';

    protected function casts(): array
    {
        return [
            'tanggal_ambil' => 'date',
            'batas_dp' => 'datetime',
            'total' => 'integer',
            'dp' => 'integer',
            'status' => StatusPesanan::class,
            'status_bayar' => StatusBayar::class,
            'metode' => MetodeAmbil::class,
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(ItemPesanan::class, 'pesanan_id');
    }

    /** Pesanan yang memakai kuota: semua yang tidak dibatalkan. */
    public function scopeTerpakaiKuota(Builder $query): Builder
    {
        return $query->where('status', '!=', StatusPesanan::Dibatalkan->value);
    }

    /** Jumlah box semua item (memakai relasi yang sudah dimuat bila ada). */
    public function totalBox(): int
    {
        return (int) ($this->relationLoaded('items')
            ? $this->items->sum('jumlah')
            : $this->items()->sum('jumlah'));
    }

    /**
     * Bukti DP hanya bisa dikirim selama pesanan masih berjalan dan DP belum diterima.
     * Setelah admin menandai DP diterima, bukti tidak bisa diganti lagi.
     */
    public function bisaUnggahBukti(): bool
    {
        return $this->status === StatusPesanan::Dikonfirmasi
            && $this->status_bayar === StatusBayar::BelumDp;
    }

    /** Masih menunggu DP padahal batas waktunya sudah lewat (admin yang memutuskan membatalkan atau menunggu). */
    public function lewatBatasDp(): bool
    {
        return $this->status === StatusPesanan::Dikonfirmasi
            && $this->status_bayar === StatusBayar::BelumDp
            && $this->batas_dp !== null
            && $this->batas_dp->isPast();
    }

    /** Sisa yang dibayar saat ambil atau antar (total dikurangi DP). */
    public function sisaPelunasan(): int
    {
        return max(0, $this->total - $this->dp);
    }
}
