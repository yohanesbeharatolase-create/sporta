<?php

namespace App\Models;

use App\Enums\Sifat;
use Illuminate\Database\Eloquent\Builder;

/**
 * Surat Rahasia: scan dan isinya hanya untuk Admin dan petugas pencatat.
 * Petugas lain tetap melihat nomor urut dan statusnya supaya surat dapat diantar.
 */
trait BisaRahasia
{
    public function terlihat(?User $user = null): bool
    {
        $user ??= auth()->user();

        // Tanpa akun berarti perintah di komputer ini (backup, impor), bukan layar.
        return $this->sifat !== Sifat::Rahasia || ! $user || $user->admin() || $this->dicatat_oleh === $user->id;
    }

    public function scanBolehDibuka(User $user): bool
    {
        return $this->terlihat($user);
    }

    /** Isi kolom untuk ditampilkan; disamarkan bila surat ini tidak boleh dilihat. */
    public function tampil(string $kolom): string
    {
        return $this->terlihat() ? (string) $this->$kolom : 'Rahasia';
    }

    public function scopeTerlihat(Builder $q): void
    {
        $user = auth()->user();
        if ($user && ! $user->admin()) {
            $q->where(fn ($q) => $q->where('sifat', '!=', 'rahasia')->orWhere('dicatat_oleh', $user->id));
        }
    }
}
