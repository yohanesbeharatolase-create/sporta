<?php

namespace App\Console\Commands;

use App\Services\PengindeksScan;
use Illuminate\Console\Command;

class IndeksScan extends Command
{
    protected $signature = 'sporta:indeks-scan';

    protected $description = 'Membaca isi pindaian yang belum terbaca supaya ikut dicari';

    public function handle(): int
    {
        $this->info(PengindeksScan::kerjakan().' pindaian terbaca, '.PengindeksScan::sisa().' tersisa.');

        return self::SUCCESS;
    }
}
