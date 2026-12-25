<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Nomor surat keluar yang dipesan sebelum data suratnya lengkap. */
class PesananNomor extends Model
{
    protected $table = 'pesanan_nomor';

    protected $guarded = ['id'];

    protected $casts = ['tanggal_surat' => 'date', 'dibatalkan_pada' => 'datetime'];

    public function petugas(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dipesan_oleh');
    }

    public function scopeMenunggu(Builder $q): void
    {
        $q->whereNull('surat_keluar_id')->whereNull('dibatalkan_pada');
    }
}
