<?php

namespace App\Services\Baca;

/** Menyatukan foto atau scan per halaman menjadi satu PDF. Gambar aslinya tidak diubah. */
class GabungGambar
{
    private const SISI_MAKS = 3508; // A4 pada 300 dpi

    /** @param string[] $gambar alamat file JPG atau PNG, urut halaman */
    public static function pdf(array $gambar, string $tujuan): void
    {
        $f = fopen($tujuan, 'wb');
        $letak = [];
        $tulis = function (int $no, string $isi) use ($f, &$letak) {
            $letak[$no] = ftell($f);
            fwrite($f, "$no 0 obj\n$isi\nendobj\n");
        };
        fwrite($f, "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n");
        $tulis(1, '<</Type/Catalog/Pages 2 0 R>>');
        $anak = implode(' ', array_map(fn ($i) => (3 + $i * 3).' 0 R', array_keys(array_values($gambar))));
        $tulis(2, "<</Type/Pages/Kids[$anak]/Count ".count($gambar).'>>');
        foreach (array_values($gambar) as $i => $asal) {
            [$jpg, $w, $h] = self::jpeg($asal);
            $no = 3 + $i * 3;
            // Lebar atau tinggi A4, mengikuti arah gambarnya.
            $skala = $h >= $w ? min(595.28 / $w, 841.89 / $h) : min(841.89 / $w, 595.28 / $h);
            [$pw, $ph] = [sprintf('%.2F', $w * $skala), sprintf('%.2F', $h * $skala)];
            $isi = "q $pw 0 0 $ph 0 0 cm /G Do Q";
            $tulis($no, "<</Type/Page/Parent 2 0 R/MediaBox[0 0 $pw $ph]/Resources<</XObject<</G ".($no + 2).' 0 R>>>>/Contents '.($no + 1).' 0 R>>');
            $tulis($no + 1, '<</Length '.strlen($isi).">>\nstream\n$isi\nendstream");
            $tulis($no + 2, "<</Type/XObject/Subtype/Image/Width $w/Height $h/ColorSpace/DeviceRGB/BitsPerComponent 8/Filter/DCTDecode/Length ".strlen($jpg).">>\nstream\n$jpg\nendstream");
        }
        $awal = ftell($f);
        $n = count($letak) + 1;
        fwrite($f, "xref\n0 $n\n0000000000 65535 f \n");
        foreach ($letak as $l) {
            fwrite($f, sprintf("%010d 00000 n \n", $l));
        }
        fwrite($f, "trailer\n<</Size $n/Root 1 0 R>>\nstartxref\n$awal\n%%EOF\n");
        fclose($f);
    }

    /** @return array{0: string, 1: int, 2: int} isi JPEG tegak, lebar, tinggi */
    private static function jpeg(string $asal): array
    {
        $info = @getimagesize($asal);
        if (! $info || ! in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG], true) || $info[0] * $info[1] > 80_000_000) {
            throw new HentiBaca('rusak');
        }
        [$w, $h] = $info;
        // Foto HP sering disimpan miring dengan catatan arah; PDF tidak membaca catatan itu.
        $arah = $info[2] === IMAGETYPE_JPEG ? (int) ((@exif_read_data($asal) ?: [])['Orientation'] ?? 1) : 1;
        if ($info[2] === IMAGETYPE_JPEG && $arah <= 1 && ($info['channels'] ?? 0) === 3 && max($w, $h) <= self::SISI_MAKS) {
            return [file_get_contents($asal), $w, $h];
        }
        ini_set('memory_limit', '1024M');
        $im = ($info[2] === IMAGETYPE_PNG ? @imagecreatefrompng($asal) : @imagecreatefromjpeg($asal)) ?: throw new HentiBaca('rusak');
        $skala = min(1, self::SISI_MAKS / max($w, $h));
        [$bw, $bh] = [max(1, (int) round($w * $skala)), max(1, (int) round($h * $skala))];
        $kertas = imagecreatetruecolor($bw, $bh);
        imagefill($kertas, 0, 0, imagecolorallocate($kertas, 255, 255, 255));
        imagecopyresampled($kertas, $im, 0, 0, 0, 0, $bw, $bh, $w, $h);
        imagedestroy($im);
        if ($putar = [3 => 180, 6 => 270, 8 => 90][$arah] ?? 0) {
            $kertas = imagerotate($kertas, $putar, 0);
        }
        ob_start();
        imagejpeg($kertas, null, 85);
        $isi = ob_get_clean();
        $ukuran = [imagesx($kertas), imagesy($kertas)];
        imagedestroy($kertas);

        return [$isi, ...$ukuran];
    }
}
