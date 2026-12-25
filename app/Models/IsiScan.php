<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/** Tulisan di dalam scan surat. Yang boleh mencarinya ditentukan oleh suratnya, lewat terlihat(). */
class IsiScan extends Model
{
    protected $table = 'isi_scan';

    protected $guarded = ['id'];

    /** Kata pendek dan angka seperti nomor urut atau tahun ada di hampir semua surat, jadi tidak dicari di dalam scan. */
    public static function layakCari(string $cari): bool
    {
        return mb_strlen($cari) >= (ctype_digit($cari) ? 5 : 3);
    }

    /** Dipakai di dalam pencarian surat, setelah terlihat() supaya isi surat Rahasia tidak dapat ditebak. */
    public static function atauCocok(Builder $surat, string $pola): void
    {
        $surat->orWhereIn($surat->getModel()->getTable().'.scan_surat', self::query()->select('berkas')->where('teks', 'like', $pola));
    }

    /**
     * Potongan tulisan di sekitar kata yang dicari, supaya petugas tahu mengapa surat itu muncul.
     *
     * @return array<int, string> kuncinya id surat
     */
    public static function cuplikan(iterable $daftar, string $cari): array
    {
        $cari = trim($cari);
        $boleh = Collection::make($daftar)->filter(fn ($s) => $s->scan_surat && $s->terlihat())->pluck('scan_surat', 'id');
        if (! self::layakCari($cari) || $boleh->isEmpty()) {
            return [];
        }
        $teks = self::whereIn('berkas', $boleh)->where('teks', 'like', '%'.addcslashes($cari, '%_\\').'%')->pluck('teks', 'berkas');

        return $boleh->map(function ($berkas) use ($teks, $cari) {
            $isi = $teks[$berkas] ?? '';
            $di = mb_stripos($isi, $cari);
            if ($di === false) {
                return null;
            }
            // Dipotong di spasi supaya tidak ada kata yang terbelah.
            $kiri = mb_substr($isi, max(0, $di - 40), min(40, $di));
            $kanan = mb_substr($isi, $di, mb_strlen($cari) + 40);
            $kiri = $di > 40 ? '...'.preg_replace('/^\S*\s/u', '', $kiri) : $kiri;

            return $kiri.($di + mb_strlen($kanan) < mb_strlen($isi) ? preg_replace('/(?<=.{'.mb_strlen($cari).'})\s\S*$/us', '', $kanan).'...' : $kanan);
        })->filter()->all();
    }
}
