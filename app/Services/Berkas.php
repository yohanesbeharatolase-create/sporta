<?php

namespace App\Services;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\File\File as BerkasSymfony;

/** Penyimpanan scan di folder privat. */
class Berkas
{
    public const MAKS_BYTE = 20 * 1024 * 1024;

    private const TIPE = ['application/pdf' => 'pdf', 'image/jpeg' => 'jpg', 'image/png' => 'png'];

    /** Tipe ditentukan dari isi file, bukan dari nama atau pengakuan browser. */
    public static function ekstensiAsli(string $path): ?string
    {
        if (! is_file($path) || ! is_readable($path)) {
            return null;
        }
        $ekstensi = self::TIPE[(new \finfo(FILEINFO_MIME_TYPE))->file($path) ?: ''] ?? null;

        return match ($ekstensi) {
            'pdf' => str_contains((string) file_get_contents($path, false, null, 0, 1024), '%PDF-') ? 'pdf' : null,
            'jpg', 'png' => @getimagesize($path) ? $ekstensi : null,
            default => null,
        };
    }

    public static function periksa(?BerkasSymfony $file, string $isian): void
    {
        if (! $file) {
            return;
        }
        if ($file->getSize() > self::MAKS_BYTE) {
            throw ValidationException::withMessages([$isian => 'Ukuran berkas melebihi 20 MB. Turunkan resolusi pindaian, lalu unggah kembali.']);
        }
        if (! self::ekstensiAsli($file->getRealPath())) {
            throw ValidationException::withMessages([$isian => 'Berkas ini bukan PDF, JPG, atau PNG yang sah. Pilih berkas hasil pemindaian yang lain.']);
        }
    }

    /** Salin ke folder scan dan kembalikan alamat relatifnya. */
    public static function simpan(BerkasSymfony|string|null $file, string $jenis): ?string
    {
        if (! $file) {
            return null;
        }
        $asal = is_string($file) ? $file : $file->getRealPath();
        $ekstensi = self::ekstensiAsli($asal);
        if (! $ekstensi) {
            throw new \RuntimeException('Berkas pindaian tidak sah.');
        }
        $relatif = $jenis.'/'.now()->format('Y/m').'/'.Str::uuid().'.'.$ekstensi;
        $tujuan = self::path($relatif);
        File::ensureDirectoryExists(dirname($tujuan));
        if (! copy($asal, $tujuan)) {
            throw new \RuntimeException('Pindaian gagal disimpan. Periksa ruang kosong di hard disk.');
        }

        return $relatif;
    }

    public static function path(string $relatif): string
    {
        return config('sporta.folder_scan').'/'.$relatif;
    }

    public static function ada(?string $relatif): bool
    {
        return $relatif && is_file(self::path($relatif));
    }

    public static function buang(?string ...$daftar): void
    {
        foreach (array_filter($daftar) as $relatif) {
            File::delete(self::path($relatif));
        }
    }
}
