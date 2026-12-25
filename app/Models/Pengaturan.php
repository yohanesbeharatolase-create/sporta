<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pengaturan extends Model
{
    protected $table = 'pengaturan';

    protected $primaryKey = 'kunci';

    protected $keyType = 'string';

    public $incrementing = false;

    public $timestamps = false;

    protected $fillable = ['kunci', 'nilai'];

    public const BAWAAN = [
        'kop_pemerintah' => 'PEMERINTAH KOTA MEDAN',
        'kop_dinas' => 'DINAS PEMUDA DAN OLAHRAGA',
        'kop_alamat' => '',
        'kop_telepon' => '',
        'kop_email' => '',
        'kepala_nama' => '',
        'kepala_nip' => '',
        'asisten_nama' => '',
        'asisten_nip' => '',
        'batas_kuning' => '2',
        'batas_merah' => '5',
        'batas_tenggat' => '3',
        'kode_keluar' => '',
        'fokus_foto' => '35',
        'folder_backup' => '',
        'baca_scan' => '1',
        'logo' => '',
        'logo_dispora' => '',
        'foto_login' => '',
    ];

    /** Nama yang tampil di Log Aktivitas. kode_keluar tidak dicatat karena berganti sendiri saat surat keluar disimpan. */
    private const LABEL = [
        'kop_pemerintah' => 'Nama pemerintah', 'kop_dinas' => 'Nama dinas', 'kop_alamat' => 'Alamat', 'kop_telepon' => 'Telepon', 'kop_email' => 'Surel',
        'kepala_nama' => 'Nama Kepala Dinas', 'kepala_nip' => 'NIP Kepala Dinas', 'asisten_nama' => 'Nama Asisten', 'asisten_nip' => 'NIP Asisten',
        'batas_kuning' => 'Batas kuning', 'batas_merah' => 'Batas merah', 'batas_tenggat' => 'Pengingat tenggat', 'fokus_foto' => 'Fokus foto halaman masuk',
        'folder_backup' => 'Folder cadangan', 'baca_scan' => 'Pembacaan pindaian', 'logo' => 'Logo Pemko', 'logo_dispora' => 'Logo Dispora', 'foto_login' => 'Foto halaman masuk',
    ];

    public static function semua(): array
    {
        return once_per_request('pengaturan', fn () => array_merge(
            self::BAWAAN,
            array_filter(self::query()->pluck('nilai', 'kunci')->all(), fn ($v) => $v !== null),
        ));
    }

    public static function ambil(string $kunci): string
    {
        return (string) (self::semua()[$kunci] ?? '');
    }

    public static function simpan(array $data): void
    {
        app()->forgetInstance('sekali.pengaturan');
        $lama = self::semua();
        $ubah = [];
        foreach ($data as $kunci => $nilai) {
            self::updateOrCreate(['kunci' => $kunci], ['nilai' => (string) $nilai]);
            $dulu = (string) ($lama[$kunci] ?? '');
            if (isset(self::LABEL[$kunci]) && $dulu !== (string) $nilai) {
                $ubah[] = self::LABEL[$kunci].match (true) {
                    in_array($kunci, ['logo', 'logo_dispora', 'foto_login'], true) => $nilai === '' ? ' dihapus' : ' diganti',
                    $kunci === 'baca_scan' => $nilai === '1' ? ' dinyalakan' : ' dimatikan',
                    default => ' dari "'.$dulu.'" menjadi "'.$nilai.'"',
                };
            }
        }
        app()->forgetInstance('sekali.pengaturan');
        $ubah && LogAktivitas::catat('pengaturan', 'ubah', implode('; ', $ubah));
    }
}
