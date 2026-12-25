<?php

namespace App\Services;

use App\Models\CatatanBackup;
use App\Models\Pengaturan;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Symfony\Component\Finder\Finder;
use Symfony\Component\Process\Process;
use ZipArchive;

class Backup
{
    public const POLA_NAMA = '/^SPORTA-\d{4}-\d{2}-\d{2}_\d{6}\.zip$/';

    public static function folder(): string
    {
        return Pengaturan::ambil('folder_backup') ?: config('sporta.folder_backup_bawaan');
    }

    /** Buat satu ZIP berisi basis data, semua scan, dan aset. */
    public static function jalankan(bool $otomatis = false, ?CatatanBackup $catatan = null): CatatanBackup
    {
        set_time_limit(0);
        $catatan ??= CatatanBackup::create(['status' => 'berjalan', 'otomatis' => $otomatis, 'mulai' => now()]);
        $sql = storage_path('app/sementara/db-'.uniqid().'.sql');
        $sebagian = null;

        try {
            $folder = self::folder();
            self::pastikanDapatDitulis($folder);
            File::ensureDirectoryExists(dirname($sql));
            self::dump($sql);

            $tujuan = rtrim($folder, '/\\').DIRECTORY_SEPARATOR.'SPORTA-'.now()->format('Y-m-d_His').'.zip';
            $sebagian = $tujuan.'.belum-selesai';
            $jumlah = self::zip($sebagian, $sql);

            // Buka ulang sebelum dianggap berhasil.
            $cek = new ZipArchive;
            if ($cek->open($sebagian, ZipArchive::CHECKCONS) !== true || $cek->numFiles !== $jumlah || ! $cek->statName('database.sql')['size']) {
                throw new \RuntimeException('Berkas cadangan tidak lolos pemeriksaan.');
            }
            $cek->close();
            File::move($sebagian, $tujuan);

            $catatan->update(['status' => 'berhasil', 'berkas' => $tujuan, 'ukuran' => filesize($tujuan), 'selesai' => now()]);
            self::rapikan($folder);
        } catch (\Throwable $e) {
            report($e);
            $sebagian && File::delete($sebagian);
            $catatan->update(['status' => 'gagal', 'pesan' => mb_substr($e->getMessage(), 0, 1000), 'selesai' => now()]);
        } finally {
            File::delete($sql);
        }

        return $catatan;
    }

    /** Jalankan di latar belakang agar petugas tidak menunggu. */
    public static function mulaiDiLatar(bool $otomatis = false): CatatanBackup
    {
        self::tutupYangMacet();
        if ($jalan = CatatanBackup::where('status', 'berjalan')->first()) {
            return $jalan;
        }
        $catatan = CatatanBackup::create(['status' => 'berjalan', 'otomatis' => $otomatis, 'mulai' => now()]);
        $php = strtolower(basename(PHP_BINARY)) === 'php.exe' ? PHP_BINARY : PHP_BINDIR.'\\php.exe';
        pclose(popen(sprintf('start "" /B "%s" "%s" sporta:backup --catatan=%d > NUL 2>&1', $php, base_path('artisan'), $catatan->id), 'r'));

        return $catatan;
    }

    /** Sekali sehari saat aplikasi dipakai; bila gagal dicoba lagi sejam kemudian. */
    public static function picuHarian(): void
    {
        $kunci = 'backup-harian-'.today()->format('Y-m-d');
        if (! Cache::add($kunci, 1, now()->addHour())) {
            return;
        }
        try {
            if (! CatatanBackup::where('status', 'berhasil')->where('mulai', '>=', today())->exists()) {
                self::mulaiDiLatar(true);
            }
        } catch (\Throwable $e) {
            report($e);
        }
    }

    /** Kalimat peringatan untuk dashboard, atau null bila aman. */
    public static function peringatan(): ?string
    {
        self::tutupYangMacet();
        $terakhir = CatatanBackup::where('status', '!=', 'berjalan')->latest('id')->first();
        if ($terakhir?->status === 'gagal') {
            return 'Pencadangan terakhir gagal ('.tgl_jam($terakhir->mulai).'). '.$terakhir->pesan;
        }
        $sukses = CatatanBackup::where('status', 'berhasil')->max('mulai');
        $acuan = $sukses ?? User::min('created_at');
        if ($acuan && Carbon::parse($acuan)->lt(now()->subDays(3))) {
            return $sukses ? 'Pencadangan terakhir yang berhasil '.tgl($sukses).', sudah lebih dari 3 hari.' : 'Belum pernah ada pencadangan yang berhasil.';
        }

        return null;
    }

    public static function pastikanDapatDitulis(string $folder): void
    {
        try {
            File::ensureDirectoryExists($folder);
            $uji = rtrim($folder, '/\\').DIRECTORY_SEPARATOR.'.uji-tulis-sporta';
            $bisa = @file_put_contents($uji, 'ok') !== false;
            @unlink($uji);
        } catch (\Throwable) {
            $bisa = false;
        }
        if (! $bisa) {
            throw new \RuntimeException("Folder cadangan \"$folder\" tidak dapat ditulis. Pastikan hard disk eksternal terpasang.");
        }
    }

    public static function mysql(string $program): string
    {
        $folder = array_filter([
            config('sporta.mysql_bin'),
            rtrim((string) (DB::selectOne('select @@basedir as b')->b ?? ''), '/\\').'/bin',
            ...(glob('C:/laragon/bin/mysql/*/bin') ?: []),
            ...(glob('D:/laragon/bin/mysql/*/bin') ?: []),
        ]);
        foreach ($folder as $f) {
            if (is_file($p = rtrim($f, '/\\')."/$program.exe")) {
                return $p;
            }
        }
        throw new \RuntimeException("$program.exe tidak ditemukan. Isi MYSQL_BIN pada berkas .env.");
    }

    public static function proses(string $program, array $argumen): Process
    {
        $c = config('database.connections.'.config('database.default'));

        return new Process(
            [self::mysql($program), '--no-defaults', '--host='.$c['host'], '--port='.$c['port'], '--user='.$c['username'], '--default-character-set=utf8mb4', ...$argumen],
            null, ['MYSQL_PWD' => (string) $c['password']], null, null,
        );
    }

    private static function dump(string $tujuan): void
    {
        $p = self::proses('mysqldump', ['--single-transaction', '--skip-lock-tables', '--no-tablespaces', '--hex-blob', '--result-file='.$tujuan, DB::getDatabaseName()]);
        $p->run();
        if (! $p->isSuccessful() || ! is_file($tujuan) || ! str_contains(ekor_berkas($tujuan), 'Dump completed')) {
            throw new \RuntimeException('Basis data gagal disalin. '.trim($p->getErrorOutput()));
        }
    }

    private static function zip(string $path, string $sql): int
    {
        $zip = new ZipArchive;
        if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new \RuntimeException('Berkas ZIP tidak dapat dibuat.');
        }
        $zip->addFile($sql, 'database.sql');
        $jumlah = 2;
        $isi = 0;
        foreach (['scan' => config('sporta.folder_scan'), 'aset' => config('sporta.folder_aset')] as $nama => $folder) {
            if (! is_dir($folder)) {
                continue;
            }
            foreach (Finder::create()->files()->in($folder) as $f) {
                $alamat = $nama.'/'.str_replace('\\', '/', $f->getRelativePathname());
                $zip->addFile($f->getPathname(), $alamat);
                $zip->setCompressionName($alamat, ZipArchive::CM_STORE); // PDF dan foto sudah padat
                $jumlah++;
                $isi++;
            }
        }
        $zip->addFromString('info.json', json_encode(['aplikasi' => 'SPORTA', 'dibuat' => now()->toIso8601String(), 'jumlah_berkas' => $isi], JSON_PRETTY_PRINT));
        if (! $zip->close()) {
            throw new \RuntimeException('Berkas ZIP gagal ditulis. Periksa ruang kosong di folder cadangan.');
        }

        return $jumlah;
    }

    private static function rapikan(string $folder): void
    {
        $semua = collect(File::files($folder))->map->getFilename()->filter(fn ($n) => preg_match(self::POLA_NAMA, $n))->sortDesc()->values();
        foreach ($semua->slice(config('sporta.jumlah_backup')) as $nama) {
            File::delete($folder.DIRECTORY_SEPARATOR.$nama);
        }
    }

    private static function tutupYangMacet(): void
    {
        CatatanBackup::where('status', 'berjalan')->where('mulai', '<', now()->subHours(2))
            ->update(['status' => 'gagal', 'pesan' => 'Pencadangan terhenti sebelum selesai.', 'selesai' => now()]);
    }
}
