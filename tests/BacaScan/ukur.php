<?php

// Mengukur ketepatan. Pakai: php tests/BacaScan/ukur.php <folder contoh> <setel|uji> <bagian 0-2>
chdir(dirname(__DIR__, 2));
require 'vendor/autoload.php';
(require 'bootstrap/app.php')->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use App\Services\Baca\HentiBaca;
use App\Services\Baca\PembacaScan;
use App\Services\Baca\PengenalSurat;

$rapi = fn (string $k, ?string $v) => $v === null ? null : ($k === 'pengirim' || $k === 'perihal' ? mb_strtolower(preg_replace('/\s+/', ' ', $v)) : $v);
$jumlah = [];
$no = 0;
foreach (require __DIR__.'/contoh.php' as $nama => $c) {
    if ($c['kelompok'] !== $argv[2] || $no++ % 3 !== (int) ($argv[3] ?? 0)) {
        continue;
    }
    $asal = glob("$argv[1]/$nama.*")[0];
    $kerja = storage_path('framework/testing/ukur-'.uniqid());
    mkdir($kerja, 0777, true);
    copy($asal, "$kerja/sumber.".pathinfo($asal, PATHINFO_EXTENSION));
    $t = microtime(true);
    try {
        $h = (new PembacaScan($kerja, $t + 60, fn () => false))->baca(new PengenalSurat([], Illuminate\Support\Carbon::parse('2026-12-24')));
    } catch (HentiBaca $e) {
        $h = ['isian' => [], 'cara' => 'gagal:'.$e->getMessage()];
    }
    printf('%-28s %-5s %4.1f dtk ', $nama, $h['cara'], microtime(true) - $t);
    foreach (['pengirim', 'nomor_surat', 'tanggal_surat', 'perihal', 'sifat'] as $k) {
        $harap = $rapi($k, $c['harap'][$k] ?? null);
        $x = $h['isian'][$k] ?? null;
        $dapat = $rapi($k, $x['nilai'] ?? null);
        $nilai = match (true) {
            $harap === null && $dapat === null => 'kosong-benar',
            $dapat === null => 'TERLEWAT',
            $harap === $dapat => $x['yakin'] ? 'benar' : 'benar-kuning',
            default => $x['yakin'] ? 'SALAH-HIJAU' : 'salah-kuning',
        };
        $jumlah[$k][$nilai] = ($jumlah[$k][$nilai] ?? 0) + 1;
        echo " $k=$nilai";
        if (! str_contains($nilai, 'benar')) {
            echo '['.($x['nilai'] ?? '').']';
        }
    }
    echo "\n";
    if (! in_array('--simpan', $argv)) {
        array_map('unlink', glob("$kerja/*")) && rmdir($kerja);
    }
}
foreach ($jumlah as $k => $n) {
    foreach ($n as $x => $j) {
        echo "#$k $x $j\n";
    }
}
