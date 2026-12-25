<?php

namespace App\Services;

use App\Models\IsiScan;
use App\Models\Pengaturan;
use App\Services\Baca\HentiBaca;
use App\Services\Baca\PembacaScan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

/** Membaca tulisan di dalam scan supaya ikut dicari. Berjalan satu per satu di latar belakang, termasuk untuk scan lama. */
class PengindeksScan
{
    private const MAKS_COBA = 3;

    private const MAKS_HURUF = 500_000;

    public static function aktif(): bool
    {
        return Pengaturan::ambil('baca_scan') === '1';
    }

    public static function picu(): void
    {
        // Sekali per permintaan dan setelah semua suratnya tersimpan, supaya unggah folder tidak menyalakan puluhan proses.
        if (app()->runningInConsole() || app()->bound('sekali.picu-indeks') || ! self::aktif()) {
            return;
        }
        app()->instance('sekali.picu-indeks', true);
        app()->terminating(fn () => self::nyalakan());
    }

    private static function nyalakan(): void
    {
        $php = strtolower(basename(PHP_BINARY)) === 'php.exe' ? PHP_BINARY : PHP_BINDIR.'\\php.exe';
        // Prioritas rendah supaya petugas tidak merasakan komputernya melambat.
        pclose(popen(sprintf('start "" /B /LOW "%s" "%s" sporta:indeks-scan > NUL 2>&1', $php, base_path('artisan')), 'r'));
    }

    /** Untuk scan lama, hasil impor, dan scan yang terlewat karena komputer dimatikan. */
    public static function picuBerkala(): void
    {
        if (Cache::add('indeks-scan', 1, 3600) && self::sisa() > 0) {
            self::picu();
        }
    }

    /** Dijalankan oleh perintah sporta:indeks-scan. Hanya satu proses yang bekerja; yang lain langsung selesai. */
    public static function kerjakan(): int
    {
        $induk = config('sporta.folder_baca');
        File::ensureDirectoryExists($induk);
        $kunci = fopen($induk.'/indeks.kunci', 'c');
        if (! flock($kunci, LOCK_EX | LOCK_NB)) {
            return 0;
        }
        $jumlah = 0;
        $lewati = [];
        try {
            while (self::aktif() && $berkas = self::antrean()->whereNotIn('scan_surat', $lewati)->orderByDesc('scan_surat')->value('scan_surat')) {
                // Percobaan dicatat lebih dulu, supaya scan yang mematikan proses tidak diulang terus.
                $baris = IsiScan::firstOrCreate(['berkas' => $berkas]);
                $baris->increment('percobaan');
                try {
                    $baris->update(['teks' => self::baca($berkas)]);
                    $jumlah++;
                } catch (HentiBaca $e) {
                    if ($e->getMessage() === 'alat') {
                        $baris->decrement('percobaan'); // Dicoba lagi setelah Tesseract dipasang.
                    }
                    $lewati[] = $berkas;
                } catch (\Throwable $e) {
                    // Pesan kesalahan bisa memuat isi surat, jadi hanya letaknya yang dicatat.
                    logger()->error('Indeks pindaian gagal: '.get_class($e).' di '.basename($e->getFile()).':'.$e->getLine());
                    $lewati[] = $berkas;
                }
                app()->forgetInstance('sekali.pengaturan');
            }
        } finally {
            flock($kunci, LOCK_UN);
            fclose($kunci);
        }

        return $jumlah;
    }

    /** Scan yang belum terbaca dan masih layak dicoba. */
    public static function sisa(): int
    {
        return self::antrean()->count();
    }

    public static function jumlahTerbaca(): int
    {
        return IsiScan::whereNotNull('teks')->whereIn('berkas', self::semua())->count();
    }

    public static function jumlahScan(): int
    {
        return DB::query()->fromSub(self::semua(), 's')->count();
    }

    private static function semua()
    {
        $dari = fn (string $tabel) => DB::table($tabel)->select('scan_surat')->whereNotNull('scan_surat')->whereNull('deleted_at');

        return $dari('surat_masuk')->union($dari('surat_keluar'));
    }

    private static function antrean()
    {
        return DB::query()->fromSub(self::semua(), 's')->whereNotIn('scan_surat',
            IsiScan::query()->select('berkas')->where(fn ($q) => $q->whereNotNull('teks')->orWhere('percobaan', '>=', self::MAKS_COBA)));
    }

    private static function baca(string $berkas): string
    {
        $asal = Berkas::path($berkas);
        if (! $ekstensi = Berkas::ekstensiAsli($asal)) {
            throw new HentiBaca('rusak');
        }
        // Folder kerja bernama acak seperti pembacaan form, jadi sisa yang tertinggal ikut dibersihkan.
        $folder = config('sporta.folder_baca').'/'.Str::uuid();
        File::ensureDirectoryExists($folder);
        try {
            copy($asal, "$folder/sumber.$ekstensi");
            $teks = (new PembacaScan(str_replace('\\', '/', $folder), microtime(true) + config('sporta.detik_indeks'), fn () => false))->bacaTeks(config('sporta.halaman_indeks'));

            return mb_substr($teks, 0, self::MAKS_HURUF);
        } finally {
            File::deleteDirectory($folder);
        }
    }
}
