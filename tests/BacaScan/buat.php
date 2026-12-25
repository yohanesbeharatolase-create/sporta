<?php

// Membuat file surat contoh. Pakai: php tests/BacaScan/buat.php <folder> [nama]
require_once __DIR__.'/../../vendor/autoload.php';

function buat_contoh(string $folder, string $nama, array $c): string
{
    @mkdir($folder, 0777, true);
    $html = '<html><head><meta charset="utf-8"><style>@page{margin:18mm 20mm} body{font-family:'.(($c['huruf'] ?? '') === 'serif' ? 'Times-Roman' : 'Helvetica').';font-size:11.5pt;line-height:1.25} table{border-collapse:collapse}</style></head><body>'
        .implode('<div style="page-break-after:always"></div>', $c['halaman']).'</body></html>';
    $pdf = new Dompdf\Dompdf(['isRemoteEnabled' => false]);
    $pdf->loadHtml($html);
    $pdf->setPaper('a4');
    $pdf->render();
    if ($c['jenis'] === 'teks') {
        file_put_contents("$folder/$nama.pdf", $pdf->output());

        return "$folder/$nama.pdf";
    }
    $kerja = "$folder/kerja-$nama";
    @mkdir($kerja);
    file_put_contents("$kerja/sumber.pdf", $pdf->output());
    mt_srand(crc32($nama));
    $gambar = [];
    foreach (array_keys($c['halaman']) as $i) {
        $p = new Symfony\Component\Process\Process(['powershell', '-NoProfile', '-ExecutionPolicy', 'Bypass', '-File', dirname(__DIR__, 2).'\skrip\pdf-ke-gambar.ps1', '-Folder', str_replace('/', '\\', realpath($kerja)), '-Halaman', (string) ($i + 1)]);
        $p->mustRun();
        $im = imagecreatefrompng("$kerja/hal-".($i + 1).'.png');
        $im = imagescale($im, (int) round(8.27 * ($c['dpi'] ?? 200)));
        if (! empty($c['putar'])) {
            $im = imagerotate($im, $c['putar'], imagecolorallocate($im, 255, 255, 255));
        }
        for ($k = 0; $k < ($c['buram'] ?? 0); $k++) {
            imagefilter($im, IMG_FILTER_GAUSSIAN_BLUR);
        }
        if (! empty($c['pudar'])) {
            imagefilter($im, IMG_FILTER_CONTRAST, 45);
            imagefilter($im, IMG_FILTER_BRIGHTNESS, 25);
        }
        // Bintik kotoran khas mesin scan
        for ($k = 0; $k < 900; $k++) {
            $a = mt_rand(60, 200);
            imagesetpixel($im, mt_rand(0, imagesx($im) - 1), mt_rand(0, imagesy($im) - 1), imagecolorallocate($im, $a, $a, $a));
        }
        imagejpeg($im, $gambar[] = "$kerja/$i.jpg", 72);
    }
    if ($c['jenis'] === 'foto') {
        copy($gambar[0], $hasil = "$folder/$nama.jpg");
    } else {
        $pdf = new Dompdf\Dompdf(['isRemoteEnabled' => false]);
        $pdf->loadHtml('<style>@page{margin:0} body{margin:0} img{display:block;width:210mm;height:296mm}</style>'.implode('', array_map(fn ($g) => '<img src="data:image/jpeg;base64,'.base64_encode(file_get_contents($g)).'">', $gambar)));
        $pdf->setPaper('a4');
        $pdf->render();
        file_put_contents($hasil = "$folder/$nama.pdf", $pdf->output());
    }
    array_map('unlink', glob("$kerja/*"));
    rmdir($kerja);

    return $hasil;
}

$argv = $_SERVER['argv'] ?? [];
if (realpath($argv[0] ?? '') === __FILE__) {
    foreach (require __DIR__.'/contoh.php' as $nama => $c) {
        if (! isset($argv[2]) || $argv[2] === $nama) {
            echo buat_contoh($argv[1], $nama, $c), "\n";
        }
    }
}
