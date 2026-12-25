<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/** Kegiatan di luar surat. Hanya bisa ditambah: mengubah atau menghapusnya ditolak. */
class LogAktivitas extends Model
{
    protected $table = 'log_aktivitas';

    public const UPDATED_AT = null;

    protected $guarded = ['id'];

    protected $casts = ['created_at' => 'datetime'];

    /** Pilihan saringan di halaman Log Aktivitas. */
    public const JENIS = [
        'masuk' => 'Surat masuk',
        'keluar' => 'Surat keluar',
        'khusus' => 'Koreksi, pembatalan, penghapusan, pemulihan',
        'nomor' => 'Nomor dipesan',
        'akses' => 'Masuk dan keluar',
        'pengaturan' => 'Pengaturan',
        'unit' => 'Unit',
        'akun' => 'Akun',
    ];

    /** Aksi surat yang wajib beralasan. */
    private const KHUSUS = ['batal', 'buka_tindak', 'koreksi', 'koreksi_data', 'koreksi_hasil', 'hapus', 'pulih'];

    public const AKSI = [
        'dicatat' => 'Dicatat', 'naik' => 'Diajukan', 'hasil' => 'Disposisi dicatat', 'diantar' => 'Diantar', 'dikirim' => 'Dikirim', 'diterima' => 'Diterima',
        'scan' => 'Pindaian surat', 'impor' => 'Diimpor', 'tindak' => 'Tindak lanjut selesai', 'acara' => 'Jadwal acara', 'arsip' => 'Lokasi arsip',
        'batal' => 'Langkah dibatalkan', 'buka_tindak' => 'Tindak lanjut dibuka kembali', 'koreksi' => 'Data dikoreksi', 'koreksi_data' => 'Data dikoreksi',
        'koreksi_hasil' => 'Hasil dikoreksi', 'hapus' => 'Surat dihapus', 'pulih' => 'Surat dipulihkan',
        'login' => 'Masuk', 'login_gagal' => 'Gagal masuk', 'logout' => 'Keluar',
        'ubah' => 'Diubah', 'tambah' => 'Ditambahkan', 'daftar' => 'Mendaftar', 'tolak_daftar' => 'Pendaftaran ditolak', 'hapus_libur' => 'Hari libur dihapus', 'pesan' => 'Nomor dipesan', 'batal_pesan' => 'Pesanan nomor dibatalkan',
    ];

    protected static function booted(): void
    {
        $tolak = fn () => throw new \LogicException('Log aktivitas tidak dapat diubah atau dihapus.');
        static::updating($tolak);
        static::deleting($tolak);
    }

    public static function catat(string $jenis, string $aksi, ?string $keterangan = null, ?User $user = null, ?string $alasan = null): void
    {
        self::create(compact('jenis', 'aksi', 'keterangan', 'alasan') + ['user_id' => $user?->id ?? auth()->id()]);
    }

    /** Riwayat surat masuk, surat keluar, dan kegiatan lain dalam satu daftar, terbaru di atas. */
    public static function gabungan(array $f): Builder
    {
        $jenis = $f['jenis'] ?? '';
        $saring = fn (Builder $q, string $t) => $q
            ->when($f['petugas'] ?? null, fn ($q, $id) => $q->where("$t.user_id", (int) $id))
            ->when($f['dari'] ?? null, fn ($q, $v) => $q->where("$t.created_at", '>=', "$v 00:00:00"))
            ->when($f['sampai'] ?? null, fn ($q, $v) => $q->where("$t.created_at", '<=', "$v 23:59:59"));
        $surat = fn (string $riwayat, string $tabel, string $kunci, string $nama, string $pihak) => $saring(DB::table("$riwayat as r")->join("$tabel as s", 's.id', '=', "r.$kunci"), 'r')
            ->when($jenis === 'khusus', fn ($q) => $q->whereIn('r.aksi', self::KHUSUS))
            ->selectRaw("'$nama' as jenis, r.id, r.aksi, r.keterangan, r.alasan, r.user_id, r.created_at, s.id as surat_id, s.nomor_urut, s.tahun, s.$pihak as pihak, s.deleted_at");

        $bagian = [];
        if (in_array($jenis, ['', 'khusus', 'masuk'], true)) {
            $bagian[] = $surat('riwayat_surat', 'surat_masuk', 'surat_masuk_id', 'masuk', 'pengirim');
        }
        if (in_array($jenis, ['', 'khusus', 'keluar'], true)) {
            $bagian[] = $surat('riwayat_surat_keluar', 'surat_keluar', 'surat_keluar_id', 'keluar', 'tujuan');
        }
        if (! in_array($jenis, ['khusus', 'masuk', 'keluar'], true)) {
            $bagian[] = $saring(DB::table('log_aktivitas as l'), 'l')->when($jenis, fn ($q) => $q->where('l.jenis', $jenis))
                ->selectRaw('l.jenis, l.id, l.aksi, l.keterangan, l.alasan, l.user_id, l.created_at, null as surat_id, null as nomor_urut, null as tahun, null as pihak, null as deleted_at');
        }
        $semua = array_shift($bagian);
        foreach ($bagian as $b) {
            $semua->unionAll($b);
        }

        return DB::query()->fromSub($semua, 'x')->leftJoin('users as u', 'u.id', '=', 'x.user_id')
            ->select('x.*', 'u.nama as petugas')->orderByDesc('x.created_at')->orderByDesc('x.id')->orderBy('x.jenis');
    }
}
