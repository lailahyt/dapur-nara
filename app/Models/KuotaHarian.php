<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['tanggal', 'kuota'])]
class KuotaHarian extends Model
{
    // Nama tabel dibuat tunggal (bukan "kuota_harians").
    protected $table = 'kuota_harian';

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'kuota' => 'integer',
        ];
    }
}
