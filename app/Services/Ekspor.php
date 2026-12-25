<?php

namespace App\Services;

use App\Enums\Sifat;
use App\Models\SuratKeluar;
use App\Models\SuratMasuk;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use ZipArchive;

class Ekspor
{
    public const KOLOM_MASUK = ['Nomor Urut', 'Pengirim', 'Tanggal Surat', 'Nomor Surat', 'Perihal', 'Tanggal Masuk Surat', 'Disposisi', 'Penerima'];

    public const KOLOM_KELUAR = ['Nomor Urut', 'Nomor Surat', 'Tanggal Surat', 'Tujuan', 'Perihal', 'Penandatangan', 'Sifat', 'Unit Pembuat', 'Membalas Surat Masuk', 'Tanggal Kirim', 'Penerima', 'Tanggal Diterima'];

    public static function excelMasuk(iterable $daftar): string
    {
        return self::tulisMasuk($daftar, fn (SuratMasuk $s) => Berkas::ada($s->scan_surat)
            ? rtrim(config('app.url'), '/').route('scan.masuk', [$s->id, 'surat'], false) : null);
    }

    /** ZIP berisi Excel dan folder scan dengan tautan relatif. */
    public static function zipMasuk(iterable $daftar, bool $sertakanRahasia): string
    {
        $isi = [];
        $excel = self::tulisMasuk($daftar, function (SuratMasuk $s) use (&$isi, $sertakanRahasia) {
            if (! Berkas::ada($s->scan_surat) || ($s->sifat === Sifat::Rahasia && ! $sertakanRahasia)) {
                return null;
            }
            $nama = sprintf('scan/%d-%05d.%s', $s->tahun, $s->nomor_urut, pathinfo($s->scan_surat, PATHINFO_EXTENSION));
            $isi[$nama] = Berkas::path($s->scan_surat);

            return $nama;
        });

        $path = self::sementara('zip');
        $zip = new ZipArchive;
        $zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        $zip->addFile($excel, 'Surat Masuk SPORTA.xlsx');
        $zip->addFromString('BACA DAHULU.txt', "Ekstrak (Extract All) seluruh ZIP ini terlebih dahulu.\r\nSetelah itu buka \"Surat Masuk SPORTA.xlsx\" dari folder hasil ekstrak.\r\nJangan memisahkan Excel dari folder \"scan\", supaya tautan pada Nomor Urut tetap berfungsi.\r\n");
        $zip->addEmptyDir('scan');
        foreach ($isi as $nama => $asal) {
            $zip->addFile($asal, $nama);
            $zip->setCompressionName($nama, ZipArchive::CM_STORE);
        }
        $berhasil = $zip->close();
        File::delete($excel);
        throw_unless($berhasil, new \RuntimeException('ZIP gagal dibuat.'));

        return $path;
    }

    public static function excelKeluar(iterable $daftar): string
    {
        return self::tulis('Surat Keluar', self::KOLOM_KELUAR, [12, 34, 15, 34, 55, 28, 12, 18, 20, 15, 26, 17], $daftar, fn (SuratKeluar $s) => [
            $s->nomor_urut, $s->nomor_surat, $s->tanggal_surat, $s->tampil('tujuan'), $s->tampil('perihal'), $s->penandatangan,
            $s->sifat->label(), $s->unit?->singkat, $s->membalas ? "{$s->membalas->nomor_urut}/{$s->membalas->tahun}" : null, $s->dikirim_pada, $s->tampil('penerima'), $s->tanggal_diterima,
        ], fn (SuratKeluar $s) => Berkas::ada($s->scan_surat)
            ? rtrim(config('app.url'), '/').route('scan.keluar', $s->id, false) : null);
    }

    private static function tulisMasuk(iterable $daftar, callable $tautan): string
    {
        return self::tulis('Surat Masuk', self::KOLOM_MASUK, [12, 32, 15, 28, 55, 21, 24, 26], $daftar, fn (SuratMasuk $s) => [
            $s->nomor_urut, $s->tampil('pengirim'), $s->tanggal_surat, $s->tampil('nomor_surat'), $s->tampil('perihal'), $s->tanggal_masuk, $s->disposisi(), $s->penerima,
        ], $tautan);
    }

    private static function tulis(string $judul, array $kolom, array $lebar, iterable $daftar, callable $baris, callable $tautan): string
    {
        ini_set('memory_limit', '1536M');
        set_time_limit(0);

        $buku = new Spreadsheet;
        $buku->getProperties()->setCreator('SPORTA')->setTitle($judul);
        $buku->getDefaultStyle()->getFont()->setName('Calibri')->setSize(11);
        $l = $buku->getActiveSheet()->setTitle($judul);
        $akhir = chr(64 + count($kolom));

        foreach ($kolom as $i => $nama) {
            $l->setCellValue([$i + 1, 1], $nama);
            $l->getColumnDimensionByColumn($i + 1)->setWidth($lebar[$i]);
        }

        $n = 1;
        $tanggal = [];
        foreach ($daftar as $s) {
            $n++;
            foreach ($baris($s) as $i => $nilai) {
                $sel = chr(65 + $i).$n;
                if ($nilai === null || $nilai === '') {
                    continue;
                }
                if ($nilai instanceof Carbon) {
                    $l->setCellValueExplicit($sel, Date::formattedPHPToExcel($nilai->year, $nilai->month, $nilai->day), DataType::TYPE_NUMERIC);
                    $tanggal[chr(65 + $i)] = true;
                } elseif ($i === 0) {
                    $l->setCellValueExplicit($sel, $nilai, DataType::TYPE_NUMERIC);
                } else {
                    // Selalu teks, jadi isi yang diawali = + - @ tidak pernah menjadi rumus.
                    $l->setCellValueExplicit($sel, (string) $nilai, DataType::TYPE_STRING);
                    if (preg_match('/^[=+\-@\t\r]/', (string) $nilai)) {
                        $l->getStyle($sel)->setQuotePrefix(true);
                    }
                }
            }
            if ($url = $tautan($s)) {
                $l->getCell("A$n")->getHyperlink()->setUrl($url)->setTooltip('Buka pindaian surat');
                $l->getStyle("A$n")->getFont()->setUnderline(true)->getColor()->setRGB('007A35');
            }
        }

        $l->getStyle("A1:$akhir$n")->applyFromArray([
            'alignment' => ['vertical' => Alignment::VERTICAL_TOP, 'wrapText' => true],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'C9D8CF']]],
        ]);
        $l->getStyle("A1:{$akhir}1")->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '064E2A']],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $l->getRowDimension(1)->setRowHeight(24);
        if ($n > 1) {
            $l->getStyle("A2:A$n")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            foreach (array_keys($tanggal) as $k) {
                $l->getStyle("{$k}2:$k$n")->getNumberFormat()->setFormatCode('dd/mm/yyyy');
            }
            $teks = chr(65 + array_search('Nomor Surat', $kolom, true));
            $l->getStyle("{$teks}2:$teks$n")->getNumberFormat()->setFormatCode('@');
        }
        $l->freezePane('A2');
        $l->setAutoFilter("A1:$akhir$n");
        $l->getPageSetup()->setOrientation(PageSetup::ORIENTATION_LANDSCAPE)->setPaperSize(PageSetup::PAPERSIZE_A4)->setFitToWidth(1)->setFitToHeight(0);
        $l->getPageSetup()->setRowsToRepeatAtTopByStartAndEnd(1, 1);
        $l->setSelectedCell('A1');

        $path = self::sementara('xlsx');
        $penulis = new Xlsx($buku);
        $penulis->setPreCalculateFormulas(false);
        $penulis->save($path);
        $buku->disconnectWorksheets();

        return $path;
    }

    private static function sementara(string $ekstensi): string
    {
        $folder = storage_path('app/sementara');
        File::ensureDirectoryExists($folder);
        // Bersihkan sisa ekspor yang batal diunduh.
        foreach (File::files($folder) as $f) {
            if (str_starts_with($f->getFilename(), 'ekspor-') && $f->getMTime() < time() - 86400) {
                File::delete($f->getPathname());
            }
        }

        return $folder.'/ekspor-'.Str::uuid().'.'.$ekstensi;
    }
}
