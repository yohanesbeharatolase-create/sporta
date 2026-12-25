<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Hanya menambah satu kolom; akun yang sudah ada tidak berubah. */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'menunggu')) {
            Schema::table('users', fn (Blueprint $t) => $t->boolean('menunggu')->default(false)->after('aktif'));
        }
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn('menunggu'));
    }
};
