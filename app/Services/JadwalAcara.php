<?php

namespace App\Services;

use App\Models\SuratMasuk;
use Illuminate\Support\Collection;

/**
 * Mencari undangan lain yang dihadiri orang yang sama pada waktu berdekatan.
 * Nama yang hadir diketik bebas, jadi hasilnya peringatan, bukan larangan.
 */
class JadwalAcara
{
    /** Lama acara tidak dicatat, jadi jarak mulai di bawah ini dianggap bertabrakan. */
    public const JARAK_MENIT = 120;

    private const BUKAN_NAMA = ['bapak', 'ibu', 'pak', 'bu', 'sdr', 'sdri', 'prof', 'dr', 'drs', 'dra', 'ir', 'hj', 'se', 'sh', 'st', 'si', 'ssi', 'sos', 'ssos', 'spd', 'spdi', 'sag',
        'sip', 'skm', 'skom', 'sstp', 'stp', 'sor', 'mm', 'mh', 'mt', 'ma', 'msi', 'map', 'mpd', 'mkes', 'mkom', 'mor', 'msc', 'amd', 'ap'];

    /** Undangan yang bertabrakan dengan jadwal yang sedang diisi. Surat Rahasia yang tidak boleh dilihat petugas tidak disebut. */
    public static function bentrok(string $tanggal, string $jam, string $petugas, ?int $kecuali = null): Collection
    {
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal) || ! self::nama($petugas)) {
            return collect();
        }

        return self::acaraPada([$tanggal])->filter(fn (SuratMasuk $s) => $s->id !== $kecuali && self::bertabrakan($jam, $petugas, (string) $s->acara_jam, $s->acara_petugas))->values();
    }

    /** @return array<int, string[]> Untuk setiap surat di daftar: nomor urut undangan yang bertabrakan. */
    public static function untukDaftar(iterable $daftar): array
    {
        $daftar = collect($daftar);
        $semua = self::acaraPada($daftar->map(fn ($s) => $s->acara_tanggal->format('Y-m-d'))->unique()->values()->all())->groupBy(fn ($s) => $s->acara_tanggal->format('Y-m-d'));
        $hasil = [];
        foreach ($daftar as $s) {
            $sehari = $semua->get($s->acara_tanggal->format('Y-m-d'), collect());
            if (! $sehari->contains('id', $s->id)) {
                continue;
            }
            $kena = $sehari->filter(fn ($x) => $x->id !== $s->id && self::bertabrakan((string) $s->acara_jam, $s->acara_petugas, (string) $x->acara_jam, $x->acara_petugas));
            if ($kena->isNotEmpty()) {
                $hasil[$s->id] = $kena->map(fn ($x) => "$x->nomor_urut/$x->tahun")->values()->all();
            }
        }

        return $hasil;
    }

    private static function acaraPada(array $tanggal): Collection
    {
        // Undangan yang Tidak ACC tidak dihadiri.
        return SuratMasuk::query()->terlihat()->whereIn('acara_tanggal', $tanggal)->whereNotNull('acara_petugas')
            ->where(fn ($q) => $q->whereNull('hasil')->orWhere('hasil', '!=', 'tidak_acc'))
            ->orderBy('acara_jam')->orderBy('id')->get();
    }

    private static function bertabrakan(string $jamA, string $petugasA, string $jamB, string $petugasB): bool
    {
        [$a, $b] = [self::menit($jamA), self::menit($jamB)];
        // Jam yang kosong bisa kapan saja pada hari itu.
        if ($a !== null && $b !== null && abs($a - $b) >= self::JARAK_MENIT) {
            return false;
        }
        foreach (self::nama($petugasA) as $x) {
            foreach (self::nama($petugasB) as $y) {
                // "Budi" dan "Budi Santoso" dianggap mungkin orang yang sama.
                if (! array_diff($x, $y) || ! array_diff($y, $x)) {
                    return true;
                }
            }
        }

        return false;
    }

    private static function menit(string $jam): ?int
    {
        return preg_match('/^(\d{2}):(\d{2})/', $jam, $m) ? $m[1] * 60 + $m[2] : null;
    }

    /** @return array<int, string[]> Setiap orang sebagai daftar kata, tanpa sapaan dan gelar. */
    private static function nama(string $teks): array
    {
        $teks = preg_replace('/\b(prof|drs|dra|dr|ir|hj|h)\.\s*/u', ' ', mb_strtolower($teks));
        $orang = [];
        foreach (preg_split('/[,;&+\/\r\n]|\s(?:dan|serta|bersama)\s/u', $teks) as $bagian) {
            $kata = array_map(fn ($k) => preg_replace('/[^\pL\pN]/u', '', $k), preg_split('/\s+/u', $bagian));
            $kata = array_filter($kata, fn ($k) => mb_strlen($k) > 1 && ! in_array($k, self::BUKAN_NAMA, true));
            $kata && $orang[] = array_values($kata);
        }

        return $orang;
    }
}
