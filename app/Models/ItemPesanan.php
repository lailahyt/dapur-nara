<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['pesanan_id', 'paket_id', 'nama_paket', 'harga_satuan', 'jumlah', 'subtotal'])]
class ItemPesanan extends Model
{
    // Nama tabel dibuat tunggal. Item tidak punya kolom created_at dan updated_at.
    protected $table = 'item_pesanan';

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'harga_satuan' => 'integer',
            'jumlah' => 'integer',
            'subtotal' => 'integer',
        ];
    }

    public function pesanan(): BelongsTo
    {
        return $this->belongsTo(Pesanan::class, 'pesanan_id');
    }

    public function paket(): BelongsTo
    {
        return $this->belongsTo(Paket::class);
    }
}
