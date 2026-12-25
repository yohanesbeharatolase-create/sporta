<?php

namespace App\Services;

use App\Models\HariLibur;
use App\Models\Pengaturan;
use App\Models\SuratMasuk;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

/** Hari kerja: Senin sampai Jumat, kecuali hari libur yang dicatat Admin. */
class HariKerja
{
    /** Banyaknya hari kerja setelah $mulai sampai dengan $sampai. */
    public static function lewat(Carbon $mulai, ?Carbon $sampai = null): int
    {
        $sampai = ($sampai ?? today())->copy()->startOfDay();
        $hari = $mulai->copy()->startOfDay();
        $selisih = max(0, (int) $hari->diffInDays($sampai, false));
        [$dari, $akhir] = [$hari->format('Y-m-d'), $sampai->format('Y-m-d')];
        $n = intdiv($selisih, 7) * 5;
        $hari->addDays(intdiv($selisih, 7) * 7);
        while ($hari->lt($sampai)) {
            $hari->addDay();
            $n += $hari->isWeekday() ? 1 : 0;
        }

        // Daftar libur hanya berisi Senin sampai Jumat, jadi tidak ada hari yang dikurangi dua kali.
        return $n - count(array_filter(HariLibur::semua(), fn ($t) => $t > $dari && $t <= $akhir));
    }

    /** Tanggal terakhir yang sudah lewat lebih dari $batas hari kerja. */
    public static function ambang(int $batas): Carbon
    {
        $hari = today();
        while (self::lewat($hari) <= $batas) {
            $hari->subDay();
        }

        return $hari;
    }

    /** Surat belum selesai yang diam melebihi batas kuning. */
    public static function perluPerhatian(): Builder
    {
        return SuratMasuk::with('unit')->whereNotIn('status', ['diterima', 'arsip'])
            ->where('langkah_terakhir_pada', '<', self::ambang((int) Pengaturan::ambil('batas_kuning'))->addDay())
            ->orderBy('langkah_terakhir_pada')->orderBy('id');
    }

    /** Tenggat yang sudah lewat atau tinggal beberapa hari, dan tindak lanjutnya belum selesai. */
    public static function tenggatDekat(): Builder
    {
        return SuratMasuk::with('unit')->tindakTerbuka()->whereNotNull('tenggat')
            ->whereDate('tenggat', '<=', today()->addDays((int) Pengaturan::ambil('batas_tenggat')))
            ->orderBy('tenggat')->orderBy('id');
    }

    /** Kalimat pendek untuk lencana: "Lewat 2 hari", "Hari ini", "3 hari lagi". */
    public static function sisa(Carbon $tanggal): string
    {
        $n = (int) today()->diffInDays($tanggal->copy()->startOfDay(), false);

        return match (true) {
            $n < 0 => 'Terlambat '.-$n.' hari',
            $n === 0 => 'Hari ini',
            default => "$n hari lagi",
        };
    }

    public static function merah(int $hari): bool
    {
        return $hari > (int) Pengaturan::ambil('batas_merah');
    }
}
