<?php

namespace App\Models;

/** Penambahan dan perubahan unit atau akun masuk Log Aktivitas. Password hanya disebut diganti, tidak pernah isinya. */
trait TercatatDiLog
{
    public static function bootTercatatDiLog(): void
    {
        static::created(fn (self $m) => LogAktivitas::catat(self::JENIS_LOG, ($m->menunggu ?? false) ? 'daftar' : 'tambah', $m->sebutanLog()));
        static::updated(function (self $m) {
            $ubah = [];
            foreach (self::KOLOM_LOG as $kolom => $label) {
                if ($m->wasChanged($kolom)) {
                    $ubah[] = match ($kolom) {
                        'password' => 'kata sandi diganti',
                        'aktif' => $m->aktif ? 'diaktifkan' : 'dinonaktifkan',
                        default => "$label dari \"{$m->getOriginal($kolom)}\" menjadi \"{$m->$kolom}\"",
                    };
                }
            }
            $ubah && LogAktivitas::catat(self::JENIS_LOG, 'ubah', $m->sebutanLog().': '.implode(', ', $ubah));
        });
    }
}
