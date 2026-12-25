<?php

namespace App\Console\Commands;

use App\Models\CatatanBackup;
use App\Services\Backup;
use Illuminate\Console\Command;

class BackupSporta extends Command
{
    protected $signature = 'sporta:backup {--catatan= : Dipakai aplikasi saat berjalan di latar}';

    protected $description = 'Mencadangkan basis data dan semua pindaian ke satu berkas ZIP';

    public function handle(): int
    {
        $c = Backup::jalankan(catatan: CatatanBackup::find($this->option('catatan')));
        $c->status === 'berhasil'
            ? $this->info("Pencadangan berhasil: {$c->berkas} (".ukuran_berkas($c->ukuran).')')
            : $this->error("Pencadangan gagal: {$c->pesan}");

        return $c->status === 'berhasil' ? self::SUCCESS : self::FAILURE;
    }
}
