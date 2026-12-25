<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Hanya menambah satu tabel; isi yang sudah ada tidak diubah. */
return new class extends Migration
{
    public function up(): void
    {
        // Setelah backup lama dipulihkan, tabel ini bisa tersisa.
        Schema::dropIfExists('hari_libur');
        Schema::create('hari_libur', function (Blueprint $t) {
            $t->id();
            $t->date('tanggal')->unique();
            $t->string('nama', 100);
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hari_libur');
    }
};
