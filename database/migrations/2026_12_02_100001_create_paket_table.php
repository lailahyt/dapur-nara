<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('paket', function (Blueprint $table) {
            $table->id();
            $table->string('kode')->unique();
            $table->string('nama');
            $table->unsignedInteger('harga');          // rupiah per box, bilangan bulat
            $table->json('isi');                       // daftar isi paket
            $table->string('foto')->nullable();        // path di public/ atau hasil unggahan admin
            $table->string('foto_alt')->nullable();    // teks alternatif foto
            $table->string('sudah_termasuk')->nullable(); // misalnya "Es Teh"
            $table->boolean('aktif')->default(true);
            $table->unsignedSmallInteger('urutan')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('paket');
    }
};
