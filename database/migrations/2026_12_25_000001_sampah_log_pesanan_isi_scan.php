<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Hanya menambah tabel dan indeks; isi yang sudah ada tidak diubah. */
return new class extends Migration
{
    private const TABEL = ['log_aktivitas', 'pesanan_nomor', 'isi_scan'];

    public function up(): void
    {
        // Setelah backup lama dipulihkan, tabel ini bisa tersisa dengan isi yang tidak cocok lagi.
        $this->buangTabel();

        // Kegiatan di luar surat. Perubahan surat tetap di riwayat_surat dan riwayat_surat_keluar.
        Schema::create('log_aktivitas', function (Blueprint $t) {
            $t->id();
            $t->string('jenis', 20)->index();
            $t->string('aksi', 40);
            $t->text('keterangan')->nullable();
            $t->text('alasan')->nullable();
            // Kosong bila belum ada petugas yang masuk, misalnya login gagal.
            $t->foreignId('user_id')->nullable()->constrained('users')->restrictOnDelete();
            $t->dateTime('created_at')->index();
        });

        // Nomor yang terbit sebelum data suratnya lengkap.
        Schema::create('pesanan_nomor', function (Blueprint $t) {
            $t->id();
            $t->unsignedSmallInteger('tahun');
            $t->unsignedInteger('nomor_urut');
            $t->string('nomor_surat', 150);
            // Seperti surat_keluar: dikosongkan setelah terpakai atau dibatalkan.
            $t->string('kunci_nomor', 150)->nullable()->unique();
            $t->date('tanggal_surat');
            $t->string('keperluan', 200);
            $t->foreignId('dipesan_oleh')->constrained('users')->restrictOnDelete();
            $t->foreignId('surat_keluar_id')->nullable()->constrained('surat_keluar')->restrictOnDelete();
            $t->dateTime('dibatalkan_pada')->nullable();
            $t->timestamps();
            $t->unique(['tahun', 'nomor_urut']);
        });

        // Tulisan di dalam scan, dicocokkan lewat alamat filenya. Scan yang diganti otomatis dibaca lagi.
        Schema::create('isi_scan', function (Blueprint $t) {
            $t->id();
            $t->string('berkas')->unique();
            $t->mediumText('teks')->nullable();
            $t->unsignedTinyInteger('percobaan')->default(0);
            $t->timestamps();
        });

        foreach (['riwayat_surat', 'riwayat_surat_keluar'] as $tabel) {
            Schema::table($tabel, fn (Blueprint $t) => $t->index('created_at'));
        }
    }

    public function down(): void
    {
        foreach (['riwayat_surat', 'riwayat_surat_keluar'] as $tabel) {
            Schema::table($tabel, fn (Blueprint $t) => $t->dropIndex(['created_at']));
        }
        $this->buangTabel();
    }

    private function buangTabel(): void
    {
        foreach (self::TABEL as $t) {
            Schema::dropIfExists($t);
        }
    }
};
