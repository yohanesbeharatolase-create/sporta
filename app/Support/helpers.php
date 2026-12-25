<?php

use Illuminate\Support\Carbon;

if (! function_exists('once_per_request')) {
    /** Simpan hasil selama satu permintaan saja. */
    function once_per_request(string $nama, callable $isi): mixed
    {
        if (! app()->bound("sekali.$nama")) {
            app()->instance("sekali.$nama", $isi());
        }

        return app("sekali.$nama");
    }
}

if (! function_exists('tgl')) {
    function tgl(mixed $t, string $kosong = '-'): string
    {
        return $t ? Carbon::parse($t)->format('d/m/Y') : $kosong;
    }
}

if (! function_exists('tgl_jam')) {
    function tgl_jam(mixed $t, string $kosong = '-'): string
    {
        return $t ? Carbon::parse($t)->format('d/m/Y H:i') : $kosong;
    }
}

if (! function_exists('ukuran_berkas')) {
    function ukuran_berkas(int|float|null $byte): string
    {
        $satuan = ['B', 'KB', 'MB', 'GB', 'TB'];
        $n = (float) $byte;
        for ($i = 0; $n >= 1024 && $i < 4; $i++) {
            $n /= 1024;
        }

        return number_format($n, $i > 1 ? 1 : 0, ',', '.').' '.$satuan[$i];
    }
}

if (! function_exists('ekor_berkas')) {
    /** Baca 200 byte terakhir sebuah file. */
    function ekor_berkas(string $path): string
    {
        return (string) file_get_contents($path, false, null, max(0, filesize($path) - 200));
    }
}

if (! function_exists('id_isian')) {
    /** Id isian yang berbeda di setiap form: satu halaman memuat beberapa form dengan nama isian yang sama. */
    function id_isian(string $nama): string
    {
        $form = app('livewire')->current();

        return ($form ? $form->getName().'-' : '').$nama;
    }
}

if (! function_exists('uraian_isian')) {
    /** Isi aria-describedby: bantuan dan pesan kesalahan ikut dibacakan bersama isiannya. */
    function uraian_isian(string $id, ?string $bantuan, bool $galat, string ...$lain): ?string
    {
        return implode(' ', [...($galat ? ["$id-galat"] : []), ...($bantuan ? ["$id-bantuan"] : []), ...$lain]) ?: null;
    }
}

if (! function_exists('teks_riwayat')) {
    /** Riwayat lama tidak diubah di basis data; istilah lamanya hanya ditampilkan dengan istilah yang sekarang. */
    function teks_riwayat(?string $teks): string
    {
        return strtr((string) $teks, [
            'Dibawa ke lantai 2' => 'Diajukan ke pimpinan', 'Tidak ACC' => 'Tidak disetujui', 'ACC untuk ' => 'Disetujui untuk ',
            'ACC, disimpan' => 'Disetujui, disimpan', 'Scan surat disusulkan' => 'Pindaian surat ditambahkan', 'Scan surat diganti' => 'Pindaian surat diganti',
        ]);
    }
}
