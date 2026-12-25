<?php

namespace App\Services\Baca;

use Symfony\Component\Process\Process;

/**
 * Mengubah scan menjadi baris-baris kata beserta letaknya. Semuanya berjalan di komputer ini.
 * Nama file dari petugas tidak pernah dipakai: file di folder kerja selalu bernama tetap.
 */
class PembacaScan
{
    private const LEBAR = 2480;

    /** @param \Closure(): bool $batal */
    public function __construct(private string $folder, private float $batasWaktu, private \Closure $batal) {}

    /** @return array{isian: array, cara: string} */
    public function baca(PengenalSurat $pengenal): array
    {
        $file = glob($this->folder.'/sumber.*')[0] ?? throw new HentiBaca('rusak');
        $pdf = str_ends_with($file, '.pdf');
        $isian = [];
        $cara = 'teks';
        $terbaca = false;

        for ($hal = 1; $hal <= 2; $hal++) {
            $bacaan = [$pdf ? $this->teksPdf($file, $hal) : []];
            if (! self::layak($bacaan[0])) {
                $gambar = $this->folder."/hal-$hal.png";
                if ($pdf) {
                    if (! $this->gambarPdf($hal)) {
                        break;
                    }
                } else {
                    $gambar = $file;
                }
                $cara = 'ocr';
                $bacaan = $this->ocr($gambar, $hal);
            }
            $terbaca = $terbaca || array_filter($bacaan, [self::class, 'layak']);
            foreach (self::sepakat(array_map([$pengenal, 'kenali'], $bacaan)) as $kunci => $x) {
                // Halaman kedua hanya melengkapi, dan nomor atau perihal dari sana perlu diperiksa.
                $isian[$kunci] ??= $hal === 1 ? $x : ['nilai' => $x['nilai'], 'yakin' => $x['yakin'] && $kunci === 'tanggal_surat'];
            }
            if (! $pdf || isset($isian['nomor_surat'], $isian['tanggal_surat'], $isian['perihal'])) {
                break;
            }
        }
        if (! $terbaca && ! $isian) {
            throw new HentiBaca('kosong');
        }

        return compact('isian', 'cara');
    }

    /** Seluruh tulisan di scan untuk pencarian. Bila waktunya habis, halaman yang sudah terbaca tetap dipakai. */
    public function bacaTeks(int $maksHalaman): string
    {
        $file = glob($this->folder.'/sumber.*')[0] ?? throw new HentiBaca('rusak');
        $pdf = str_ends_with($file, '.pdf');
        $teks = [];
        try {
            for ($hal = 1; $hal <= ($pdf ? $maksHalaman : 1); $hal++) {
                $bacaan = [$pdf ? $this->teksPdf($file, $hal) : []];
                if (! self::layak($bacaan[0])) {
                    if ($pdf && ! $this->gambarPdf($hal)) {
                        break;
                    }
                    // Kedua hasil disimpan: kata yang terlewat di satu cara sering terbaca di cara lain.
                    $bacaan = array_reverse($this->ocr($pdf ? $this->folder."/hal-$hal.png" : $file, $hal));
                }
                foreach ($bacaan as $baris) {
                    $teks[] = implode(' ', array_map(fn ($b) => implode(' ', array_column($b['kata'], 't')), $baris));
                }
            }
        } catch (HentiBaca $e) {
            if ($e->getMessage() !== 'waktu' || ! $teks) {
                throw $e;
            }
        }

        return trim(preg_replace('/\s+/u', ' ', implode(' ', $teks)));
    }

    /**
     * Gambar dibaca dua kali dengan cara berbeda. Hanya hasil yang sama yang boleh dianggap yakin;
     * bila berbeda, dipilih yang hurufnya paling jelas dan ditandai perlu diperiksa.
     */
    public static function sepakat(array $hasil): array
    {
        if (count($hasil) === 1) {
            return $hasil[0];
        }
        $gabung = [];
        foreach (['pengirim', 'nomor_surat', 'tanggal_surat', 'perihal', 'sifat'] as $k) {
            $ada = array_values(array_filter(array_column($hasil, $k)));
            if (! $ada) {
                continue;
            }
            usort($ada, fn ($a, $b) => $b['mutu'] <=> $a['mutu']);
            $sama = count($ada) === count($hasil) && count(array_unique(array_column($ada, 'nilai'))) === 1;
            $gabung[$k] = ['yakin' => $sama && $ada[0]['yakin']] + $ada[0];
        }

        return $gabung;
    }

    public static function tesseract(): ?string
    {
        return self::ada(config('sporta.tesseract'), 'C:/Program Files/Tesseract-OCR/tesseract.exe', getenv('LOCALAPPDATA').'/Programs/Tesseract-OCR/tesseract.exe');
    }

    public static function siap(): bool
    {
        return self::tesseract() && is_file(config('sporta.tessdata').'/ind.traineddata');
    }

    private static function pdftotext(): ?string
    {
        return self::ada(config('sporta.pdftotext'), 'C:/laragon/bin/git/mingw64/bin/pdftotext.exe', 'D:/laragon/bin/git/mingw64/bin/pdftotext.exe', 'C:/Program Files/Git/mingw64/bin/pdftotext.exe');
    }

    private static function ada(?string ...$daftar): ?string
    {
        foreach (array_filter($daftar) as $f) {
            if (is_file($f)) {
                return $f;
            }
        }

        return null;
    }

    /** Teks dianggap layak bila mengandung cukup huruf dan kata umum bahasa Indonesia. */
    private static function layak(array $baris): bool
    {
        $teks = implode(' ', array_map(fn ($b) => implode(' ', array_column($b['kata'], 't')), $baris));
        $rapat = preg_replace('/\s+/u', '', $teks);
        if (mb_strlen($rapat) < 40 || preg_match_all('/[\p{L}\p{N}]/u', $rapat) < 0.7 * mb_strlen($rapat)) {
            return false;
        }

        return preg_match_all('/\b(dan|yang|di|untuk|dengan|kepada|nomor|hal|perihal|surat|pada|ini|dari|tanggal|hormat|kota|dinas|kepala|atas|dalam)\b/iu', $teks) >= 3;
    }

    private function teksPdf(string $file, int $hal): array
    {
        if (! $alat = self::pdftotext()) {
            return [];
        }
        try {
            $teks = $this->jalankan([$alat, '-q', '-layout', '-enc', 'UTF-8', '-f', (string) $hal, '-l', (string) $hal, $file, '-']);
        } catch (HentiBaca $e) {
            if ($e->getMessage() !== 'rusak') {
                throw $e;
            }

            return [];
        }
        $teks = mb_scrub(str_replace(["\f", "\u{00A0}"], ['', ' '], $teks), 'UTF-8');
        $lebar = max(80, ...array_map('mb_strlen', explode("\n", $teks)));
        $hasil = [];
        foreach (explode("\n", $teks) as $y => $isi) {
            $kata = [];
            $x = 0;
            foreach (preg_split('/( +)/', rtrim($isi), -1, PREG_SPLIT_DELIM_CAPTURE) as $p) {
                $n = mb_strlen($p);
                if (trim($p) !== '') {
                    $kata[] = ['x' => $x * 100 / $lebar, 'x2' => ($x + $n) * 100 / $lebar, 't' => trim($p), 'c' => 100.0];
                }
                $x += $n;
            }
            if ($kata) {
                $hasil[] = ['y' => $y, 'celah' => 2.5 * 100 / $lebar, 'kata' => $kata];
            }
        }

        return $hasil;
    }

    /** Memakai pembaca PDF bawaan Windows. Mengembalikan false bila halamannya tidak ada. */
    private function gambarPdf(int $hal): bool
    {
        $this->jalankan(['powershell', '-NoProfile', '-NonInteractive', '-ExecutionPolicy', 'Bypass', '-File', base_path('skrip/pdf-ke-gambar.ps1'),
            '-Folder', str_replace('/', '\\', $this->folder), '-Halaman', (string) $hal]);

        return is_file($this->folder."/hal-$hal.png");
    }

    private function ocr(string $gambar, int $hal): array
    {
        if (! self::siap()) {
            throw new HentiBaca('alat');
        }
        $siap = $this->folder."/siap-$hal.png";
        [$lebar] = $this->perjelas($gambar, $siap);
        $perintah = fn (string $cara) => $this->perintahTesseract($siap, ['-l', 'ind', '--psm', $cara, '-c', 'tessedit_create_tsv=1']);

        return array_map(fn ($tsv) => self::barisTsv($tsv, $lebar), $this->jalankanBersama([$perintah('11'), $perintah('6')]));
    }

    private function perintahTesseract(string $gambar, array $opsi): array
    {
        return [self::tesseract(), $gambar, 'stdout', '--tessdata-dir', config('sporta.tessdata'), '--dpi', '300', ...$opsi];
    }

    /** Salinan kerja yang tegak, lurus, dan jelas. File asli tidak disentuh. @return array{0: int} */
    private function perjelas(string $asal, string $tujuan): array
    {
        [$w, $h, $tipe] = @getimagesize($asal) ?: throw new HentiBaca('rusak');
        if ($w * $h > 80_000_000) {
            throw new HentiBaca('rusak');
        }
        ini_set('memory_limit', '1024M');
        $im = ($tipe === IMAGETYPE_PNG ? @imagecreatefrompng($asal) : @imagecreatefromjpeg($asal)) ?: throw new HentiBaca('rusak');
        // Kertas putih di belakang gambar tembus pandang, sekaligus menyamakan ukuran huruf.
        $skala = min(3, self::LEBAR / min($w, $h));
        [$bw, $bh] = [(int) round($w * $skala), (int) round($h * $skala)];
        $kertas = imagecreatetruecolor($bw, $bh);
        imagefill($kertas, 0, 0, imagecolorallocate($kertas, 255, 255, 255));
        imagecopyresampled($kertas, $im, 0, 0, 0, 0, $bw, $bh, $w, $h);
        imagedestroy($im);
        imagefilter($kertas, IMG_FILTER_GRAYSCALE);
        $this->kontras($kertas);

        imagepng($kertas, $tujuan, 1);
        if ($putar = $this->arah($tujuan)) {
            $kertas = $this->putar($kertas, $putar);
        }
        $miring = $this->kemiringan($kertas);
        if (abs($miring) >= 0.2) {
            $kertas = $this->putar($kertas, $miring);
        }
        if ($putar || abs($miring) >= 0.2) {
            imagepng($kertas, $tujuan, 1);
        }
        $lebar = imagesx($kertas);
        imagedestroy($kertas);

        return [$lebar];
    }

    private function putar(\GdImage $im, float $derajat): \GdImage
    {
        $baru = imagerotate($im, $derajat, imagecolorallocate($im, 255, 255, 255));
        imagedestroy($im);

        return $baru;
    }

    /** Tinta pudar dan kertas abu-abu ditarik kembali ke hitam dan putih. */
    private function kontras(\GdImage $im): void
    {
        $kecil = imagescale($im, 300);
        $nilai = [];
        for ($y = 0, $h = imagesy($kecil); $y < $h; $y++) {
            for ($x = 0; $x < 300; $x++) {
                $nilai[] = imagecolorat($kecil, $x, $y) & 0xFF;
            }
        }
        imagedestroy($kecil);
        sort($nilai);
        $gelap = $nilai[(int) (0.01 * count($nilai))];
        $terang = $nilai[(int) (0.6 * count($nilai))];
        if ($terang - $gelap < 15 || ($gelap < 90 && $terang > 235)) {
            return;
        }
        imagefilter($im, IMG_FILTER_BRIGHTNESS, (int) (128 - ($gelap + $terang) / 2));
        // Rumus GD: hasil = 128 + (n - 128) * ((100 - k) / 100)^2
        imagefilter($im, IMG_FILTER_CONTRAST, (int) (100 - 100 * sqrt(min(4, 235 / ($terang - $gelap)))));
    }

    /** Sudut putar (berlawanan jarum jam) supaya halaman tegak. */
    private function arah(string $gambar): int
    {
        try {
            $osd = $this->jalankan($this->perintahTesseract($gambar, ['-l', 'osd', '--psm', '0']));
        } catch (HentiBaca $e) {
            if ($e->getMessage() !== 'rusak') {
                throw $e;
            }

            return 0; // Tulisan terlalu sedikit untuk menebak arah.
        }
        preg_match('/Rotate: (\d+)/', $osd, $r);
        preg_match('/Orientation confidence: ([\d.]+)/', $osd, $c);

        return (float) ($c[1] ?? 0) >= 1.5 ? (360 - (int) ($r[1] ?? 0)) % 360 : 0;
    }

    /** Mencari sudut yang membuat baris tulisan paling rapat mendatar. */
    private function kemiringan(\GdImage $im): float
    {
        $kecil = imagescale($im, 800);
        $titik = [];
        $h = imagesy($kecil);
        for ($y = 0; $y < $h; $y++) {
            for ($x = 0; $x < 800; $x++) {
                if ((imagecolorat($kecil, $x, $y) & 0xFF) < 140) {
                    $titik[] = [$x - 400, $y];
                }
            }
        }
        imagedestroy($kecil);
        if (count($titik) < 300) {
            return 0;
        }
        if (count($titik) > 30000) {
            $titik = array_values(array_filter($titik, fn ($i) => $i % (int) ceil(count($titik) / 30000) === 0, ARRAY_FILTER_USE_KEY));
        }
        $nilai = function (float $sudut) use ($titik): float {
            $t = tan(deg2rad($sudut));
            $baris = [];
            foreach ($titik as [$x, $y]) {
                $k = (int) round($y - $x * $t);
                $baris[$k] = ($baris[$k] ?? 0) + 1;
            }

            return array_sum(array_map(fn ($n) => $n * $n, $baris));
        };
        $terbaik = 0.0;
        foreach ([[10, 0.5], [0.4, 0.1]] as [$rentang, $langkah]) {
            $pusat = $terbaik;
            $puncak = -1;
            for ($s = $pusat - $rentang; $s <= $pusat + $rentang + 0.001; $s += $langkah) {
                if (($n = $nilai($s)) > $puncak) {
                    [$puncak, $terbaik] = [$n, $s];
                }
            }
        }

        return round($terbaik, 2);
    }

    /** Kata Tesseract disusun menjadi baris menurut tingginya, lintas kolom. */
    public static function barisTsv(string $tsv, int $lebar): array
    {
        $kata = [];
        foreach (explode("\n", $tsv) as $b) {
            $k = explode("\t", rtrim($b, "\r"));
            if (count($k) < 12 || $k[0] !== '5' || trim($k[11]) === '') {
                continue;
            }
            // Bintik dibuang, tetapi kata yang sulit dibaca disimpan supaya isiannya tidak dikira lengkap.
            if ((float) $k[10] < 40 && preg_match_all('/[\p{L}\p{N}]/u', $k[11]) < 2 || preg_match('/^[|~_.,\'"`‘’“”*°-]+$/u', trim($k[11])) && trim($k[11]) !== '-') {
                continue;
            }
            $kata["$k[2]-$k[3]-$k[4]"][] = ['l' => (int) $k[6], 'y' => $k[7] + $k[9] / 2, 'w' => (int) $k[8], 'h' => (int) $k[9], 't' => trim(mb_scrub($k[11], 'UTF-8')), 'c' => (float) $k[10]];
        }
        if (! $kata) {
            return [];
        }
        $tengah = function (array $n) {
            sort($n);

            return $n[intdiv(count($n), 2)];
        };
        $h = max(8, $tengah(array_column(array_merge(...array_values($kata)), 'h')));
        // Potongan baris dari Tesseract digabung bila sama tinggi, supaya kolom kiri dan kanan sebaris.
        $potongan = array_map(fn ($k) => ['y' => $tengah(array_column($k, 'y')), 'kata' => $k], array_values($kata));
        usort($potongan, fn ($a, $b) => $a['y'] <=> $b['y']);
        $baris = [];
        foreach ($potongan as $p) {
            $i = count($baris) - 1;
            if ($i < 0 || 0.7 * $h < $p['y'] - $baris[$i]['y']) {
                $baris[] = ['y' => $p['y'], 'kata' => []];
                $i++;
            }
            array_push($baris[$i]['kata'], ...$p['kata']);
        }

        return array_map(function ($b) use ($lebar, $h) {
            usort($b['kata'], fn ($a, $c) => $a['l'] <=> $c['l']);

            return ['y' => $b['y'] / $h, 'celah' => 2.2 * $h * 100 / $lebar, 'kata' => array_map(fn ($k) => [
                'x' => $k['l'] * 100 / $lebar, 'x2' => ($k['l'] + $k['w']) * 100 / $lebar, 't' => $k['t'], 'c' => $k['c']], $b['kata'])];
        }, $baris);
    }

    /** Perintah dikirim sebagai daftar, tidak pernah dirangkai menjadi satu kalimat perintah. */
    private function jalankan(array $perintah): string
    {
        return $this->jalankanBersama([$perintah])[0];
    }

    /** @return string[] */
    private function jalankanBersama(array $daftar): array
    {
        $proses = array_map(function ($perintah) {
            $p = new Process($perintah, $this->folder, ['OMP_THREAD_LIMIT' => '2'], null, null);
            $p->start();

            return $p;
        }, $daftar);
        while (array_filter($proses, fn ($p) => $p->isRunning())) {
            if (microtime(true) > $this->batasWaktu || ($this->batal)()) {
                array_map(fn ($p) => $p->stop(0), $proses);
                throw new HentiBaca(microtime(true) > $this->batasWaktu ? 'waktu' : 'batal');
            }
            usleep(50_000);
        }

        return array_map(fn ($p) => $p->isSuccessful() ? $p->getOutput() : throw new HentiBaca('rusak'), $proses);
    }
}
