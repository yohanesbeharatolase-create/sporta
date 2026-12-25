<?php

namespace App\Services;

use App\Models\LogAktivitas;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class NomorUrut
{
    private const TABEL = ['masuk' => 'surat_masuk', 'keluar' => 'surat_keluar'];

    /** Perkiraan nomor berikutnya, hanya untuk ditampilkan di form. */
    public static function berikutnya(string $jenis, int $tahun): int
    {
        return 1 + (int) DB::table('penghitung_nomor')->where(compact('jenis', 'tahun'))->value('terakhir');
    }

    /** Terbitkan nomor final. Wajib dipanggil di dalam transaksi. */
    public static function terbitkan(string $jenis, int $tahun): int
    {
        $terakhir = self::kunci($jenis, $tahun);
        DB::table('penghitung_nomor')->where(compact('jenis', 'tahun'))->update(['terakhir' => $terakhir + 1]);

        return $terakhir + 1;
    }

    /** Pastikan penghitung tidak tertinggal dari nomor yang diimpor. */
    public static function majukan(string $jenis, int $tahun, int $minimal): void
    {
        if (self::kunci($jenis, $tahun) < $minimal) {
            DB::table('penghitung_nomor')->where(compact('jenis', 'tahun'))->update(['terakhir' => $minimal]);
        }
    }

    /** Admin mengatur nomor awal agar melanjutkan buku yang sedang dipakai. */
    public static function aturAwal(string $jenis, int $tahun, int $awal): void
    {
        DB::transaction(function () use ($jenis, $tahun, $awal) {
            $lama = self::kunci($jenis, $tahun) + 1;
            // Termasuk surat yang sudah dihapus: nomornya tidak boleh dipakai ulang.
            $terpakai = (int) DB::table(self::TABEL[$jenis])->where('tahun', $tahun)->max('nomor_urut');
            if ($jenis === 'keluar') {
                $terpakai = max($terpakai, (int) DB::table('pesanan_nomor')->where('tahun', $tahun)->max('nomor_urut'));
            }
            if ($awal <= $terpakai) {
                throw ValidationException::withMessages([
                    "awal_$jenis" => "Nomor $terpakai sudah terpakai pada tahun $tahun. Isi dengan ".($terpakai + 1).' atau lebih.',
                ]);
            }
            DB::table('penghitung_nomor')->where(compact('jenis', 'tahun'))->update(['terakhir' => $awal - 1]);
            LogAktivitas::catat('pengaturan', 'ubah', "Nomor surat $jenis berikutnya tahun $tahun dari $lama menjadi $awal");
        });
    }

    private static function kunci(string $jenis, int $tahun): int
    {
        $baris = DB::table('penghitung_nomor')->where(compact('jenis', 'tahun'));
        // Baris hanya dibuat sekali setahun. Menyisipkan setiap kali membuat dua petugas saling mengunci.
        if (! (clone $baris)->exists()) {
            DB::table('penghitung_nomor')->insertOrIgnore(['jenis' => $jenis, 'tahun' => $tahun, 'terakhir' => 0]);
        }

        return (int) $baris->lockForUpdate()->value('terakhir');
    }
}
