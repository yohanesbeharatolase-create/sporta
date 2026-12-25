<?php

namespace App\Services;

use App\Models\Pengaturan;
use App\Models\SuratKeluar;
use App\Models\SuratMasuk;
use Barryvdh\DomPDF\Facade\Pdf;
use Barryvdh\DomPDF\PDF as DokumenPdf;
use Illuminate\Support\Collection;

class Cetak
{
    /** Bila isinya panjang, ruang tulis tangan dan huruf isian mengecil bertahap sampai muat satu halaman. */
    public static function disposisi(SuratMasuk $surat): DokumenPdf
    {
        foreach ([[13, 118], [12, 100], [11, 85], [9.5, 75], [8, 70], [7, 60]] as [$huruf, $ruang]) {
            $pdf = self::buat('pdf.disposisi', [
                'surat' => $surat, 'huruf' => $huruf, 'ruang' => $ruang,
            ]);
            $pdf->render();
            if (self::halaman($pdf) === 1) {
                break;
            }
        }

        return $pdf;
    }

    /** @param Collection<int, SuratMasuk> $daftar */
    public static function tandaTerima(Collection $daftar): DokumenPdf
    {
        return self::buat('pdf.tanda-terima', ['perUnit' => $daftar->sortBy(['tahun', 'nomor_urut'])->groupBy('unit_id')]);
    }

    public static function tandaTerimaKeluar(SuratKeluar $surat): DokumenPdf
    {
        return self::buat('pdf.tanda-terima-keluar', ['surat' => $surat]);
    }

    public static function agenda(Collection $daftar, string $periode): DokumenPdf
    {
        return self::bukuAgenda('pdf.agenda', $daftar, $periode);
    }

    public static function agendaKeluar(Collection $daftar, string $periode): DokumenPdf
    {
        return self::bukuAgenda('pdf.agenda-keluar', $daftar, $periode);
    }

    private static function bukuAgenda(string $view, Collection $daftar, string $periode): DokumenPdf
    {
        $pdf = self::buat($view, compact('daftar', 'periode'), 'landscape');
        $pdf->render();
        $pdf->getDomPDF()->getCanvas()->page_text(740, 565, 'Halaman {PAGE_NUM} dari {PAGE_COUNT}', null, 8, [0.12, 0.10, 0.09]);

        return $pdf;
    }

    public static function halaman(DokumenPdf $pdf): int
    {
        return $pdf->getDomPDF()->getCanvas()->get_page_count();
    }

    private static function buat(string $view, array $data, string $arah = 'portrait'): DokumenPdf
    {
        ini_set('memory_limit', '1536M');
        set_time_limit(0);

        return Pdf::loadView($view, $data + ['p' => Pengaturan::semua(), 'logo' => self::logo(), 'ukuranLogo' => self::ukuranLogo()])
            ->setPaper('a4', $arah)
            ->setOption(['isRemoteEnabled' => false, 'isPhpEnabled' => false, 'defaultFont' => 'Helvetica']);
    }

    /** Muat dalam 22 x 19 mm dengan perbandingan asli. */
    private static function ukuranLogo(): string
    {
        $path = Aset::logo();
        [$l, $t] = ($path ? @getimagesize($path) : null) ?: [1, 1];
        $skala = min(22 / $l, 19 / $t);

        return sprintf('width:%.2Fmm; height:%.2Fmm', $l * $skala, $t * $skala);
    }

    private static function logo(): string
    {
        $path = Aset::logo() ?? resource_path('gambar/amplop.svg');
        $tipe = ['svg' => 'image/svg+xml', 'png' => 'image/png', 'jpg' => 'image/jpeg'][pathinfo($path, PATHINFO_EXTENSION)] ?? 'image/png';

        return "data:$tipe;base64,".base64_encode(self::diAtasPutih($path) ?? file_get_contents($path));
    }

    /** PNG transparan ditempel ke putih kertas. Hasil cetaknya sama, tetapi PDF jadi jauh lebih cepat dibuat. */
    private static function diAtasPutih(string $path): ?string
    {
        $gbr = pathinfo($path, PATHINFO_EXTENSION) === 'png' ? @imagecreatefrompng($path) : false;
        if (! $gbr) {
            return null;
        }
        [$l, $t] = [imagesx($gbr), imagesy($gbr)];
        $putih = imagecreatetruecolor($l, $t);
        imagefill($putih, 0, 0, 0xFFFFFF);
        imagecopy($putih, $gbr, 0, 0, 0, 0, $l, $t);
        ob_start();
        imagepng($putih);

        return ob_get_clean();
    }
}
