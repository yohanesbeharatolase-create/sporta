<?php

namespace App\Services\Baca;

use App\Models\User;
use App\Services\Berkas;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

/**
 * Satu pembacaan = satu folder privat bernama acak:
 *   sumber.pdf|jpg|png  salinan scan untuk dibaca dan dipratinjau
 *   info.json           milik siapa dan kapan dimulai
 *   hasil.json          isian yang ditemukan (bukan seluruh teks surat)
 *   batal, buang        penanda untuk proses yang sedang berjalan
 * Dibuang saat form disimpan atau ditutup, dan paling lambat 24 jam kemudian.
 */
class PembacaanScan
{
    private const JAM_SIMPAN = 24;

    /** @param array $tambahan keterangan untuk unggah folder: jenis, nama, urut */
    public static function mulai(string $asal, User $u, bool $baca = true, array $tambahan = []): string
    {
        self::bersihkan();
        $id = (string) Str::uuid();
        $folder = self::folder($id);
        File::ensureDirectoryExists($folder);
        copy($asal, $folder.'/sumber.'.(Berkas::ekstensiAsli($asal) ?? throw new HentiBaca('rusak')));
        file_put_contents($folder.'/info.json', json_encode(['user' => $u->id, 'mulai' => microtime(true), 'baca' => $baca] + $tambahan, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE));
        if ($baca && ! app()->runningUnitTests()) {
            self::jalankanDiLatar($id);
        }

        return $id;
    }

    /** Hanya nomor acak buatan sendiri yang masuk ke perintah, tidak pernah nama file. */
    private static function jalankanDiLatar(string $id): void
    {
        if (! Str::isUuid($id)) {
            throw new \InvalidArgumentException('Nomor pembacaan tidak sah.');
        }
        $php = strtolower(basename(PHP_BINARY)) === 'php.exe' ? PHP_BINARY : PHP_BINDIR.'\\php.exe';
        pclose(popen(sprintf('start "" /B "%s" "%s" sporta:baca-scan %s > NUL 2>&1', $php, base_path('artisan'), $id), 'r'));
    }

    /** @return array{status: string, isian?: array, pesan?: string} */
    public static function status(string $id): array
    {
        $info = self::info($id);
        $hasil = self::json($id, 'hasil.json');
        if ($hasil) {
            return $hasil['status'] === 'gagal' ? ['status' => 'gagal', 'pesan' => HentiBaca::PESAN[$hasil['alasan']] ?? HentiBaca::PESAN['rusak']] : $hasil;
        }
        if (! $info || is_file(self::folder($id).'/batal') || ! $info['baca']) {
            return ['status' => 'gagal', 'pesan' => HentiBaca::PESAN['batal']];
        }

        return microtime(true) - $info['mulai'] > config('sporta.detik_baca') + 2
            ? ['status' => 'gagal', 'pesan' => HentiBaca::PESAN['waktu']] : ['status' => 'jalan'];
    }

    public static function milik(string $id, User $u): bool
    {
        return (self::info($id)['user'] ?? null) === $u->id;
    }

    /**
     * Scan dari unggah folder yang belum disimpan, urut seperti di foldernya.
     *
     * @return array<string, array> keterangan menurut nomor pembacaan
     */
    public static function daftarFolder(User $u, string $jenis = 'folder'): array
    {
        $daftar = [];
        foreach (glob(str_replace('\\', '/', config('sporta.folder_baca')).'/*', GLOB_ONLYDIR) ?: [] as $folder) {
            $info = self::info($id = basename($folder));
            if ($info && $info['user'] === $u->id && ($info['jenis'] ?? '') === $jenis && ! is_file($folder.'/buang')) {
                $daftar[$id] = $info;
            }
        }
        uasort($daftar, fn ($a, $b) => [$a['urut'], $a['mulai']] <=> [$b['urut'], $b['mulai']]);

        return $daftar;
    }

    /** Isian yang sudah diperbaiki petugas ikut disimpan, supaya tidak hilang bila halaman tertutup. */
    public static function simpanIsian(string $id, array $isian): void
    {
        self::info($id) && file_put_contents(self::folder($id).'/isian.json', json_encode($isian, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE));
    }

    public static function isian(string $id): ?array
    {
        return self::json($id, 'isian.json');
    }

    public static function sumber(string $id): ?string
    {
        return Str::isUuid($id) ? (glob(self::folder($id).'/sumber.*')[0] ?? null) : null;
    }

    public static function lewati(string $id): void
    {
        self::info($id) && touch(self::folder($id).'/batal');
    }

    public static function buang(?string $id): void
    {
        if (! $id || ! $info = self::info($id)) {
            return;
        }
        touch(self::folder($id).'/buang');
        self::lewati($id);
        // Bila masih dibaca, proses pembacanya sendiri yang membuang folder ini.
        if (! $info['baca'] || is_file(self::folder($id).'/hasil.json') || microtime(true) - $info['mulai'] > config('sporta.detik_baca') + 10) {
            File::deleteDirectory(self::folder($id));
        }
    }

    /** Dijalankan oleh perintah sporta:baca-scan di proses terpisah. */
    public static function kerjakan(string $id, array $pengirim): void
    {
        $folder = self::folder($id);
        $info = self::info($id);
        if (! $info || is_file($folder.'/hasil.json')) {
            return;
        }
        try {
            $batal = fn () => is_file($folder.'/batal');
            $hasil = ['status' => 'selesai'] + (new PembacaScan($folder, $info['mulai'] + config('sporta.detik_baca'), $batal))->baca(new PengenalSurat($pengirim));
        } catch (HentiBaca $e) {
            $hasil = ['status' => 'gagal', 'alasan' => $e->getMessage()];
        } catch (\Throwable $e) {
            // Pesan kesalahan bisa memuat isi surat, jadi hanya letaknya yang dicatat.
            logger()->error('Pembacaan pindaian gagal: '.get_class($e).' di '.basename($e->getFile()).':'.$e->getLine());
            $hasil = ['status' => 'gagal', 'alasan' => 'rusak'];
        } finally {
            File::delete(array_merge(glob($folder.'/hal-*') ?: [], glob($folder.'/siap-*') ?: []));
        }
        file_put_contents($folder.'/hasil.tmp', json_encode($hasil, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE));
        rename($folder.'/hasil.tmp', $folder.'/hasil.json');
        if (is_file($folder.'/buang')) {
            File::deleteDirectory($folder);
        }
    }

    public static function bersihkanBerkala(): void
    {
        if (Cache::add('bersihkan-baca', 1, 3600)) {
            self::bersihkan();
        }
    }

    public static function bersihkan(): void
    {
        foreach (glob(config('sporta.folder_baca').'/*', GLOB_ONLYDIR) ?: [] as $folder) {
            if (Str::isUuid(basename($folder)) && @filemtime($folder) < now()->subHours(self::JAM_SIMPAN)->timestamp) {
                File::deleteDirectory($folder);
            }
        }
    }

    public static function folder(string $id): string
    {
        return str_replace('\\', '/', config('sporta.folder_baca')).'/'.$id;
    }

    private static function info(string $id): ?array
    {
        return self::json($id, 'info.json');
    }

    private static function json(string $id, string $nama): ?array
    {
        $f = self::folder($id).'/'.$nama;

        return Str::isUuid($id) && is_file($f) ? json_decode((string) file_get_contents($f), true) : null;
    }
}
