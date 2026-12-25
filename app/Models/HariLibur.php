<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/** Libur nasional dan cuti bersama, diisi Admin. Sabtu dan Minggu tidak dicatat karena memang bukan hari kerja. */
class HariLibur extends Model
{
    protected $table = 'hari_libur';

    protected $fillable = ['tanggal', 'nama'];

    protected $casts = ['tanggal' => 'date'];

    protected static function booted(): void
    {
        $lupakan = fn () => app()->forgetInstance('sekali.hari_libur');
        static::saved($lupakan);
        static::deleted($lupakan);
    }

    /** @return string[] Semua tanggal libur sebagai Y-m-d. */
    public static function semua(): array
    {
        return once_per_request('hari_libur', fn () => self::query()->toBase()->pluck('tanggal')->all());
    }

    /** Mencatat satu hari atau serentang hari. Yang sudah tercatat, Sabtu, dan Minggu dilewati. */
    public static function tambah(Carbon $dari, Carbon $sampai, string $nama): int
    {
        return DB::transaction(function () use ($dari, $sampai, $nama) {
            $n = 0;
            for ($h = $dari->copy(); $h->lte($sampai); $h->addDay()) {
                if ($h->isWeekday()) {
                    $n += self::firstOrCreate(['tanggal' => $h->format('Y-m-d')], ['nama' => $nama])->wasRecentlyCreated ? 1 : 0;
                }
            }
            $n && LogAktivitas::catat('pengaturan', 'tambah', "Hari libur \"$nama\" ".tgl($dari).($sampai->gt($dari) ? ' sampai '.tgl($sampai)." ($n hari kerja)" : ''));

            return $n;
        });
    }

    public function hapus(): void
    {
        DB::transaction(function () {
            $this->delete();
            LogAktivitas::catat('pengaturan', 'hapus_libur', "Hari libur \"{$this->nama}\" ".tgl($this->tanggal));
        });
    }
}
