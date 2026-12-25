<?php

namespace App\Models;

use App\Enums\Sifat;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class SuratKeluar extends Model
{
    use BisaRahasia, SoftDeletes;

    public const CARA_KIRIM = ['Diantar langsung', 'Pos / ekspedisi', 'Surel', 'WhatsApp', 'Lainnya'];

    public const KEADAAN = ['belum' => 'Belum dikirim', 'dikirim' => 'Menunggu tanda terima', 'diterima' => 'Diterima'];

    protected $table = 'surat_keluar';

    protected $guarded = ['id'];

    protected $attributes = ['sifat' => 'biasa'];

    protected $casts = [
        'tanggal_surat' => 'date',
        'dikirim_pada' => 'date',
        'tanggal_diterima' => 'date',
        'arsip_sampai' => 'date',
        'sifat' => Sifat::class,
    ];

    public function petugas(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dicatat_oleh');
    }

    /** Unit pembuat surat. */
    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function membalas(): BelongsTo
    {
        return $this->belongsTo(SuratMasuk::class, 'membalas_id');
    }

    public function riwayat(): HasMany
    {
        return $this->hasMany(RiwayatSuratKeluar::class)->orderBy('id');
    }

    /** Penghapusan terakhir: petugas, waktu, dan alasannya. */
    public function penghapusan(): HasOne
    {
        return $this->hasOne(RiwayatSuratKeluar::class)->ofMany(['id' => 'max'], fn ($q) => $q->where('aksi', 'hapus'));
    }

    public function keadaan(): string
    {
        return $this->tanggal_diterima ? 'diterima' : ($this->dikirim_pada ? 'dikirim' : 'belum');
    }

    public function scopeSaring(Builder $q, array $f): void
    {
        $cari = trim($f['cari'] ?? '');
        $q->when($cari !== '', function ($q) use ($cari) {
            $pola = '%'.addcslashes($cari, '%_\\').'%';
            $q->where(function ($q) use ($pola, $cari) {
                foreach (['nomor_surat', 'penandatangan', 'arsip_kode', 'arsip_lokasi'] as $kolom) {
                    $q->orWhere($kolom, 'like', $pola);
                }
                $q->orWhere(fn ($q) => $q->terlihat()->where(function ($q) use ($pola, $cari) {
                    $q->where('tujuan', 'like', $pola)->orWhere('perihal', 'like', $pola)->orWhere('tembusan', 'like', $pola)->orWhere('penerima', 'like', $pola);
                    IsiScan::layakCari($cari) && IsiScan::atauCocok($q, $pola);
                }));
                if (ctype_digit($cari)) {
                    $q->orWhere('nomor_urut', (int) $cari);
                }
            });
        })
            ->when($f['sifat'] ?? null, fn ($q, $v) => $q->where('sifat', $v))
            ->when(ctype_digit((string) ($f['unit'] ?? '')), fn ($q) => $q->where('unit_id', (int) $f['unit']))
            ->when($f['dari'] ?? null, fn ($q, $v) => $q->whereDate('tanggal_surat', '>=', $v))
            ->when($f['sampai'] ?? null, fn ($q, $v) => $q->whereDate('tanggal_surat', '<=', $v));

        match ($f['keadaan'] ?? '') {
            'belum' => $q->whereNull('dikirim_pada'),
            'dikirim' => $q->whereNotNull('dikirim_pada')->whereNull('tanggal_diterima'),
            'diterima' => $q->whereNotNull('tanggal_diterima'),
            'simpan_habis' => $q->whereDate('arsip_sampai', '<', today()),
            default => null,
        };
    }

    public static function kunci(string $nomor): string
    {
        return mb_strtolower(preg_replace('/\s+/u', '', $nomor));
    }
}
