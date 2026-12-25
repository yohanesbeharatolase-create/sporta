<?php

namespace App\Services;

use App\Models\Pengaturan;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** Logo dan foto latar login. Unggahan Admin didahulukan, lalu file bawaan di folder SPORTA. */
class Aset
{
    public static function logo(): ?string
    {
        return self::unggahan('logo') ?? self::bawaan('logo-medan', ['png', 'svg']);
    }

    public static function logoDispora(): ?string
    {
        return self::unggahan('logo_dispora') ?? self::bawaan('logo-dispora', ['png', 'svg']);
    }

    public static function path(string $jenis): ?string
    {
        return match ($jenis) {
            'logo' => self::logo(),
            'logo-dispora' => self::logoDispora(),
            'foto' => self::foto(),
        };
    }

    public static function foto(): ?string
    {
        if ($ada = self::unggahan('foto_login')) {
            return $ada;
        }
        $asli = self::bawaan('gedung-dispora', ['jpg', 'jpeg', 'png']);
        if (! $asli) {
            return null;
        }
        $salinan = config('sporta.folder_aset').'/latar-bawaan-'.md5($asli.filemtime($asli)).'.webp';

        return is_file($salinan) || self::olahFoto($asli, $salinan) ? $salinan : null;
    }

    public static function url(string $jenis): ?string
    {
        $path = self::path($jenis);

        return $path ? route('aset', $jenis).'?v='.filemtime($path) : null;
    }

    public static function simpanLogo(string $path, string $kunci = 'logo'): void
    {
        $ekstensi = Berkas::ekstensiAsli($path);
        if (! in_array($ekstensi, ['png', 'jpg'], true)) {
            throw ValidationException::withMessages([$kunci => 'Logo harus berupa PNG atau JPG.']);
        }
        $nama = 'logo-'.Str::random(12).'.'.$ekstensi;
        File::ensureDirectoryExists(config('sporta.folder_aset'));
        File::copy($path, config('sporta.folder_aset').'/'.$nama);
        self::ganti($kunci, $nama);
    }

    public static function simpanFoto(string $path): void
    {
        $nama = 'gedung-'.Str::random(12).'.webp';
        if (! in_array(Berkas::ekstensiAsli($path), ['png', 'jpg'], true) || ! self::olahFoto($path, config('sporta.folder_aset').'/'.$nama)) {
            throw ValidationException::withMessages(['foto' => 'Foto harus berupa JPG atau PNG yang tidak rusak.']);
        }
        self::ganti('foto_login', $nama);
    }

    public static function hapus(string $kunci): void
    {
        self::ganti($kunci, '');
    }

    /** Salinan WebP selebar maksimal 1920px, di bawah 400 KB, tanpa data EXIF. File asli tidak diubah. */
    public static function olahFoto(string $asal, string $tujuan): bool
    {
        [$l, $t, $tipe] = @getimagesize($asal) ?: [0, 0, 0];
        $gbr = match ($tipe) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($asal),
            IMAGETYPE_PNG => @imagecreatefrompng($asal),
            default => false,
        };
        if (! $gbr) {
            return false;
        }
        if ($tipe === IMAGETYPE_JPEG) {
            $putar = [3 => 180, 6 => -90, 8 => 90][@exif_read_data($asal)['Orientation'] ?? 0] ?? 0;
            if ($putar) {
                $gbr = imagerotate($gbr, $putar, 0);
                [$l, $t] = [imagesx($gbr), imagesy($gbr)];
            }
        }
        $lebar = min(1920, $l);
        $tinggi = (int) round($t * $lebar / $l);
        $hasil = imagecreatetruecolor($lebar, $tinggi);
        imagefill($hasil, 0, 0, imagecolorallocate($hasil, 6, 78, 42));
        imagecopyresampled($hasil, $gbr, 0, 0, 0, 0, $lebar, $tinggi, $l, $t);
        File::ensureDirectoryExists(dirname($tujuan));
        for ($mutu = 82; $mutu >= 30; $mutu -= 8) {
            imagewebp($hasil, $tujuan, $mutu);
            clearstatcache(true, $tujuan);
            if (filesize($tujuan) < 400 * 1024) {
                break;
            }
        }

        return is_file($tujuan);
    }

    private static function unggahan(string $kunci): ?string
    {
        $nama = basename(Pengaturan::ambil($kunci));
        $path = config('sporta.folder_aset').'/'.$nama;

        return $nama !== '' && is_file($path) ? $path : null;
    }

    private static function bawaan(string $nama, array $ekstensi): ?string
    {
        foreach ($ekstensi as $e) {
            if (is_file($p = config('sporta.folder_bawaan')."/$nama.$e")) {
                return $p;
            }
        }

        return null;
    }

    private static function ganti(string $kunci, string $nama): void
    {
        $lama = self::unggahan($kunci);
        Pengaturan::simpan([$kunci => $nama]);
        if ($lama) {
            File::delete($lama);
        }
    }
}
