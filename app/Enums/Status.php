<?php

namespace App\Enums;

enum Status: string
{
    case Dicatat = 'dicatat';
    case Naik = 'naik';
    case Turun = 'turun';
    case Diterima = 'diterima';
    case Arsip = 'arsip';

    public function label(): string
    {
        return match ($this) {
            self::Dicatat => 'Dicatat',
            self::Naik => 'Diajukan',
            self::Turun => 'Didisposisikan',
            self::Diterima => 'Diterima Bidang',
            self::Arsip => 'Diarsipkan',
        };
    }

    public function progres(): int
    {
        return match ($this) {
            self::Dicatat => 25,
            self::Naik => 50,
            self::Turun => 75,
            self::Diterima, self::Arsip => 100,
        };
    }

    public function selesai(): bool
    {
        return $this === self::Diterima || $this === self::Arsip;
    }

    /** Perpindahan yang sah (bagian 3 pada PROMPT-SPORTA.md). */
    public function bolehKe(self $tujuan): bool
    {
        return in_array($tujuan, match ($this) {
            self::Dicatat => [self::Naik],
            self::Naik => [self::Turun, self::Arsip],
            self::Turun => [self::Diterima],
            self::Diterima, self::Arsip => [],
        }, true);
    }
}
