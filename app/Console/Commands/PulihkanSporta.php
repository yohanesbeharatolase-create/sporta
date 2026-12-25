<?php

namespace App\Console\Commands;

use App\Services\Backup;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use ZipArchive;

class PulihkanSporta extends Command
{
    protected $signature = 'sporta:pulihkan {zip? : Alamat berkas cadangan}
        {--database= : Basis data tujuan (bawaan: yang dipakai aplikasi)}
        {--folder-scan= : Folder tujuan pindaian}
        {--folder-aset= : Folder tujuan logo dan foto}
        {--ya : Lewati pertanyaan (hanya untuk basis data percobaan)}';

    protected $description = 'Pulihkan SPORTA dari berkas ZIP cadangan';

    public function handle(): int
    {
        $zipPath = trim((string) ($this->argument('zip') ?: $this->ask('Alamat lengkap berkas ZIP cadangan')), " \"'");
        $utama = DB::getDatabaseName();
        $db = $this->option('database') ?: $utama;

        // Hanya basis data milik SPORTA yang boleh disentuh.
        if (! preg_match('/^sporta(_[a-z0-9_]+)?$/', $db)) {
            return $this->gagal("Nama basis data \"$db\" ditolak. Pemulihan hanya untuk basis data berawalan sporta.");
        }
        $keUtama = $db === $utama || $db === 'sporta';
        $scan = $this->option('folder-scan') ?: ($keUtama ? config('sporta.folder_scan') : null);
        $aset = $this->option('folder-aset') ?: ($keUtama ? config('sporta.folder_aset') : null);
        if (! $scan || ! $aset) {
            return $this->gagal('Untuk basis data percobaan, isi juga --folder-scan dan --folder-aset supaya pindaian yang dipakai tidak tercampur.');
        }

        $zip = new ZipArchive;
        if (! is_file($zipPath) || $zip->open($zipPath) !== true || $zip->locateName('database.sql') === false || $zip->locateName('info.json') === false) {
            return $this->gagal('Berkas ini bukan cadangan SPORTA yang utuh: '.$zipPath);
        }
        $info = json_decode((string) $zip->getFromName('info.json'), true);
        $this->line('Cadangan dibuat : '.tgl_jam($info['dibuat'] ?? null));
        $this->line('Jumlah berkas : '.($info['jumlah_berkas'] ?? 0));
        $this->line('Basis data    : '.$db);

        if ($keUtama) {
            $this->warn('Data SPORTA saat ini akan DIGANTI dengan isi cadangan di atas.');
            if ($this->ask('Ketik PULIHKAN untuk melanjutkan') !== 'PULIHKAN') {
                return $this->gagal('Dibatalkan. Tidak ada yang berubah.');
            }
            // Di komputer baru basis datanya belum ada, jadi belum ada yang perlu diamankan.
            $c = config('database.connections.mysql');
            try {
                (new \PDO("mysql:host={$c['host']};port={$c['port']}", $c['username'], $c['password']))
                    ->exec("CREATE DATABASE IF NOT EXISTS `$db` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
            } catch (\PDOException $e) {
                return $this->gagal('MySQL tidak dapat dihubungi. Nyalakan Laragon terlebih dahulu. '.$e->getMessage());
            }
            $aman = null;
            if (Schema::hasTable('surat_masuk')) {
                $this->line('Mencadangkan data saat ini terlebih dahulu...');
                $aman = Backup::jalankan();
            }
            if ($aman && $aman->status !== 'berhasil' && $this->ask('Pengamanan gagal ('.$aman->pesan.'). Ketik LANJUT untuk tetap memulihkan') !== 'LANJUT') {
                return $this->gagal('Dibatalkan. Tidak ada yang berubah.');
            }
        } elseif (! $this->option('ya') && ! $this->confirm("Isi basis data $db akan diganti. Lanjutkan?")) {
            return $this->gagal('Dibatalkan.');
        }

        $sql = storage_path('app/sementara/pulih-'.uniqid().'.sql');
        File::ensureDirectoryExists(dirname($sql));
        try {
            $this->salin($zip, 'database.sql', $sql);
            DB::statement("CREATE DATABASE IF NOT EXISTS `$db` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
            $p = Backup::proses('mysql', [$db]);
            $p->setInput(fopen($sql, 'rb'));
            $p->run();
            if (! $p->isSuccessful()) {
                return $this->gagal('Basis data gagal dipulihkan: '.trim($p->getErrorOutput()));
            }
        } finally {
            File::delete($sql);
        }

        // Backup dari versi lama belum punya kolom terbaru.
        config(['database.connections.'.config('database.default').'.database' => $db]);
        DB::purge();
        if (Artisan::call('migrate', ['--force' => true]) !== 0) {
            return $this->gagal('Susunan basis data gagal diperbarui: '.trim(Artisan::output()));
        }

        $n = 0;
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $nama = $zip->getNameIndex($i);
            // Hanya nama yang memang dibuat SPORTA; mencegah file keluar dari folder tujuan.
            if (! preg_match('#^(scan|aset)/((?:[A-Za-z0-9_-]+/)*[A-Za-z0-9_-]+\.[a-z]+)$#', $nama, $m)) {
                continue;
            }
            $tujuan = ($m[1] === 'scan' ? $scan : $aset).'/'.$m[2];
            File::ensureDirectoryExists(dirname($tujuan));
            $this->salin($zip, $nama, $tujuan);
            $n++;
        }
        $zip->close();

        // Backup yang sedang dipulihkan ini tercatat "berjalan" di dalam dirinya sendiri.
        DB::statement("UPDATE `$db`.catatan_backup SET status='berhasil', selesai=mulai, berkas=? WHERE status='berjalan'", [$zipPath]);

        $surat = DB::selectOne("SELECT COUNT(*) AS n FROM `$db`.surat_masuk")->n;
        $this->info("Pemulihan selesai: $surat surat masuk dan $n berkas dikembalikan.");

        return self::SUCCESS;
    }

    private function salin(ZipArchive $zip, string $nama, string $tujuan): void
    {
        $dari = $zip->getStream($nama);
        $ke = fopen($tujuan, 'wb');
        if (! $dari || ! $ke || stream_copy_to_stream($dari, $ke) === false) {
            throw new \RuntimeException("Gagal menyalin $nama dari cadangan.");
        }
        fclose($dari);
        fclose($ke);
    }

    private function gagal(string $pesan): int
    {
        $this->error($pesan);

        return self::FAILURE;
    }
}
