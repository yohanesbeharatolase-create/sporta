<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $t) {
            $t->id();
            $t->string('nama', 100);
            $t->string('username', 50)->unique();
            $t->string('password');
            $t->enum('role', ['admin', 'umum']);
            $t->boolean('aktif')->default(true);
            $t->rememberToken();
            $t->timestamps();
        });

        Schema::create('pengaturan', function (Blueprint $t) {
            $t->string('kunci', 60)->primary();
            $t->text('nilai')->nullable();
        });

        Schema::create('units', function (Blueprint $t) {
            $t->id();
            $t->string('nama', 150)->unique();
            $t->string('singkat', 40)->unique();
            $t->unsignedSmallInteger('urutan')->default(0);
            $t->boolean('aktif')->default(true);
            $t->timestamps();
        });

        // Satu baris per jenis dan tahun. Baris ini dikunci saat menerbitkan nomor.
        Schema::create('penghitung_nomor', function (Blueprint $t) {
            $t->enum('jenis', ['masuk', 'keluar']);
            $t->unsignedSmallInteger('tahun');
            $t->unsignedInteger('terakhir')->default(0);
            $t->primary(['jenis', 'tahun']);
        });

        Schema::create('surat_masuk', function (Blueprint $t) {
            $t->id();
            $t->unsignedSmallInteger('tahun');
            $t->unsignedInteger('nomor_urut');
            $t->string('pengirim', 200)->index();
            $t->date('tanggal_surat');
            $t->string('nomor_surat', 150)->index();
            $t->text('perihal');
            $t->date('tanggal_masuk')->index();
            $t->enum('sifat', ['biasa', 'penting', 'segera', 'rahasia'])->default('biasa');
            $t->text('catatan')->nullable();
            $t->string('scan_surat')->nullable();

            $t->enum('status', ['dicatat', 'naik', 'turun', 'diterima', 'arsip'])->default('dicatat')->index();
            $t->dateTime('langkah_terakhir_pada')->index();
            $t->dateTime('selesai_pada')->nullable()->index();

            $t->enum('hasil', ['acc', 'tidak_acc'])->nullable();
            $t->date('tanggal_keputusan')->nullable();
            // Satu kolom tujuan = satu surat hanya dapat punya satu tujuan.
            $t->foreignId('unit_id')->nullable()->constrained('units')->restrictOnDelete();
            $t->boolean('arsip_umum')->default(false);
            $t->json('instruksi')->nullable();
            $t->text('catatan_disposisi')->nullable();
            $t->date('tenggat')->nullable();
            $t->text('alasan_tolak')->nullable();
            $t->string('scan_disposisi')->nullable();

            $t->dateTime('diantar_pada')->nullable();
            $t->string('penerima', 150)->nullable();
            $t->date('tanggal_diterima')->nullable();
            $t->string('scan_tanda_terima')->nullable();

            $t->foreignId('dicatat_oleh')->constrained('users')->restrictOnDelete();
            $t->boolean('impor')->default(false);
            $t->timestamps();
            $t->softDeletes();

            $t->unique(['tahun', 'nomor_urut']);
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE surat_masuk ADD CONSTRAINT satu_tujuan CHECK (NOT (unit_id IS NOT NULL AND arsip_umum = 1))');
        }

        Schema::create('riwayat_surat', function (Blueprint $t) {
            $t->id();
            $t->foreignId('surat_masuk_id')->constrained('surat_masuk')->restrictOnDelete();
            $t->string('aksi', 40);
            $t->string('dari', 20)->nullable();
            $t->string('ke', 20)->nullable();
            $t->text('keterangan')->nullable();
            $t->text('alasan')->nullable();
            $t->json('data_lama')->nullable();
            $t->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $t->dateTime('created_at');
        });

        Schema::create('surat_keluar', function (Blueprint $t) {
            $t->id();
            $t->unsignedSmallInteger('tahun');
            $t->unsignedInteger('nomor_urut');
            $t->string('nomor_surat', 150);
            // Bentuk baku nomor surat; dikosongkan saat surat dihapus.
            $t->string('kunci_nomor', 150)->nullable()->unique();
            $t->date('tanggal_surat')->index();
            $t->string('tujuan', 200);
            $t->text('perihal');
            $t->string('penandatangan', 150)->nullable();
            $t->string('scan_surat')->nullable();
            $t->foreignId('dicatat_oleh')->constrained('users')->restrictOnDelete();
            $t->text('alasan_hapus')->nullable();
            $t->foreignId('dihapus_oleh')->nullable()->constrained('users')->restrictOnDelete();
            $t->timestamps();
            $t->softDeletes();
            $t->unique(['tahun', 'nomor_urut']);
        });

        Schema::create('catatan_backup', function (Blueprint $t) {
            $t->id();
            $t->enum('status', ['berjalan', 'berhasil', 'gagal']);
            $t->boolean('otomatis')->default(false);
            $t->string('berkas', 500)->nullable();
            $t->unsignedBigInteger('ukuran')->nullable();
            $t->text('pesan')->nullable();
            $t->dateTime('mulai')->index();
            $t->dateTime('selesai')->nullable();
        });

        $unit = [
            ['Bidang Layanan Kepemudaan', 'Pemuda'],
            ['Bidang Pembudayaan Olahraga', 'PO'],
            ['Bidang Peningkatan Prestasi Olahraga', 'PPO'],
            ['Bidang Sarana Prasarana dan Kemitraan', 'Sarpras'],
            ['Sub Bagian Keuangan', 'Keuangan'],
            ['Sub Bagian Penyusunan Program', 'Program'],
        ];
        foreach ($unit as $i => [$nama, $singkat]) {
            DB::table('units')->insert([
                'nama' => $nama, 'singkat' => $singkat, 'urutan' => $i + 1,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        foreach (['catatan_backup', 'surat_keluar', 'riwayat_surat', 'surat_masuk', 'penghitung_nomor', 'units', 'pengaturan', 'users'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
