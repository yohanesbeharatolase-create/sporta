<?php

namespace App\Models;

use App\Enums\Sifat;
use App\Enums\Status;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class SuratMasuk extends Model
{
    use BisaRahasia, SoftDeletes;

    public const INSTRUKSI = [
        'Tindak Lanjuti Segera',
        'Mohon Tanggapan / Telaah',
        'Bicarakan Bersama Saya',
        'Hadiri / Wakili',
        'Siapkan Bahan / Draf',
        'Untuk Diketahui & Arsipkan',
    ];

    /** Instruksi yang tidak menuntut pekerjaan lanjutan. */
    public const TANPA_TINDAK = 'Untuk Diketahui & Arsipkan';

    public const ARSIP_UMUM = 'Arsip Umum';

    public const TIDAK_ACC = 'Tidak Disetujui - Diarsipkan';

    protected $table = 'surat_masuk';

    protected $guarded = ['id'];

    protected $casts = [
        'tanggal_surat' => 'date',
        'tanggal_masuk' => 'date',
        'tanggal_keputusan' => 'date',
        'tenggat' => 'date',
        'tanggal_diterima' => 'date',
        'langkah_terakhir_pada' => 'datetime',
        'selesai_pada' => 'datetime',
        'diantar_pada' => 'datetime',
        'status' => Status::class,
        'sifat' => Sifat::class,
        'instruksi' => 'array',
        'arsip_umum' => 'boolean',
        'impor' => 'boolean',
        'acara_tanggal' => 'date',
        'perlu_tindak' => 'boolean',
        'ditindak_pada' => 'date',
        'arsip_sampai' => 'date',
    ];

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function petugas(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dicatat_oleh');
    }

    public function riwayat(): HasMany
    {
        return $this->hasMany(RiwayatSurat::class)->orderBy('id');
    }

    /** Penghapusan terakhir: petugas, waktu, dan alasannya. */
    public function penghapusan(): HasOne
    {
        return $this->hasOne(RiwayatSurat::class)->ofMany(['id' => 'max'], fn ($q) => $q->where('aksi', 'hapus'));
    }

    /** Surat keluar yang membalas surat ini. */
    public function balasan(): HasMany
    {
        return $this->hasMany(SuratKeluar::class, 'membalas_id')->orderBy('id');
    }

    /** Selesai bila dicatat petugas, atau sudah ada surat balasannya. */
    public function tindakTerbuka(): bool
    {
        return $this->perlu_tindak && ! $this->ditindak_pada && $this->balasan->isEmpty();
    }

    public function scopeTindakTerbuka(Builder $q): void
    {
        $q->where('perlu_tindak', true)->whereNull('ditindak_pada')->whereDoesntHave('balasan');
    }

    /** Isi kolom Disposisi pada daftar, Excel, dan buku agenda. */
    public function disposisi(): string
    {
        return match (true) {
            $this->hasil === 'tidak_acc' => self::TIDAK_ACC,
            $this->arsip_umum => self::ARSIP_UMUM,
            default => (string) $this->unit?->singkat,
        };
    }

    public function menungguTandaTerima(): bool
    {
        return $this->status === Status::Turun && $this->diantar_pada !== null;
    }

    public function sebutan(): string
    {
        return "surat nomor urut {$this->nomor_urut}/{$this->tahun}".($this->terlihat() ? " dari {$this->pengirim}" : '');
    }

    public function scopeSaring(Builder $q, array $f): void
    {
        $cari = trim($f['cari'] ?? '');
        $q->when($cari !== '', function ($q) use ($cari) {
            $pola = '%'.addcslashes($cari, '%_\\').'%';
            $q->where(function ($q) use ($pola, $cari) {
                foreach (['penerima', 'arsip_kode', 'arsip_lokasi'] as $kolom) {
                    $q->orWhere($kolom, 'like', $pola);
                }
                // Isi surat Rahasia tidak boleh ditebak lewat pencarian.
                $q->orWhere(fn ($q) => $q->terlihat()->where(function ($q) use ($pola, $cari) {
                    foreach (['pengirim', 'nomor_surat', 'perihal', 'catatan', 'catatan_disposisi', 'alasan_tolak', 'tindak_catatan', 'tembusan', 'acara_tempat', 'acara_petugas'] as $kolom) {
                        $q->orWhere($kolom, 'like', $pola);
                    }
                    IsiScan::layakCari($cari) && IsiScan::atauCocok($q, $pola);
                }));
                $q->orWhereHas('unit', fn ($u) => $u->where('singkat', 'like', $pola)->orWhere('nama', 'like', $pola));
                if (ctype_digit($cari)) {
                    $q->orWhere('nomor_urut', (int) $cari);
                }
                if (mb_stripos(self::ARSIP_UMUM, $cari) !== false) {
                    $q->orWhere('arsip_umum', true);
                }
                if (mb_stripos(self::TIDAK_ACC, $cari) !== false) {
                    $q->orWhere('hasil', 'tidak_acc');
                }
            });
        })
            ->when($f['sifat'] ?? null, fn ($q, $v) => $q->where('sifat', $v))
            ->when($f['dari'] ?? null, fn ($q, $v) => $q->whereDate('tanggal_masuk', '>=', $v))
            ->when($f['sampai'] ?? null, fn ($q, $v) => $q->whereDate('tanggal_masuk', '<=', $v));

        match ($f['status'] ?? '') {
            '' => null,
            'belum_diantar' => $q->where('status', 'turun')->whereNull('diantar_pada'),
            'menunggu' => $q->where('status', 'turun')->whereNotNull('diantar_pada'),
            'selesai' => $q->whereIn('status', ['diterima', 'arsip']),
            'selesai_bulan_ini' => $q->whereIn('status', ['diterima', 'arsip'])->where('selesai_pada', '>=', now()->startOfMonth()),
            'tindak' => $q->tindakTerbuka(),
            'tenggat_lewat' => $q->tindakTerbuka()->whereDate('tenggat', '<', today()),
            'simpan_habis' => $q->whereDate('arsip_sampai', '<', today()),
            default => $q->where('status', $f['status']),
        };

        match (true) {
            ($f['unit'] ?? '') === '' => null,
            $f['unit'] === 'arsip' => $q->where('arsip_umum', true),
            $f['unit'] === 'tidak_acc' => $q->where('hasil', 'tidak_acc'),
            default => $q->where('unit_id', (int) $f['unit']),
        };
    }
}
