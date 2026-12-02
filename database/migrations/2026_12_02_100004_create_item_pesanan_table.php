<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('item_pesanan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pesanan_id')->constrained('pesanan')->cascadeOnDelete();
            // Paket tidak pernah dihapus (hanya dinonaktifkan), jadi hapus dibatasi.
            $table->foreignId('paket_id')->constrained('paket')->restrictOnDelete();
            // Nama dan harga disalin saat dipesan, supaya pesanan lama tidak berubah
            // walaupun paketnya diubah nanti.
            $table->string('nama_paket');
            $table->unsignedInteger('harga_satuan');
            $table->unsignedSmallInteger('jumlah');
            $table->unsignedInteger('subtotal');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('item_pesanan');
    }
};
