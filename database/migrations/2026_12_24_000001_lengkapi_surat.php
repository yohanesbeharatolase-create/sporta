<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Hanya menambah kolom dan tabel; isi yang sudah ada tidak diubah. */
return new class extends Migration
{
    private const ARSIP = ['arsip_kode', 'arsip_lokasi', 'arsip_sampai'];

    private const MASUK = ['lampiran', 'tembusan', 'acara_tanggal', 'acara_jam', 'acara_tempat', 'acara_petugas', 'perlu_tindak', 'ditindak_pada', 'tindak_catatan', ...self::ARSIP];

    private const KELUAR = ['sifat', 'lampiran', 'tembusan', 'dikirim_pada', 'cara_kirim', 'penerima', 'tanggal_diterima', 'scan_tanda_terima', ...self::ARSIP];

    public function up(): void
    {
        $arsip = function (Blueprint $t) {
            $t->string('arsip_kode', 50)->nullable();
            $t->string('arsip_lokasi', 200)->nullable();
            $t->date('arsip_sampai')->nullable()->index();
        };

        Schema::table('surat_masuk', function (Blueprint $t) use ($arsip) {
            $t->string('lampiran', 100)->nullable();
            $t->text('tembusan')->nullable();
            $t->date('acara_tanggal')->nullable()->index();
            $t->string('acara_jam', 5)->nullable();
            $t->string('acara_tempat', 200)->nullable();
            $t->string('acara_petugas', 200)->nullable();
            $t->boolean('perlu_tindak')->default(false)->index();
            $t->date('ditindak_pada')->nullable();
            $t->text('tindak_catatan')->nullable();
            $arsip($t);
        });
        // Tenggat yang sudah tercatat ikut dipantau.
        DB::table('surat_masuk')->where('hasil', 'acc')->whereNotNull('tenggat')->update(['perlu_tindak' => true]);

        Schema::table('surat_keluar', function (Blueprint $t) use ($arsip) {
            $t->enum('sifat', ['biasa', 'penting', 'segera', 'rahasia'])->default('biasa');
            $t->string('lampiran', 100)->nullable();
            $t->text('tembusan')->nullable();
            $t->foreignId('unit_id')->nullable()->constrained('units')->restrictOnDelete();
            $t->foreignId('membalas_id')->nullable()->constrained('surat_masuk')->restrictOnDelete();
            $t->date('dikirim_pada')->nullable()->index();
            $t->string('cara_kirim', 50)->nullable();
            $t->string('penerima', 150)->nullable();
            $t->date('tanggal_diterima')->nullable();
            $t->string('scan_tanda_terima')->nullable();
            $arsip($t);
        });

        // Setelah backup lama dipulihkan, tabel ini bisa tersisa dengan isi yang tidak cocok lagi.
        Schema::dropIfExists('riwayat_surat_keluar');
        Schema::create('riwayat_surat_keluar', function (Blueprint $t) {
            $t->id();
            $t->foreignId('surat_keluar_id')->constrained('surat_keluar')->restrictOnDelete();
            $t->string('aksi', 40);
            $t->text('keterangan')->nullable();
            $t->text('alasan')->nullable();
            $t->json('data_lama')->nullable();
            $t->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $t->dateTime('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('riwayat_surat_keluar');
        Schema::table('surat_keluar', function (Blueprint $t) {
            $t->dropConstrainedForeignId('unit_id');
            $t->dropConstrainedForeignId('membalas_id');
            $t->dropColumn(self::KELUAR);
        });
        Schema::table('surat_masuk', fn (Blueprint $t) => $t->dropColumn(self::MASUK));
    }
};
