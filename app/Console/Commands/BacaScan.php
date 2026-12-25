<?php

namespace App\Console\Commands;

use App\Models\SuratMasuk;
use App\Services\Baca\PembacaanScan;
use Illuminate\Console\Command;

class BacaScan extends Command
{
    protected $signature = 'sporta:baca-scan {id}';

    protected $description = 'Membaca satu pindaian di latar belakang (dipanggil oleh formulir Catat Surat Baru)';

    protected $hidden = true;

    public function handle(): int
    {
        PembacaanScan::kerjakan((string) $this->argument('id'), SuratMasuk::toBase()->distinct()->limit(5000)->pluck('pengirim')->all());

        return self::SUCCESS;
    }
}
