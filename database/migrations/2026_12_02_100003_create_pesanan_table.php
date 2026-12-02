<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pesanan', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 20)->unique();      // contoh: DN-261202-K7P2
            $table->string('nama_pemesan', 100);
            $table->string('no_wa', 20);               // dinormalisasi: 628...
            $table->date('tanggal_ambil');
            $table->string('jam', 5);                  // contoh: 08.00
            $table->string('metode', 10);              // ambil atau antar
            $table->string('area')->nullable();        // kecamatan, hanya jika diantar
            $table->text('alamat')->nullable();        // hanya jika diantar
            $table->text('catatan')->nullable();
            $table->unsignedInteger('total');          // rupiah
            $table->unsignedInteger('dp');             // rupiah
            $table->string('status', 20)->default('dikonfirmasi');
            $table->string('status_bayar', 20)->default('belum_dp');
            $table->string('bukti_dp')->nullable();    // path file di disk privat
            $table->text('alasan_batal')->nullable();
            $table->dateTime('batas_dp');
            $table->timestamps();                      // tanggal buat dan ubah, untuk laporan di Tahap 3

            $table->index(['tanggal_ambil', 'status']);
            $table->index('no_wa');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pesanan');
    }
};
