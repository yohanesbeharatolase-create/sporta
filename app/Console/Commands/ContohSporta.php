<?php

namespace App\Console\Commands;

use App\Models\SuratMasuk;
use App\Models\Unit;
use App\Models\User;
use App\Services\LayananSurat;
use App\Services\LayananSuratKeluar;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Console\Command;
use Illuminate\Http\File as BerkasFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class ContohSporta extends Command
{
    protected $signature = 'sporta:contoh {--password= : Kata sandi untuk akun contoh.admin dan contoh.umum}';

    protected $description = 'Isi basis data percobaan dengan surat contoh (ditolak pada basis data sporta)';

    public function handle(LayananSurat $masuk, LayananSuratKeluar $keluar): int
    {
        if (DB::getDatabaseName() === 'sporta' || SuratMasuk::withTrashed()->exists()) {
            $this->error('Ditolak. Data contoh hanya untuk basis data percobaan yang masih kosong, bukan "sporta".');

            return self::FAILURE;
        }
        if (strlen((string) $this->option('password')) < 8) {
            $this->error('Isi --password minimal 8 karakter.');

            return self::FAILURE;
        }
        $buat = fn ($nama, $role) => User::create(['nama' => $nama, 'username' => "contoh.$role", 'role' => $role, 'password' => $this->option('password')]);
        $admin = $buat('Contoh Admin', 'admin');
        $umum = $buat('Contoh Petugas', 'umum');

        $contoh = [
            ['Karang Taruna Medan Tembung', 'Permohonan peminjaman GOR untuk turnamen futsal antar kelurahan', 'biasa'],
            ['KONI Kota Medan', 'Undangan rapat persiapan pekan olahraga kota', 'penting'],
            ['SMA Negeri 1 Medan', 'Permohonan narasumber kegiatan kepemudaan', 'biasa'],
            ['Inspektorat Kota Medan', 'Permintaan data tindak lanjut hasil pemeriksaan', 'rahasia'],
            ['PSSI Kota Medan', 'Laporan pelaksanaan seleksi pemain usia 15 tahun', 'biasa'],
            ['Bappeda Kota Medan', 'Penyampaian jadwal penyusunan rencana kerja perangkat daerah dan permintaan usulan program prioritas dari setiap bidang', 'segera'],
            ['Kwartir Cabang Pramuka Medan', 'Permohonan dukungan perkemahan pemuda', 'biasa'],
            ['Persatuan Bulu Tangkis Medan', 'Usulan perbaikan lapangan dan penerangan', 'penting'],
        ];
        $unit = Unit::urut()->pluck('id')->all();
        $folder = storage_path('app/sementara');
        File::ensureDirectoryExists($folder);
        Carbon::setTestNow(); // waktu nyata sebagai patokan
        $sekarang = now();

        for ($i = 0; $i < 34; $i++) {
            [$pengirim, $perihal, $sifat] = $contoh[$i % 8];
            $hari = $sekarang->copy()->subDays((int) ((33 - $i) * 9.5))->setTime(9, 15);
            Carbon::setTestNow($hari);
            $tgl = $hari->format('Y-m-d');
            $scan = null;
            if ($i % 5 !== 4) {
                $scan = "$folder/contoh-$i.pdf";
                Pdf::loadHTML('<h2>'.e($pengirim).'</h2><p>Perihal: '.e($perihal).'</p><p>Ini surat contoh, bukan surat asli.</p>')->save($scan);
            }
            $s = $masuk->catat(['pengirim' => $pengirim, 'perihal' => $perihal, 'sifat' => $sifat, 'nomor_surat' => sprintf('%03d/SC/%s', $i + 11, $hari->format('m/Y')),
                'tanggal_surat' => $hari->copy()->subDays(3)->format('Y-m-d'), 'tanggal_masuk' => $tgl, 'catatan' => '', 'lampiran' => $i % 3 ? '' : '2 lembar']
                + (str_starts_with($perihal, 'Undangan') ? ['acara_tanggal' => $hari->copy()->addDays(12)->format('Y-m-d'), 'acara_jam' => '09:30', 'acara_tempat' => 'Balai Kota'] : []), $i % 2 ? $umum : $admin, $scan ? new BerkasFile($scan) : null);
            $scan && File::delete($scan);
            if ($i >= 32) {
                continue;
            }
            $masuk->naikkan([$s->id], $umum);
            if ($i >= 30) {
                continue;
            }
            $hasil = ['hasil' => $i % 9 === 8 ? 'tidak_acc' : 'acc', 'tanggal_keputusan' => $tgl, 'tujuan' => $i % 7 === 6 ? 'arsip' : $unit[$i % 6], 'instruksi' => [SuratMasuk::INSTRUKSI[$i % 6]], 'catatan_disposisi' => 'Koordinasikan dengan panitia.', 'tenggat' => $i > 24 ? $sekarang->copy()->addDays($i - 27)->format('Y-m-d') : ''];
            $s = $masuk->catatHasil($s->id, $hasil, $umum);
            if ($s->status->value !== 'turun' || $i >= 28) {
                continue;
            }
            $masuk->tandaiDiantar([$s->id], $umum);
            if ($i < 25) {
                $masuk->catatPenerima([$s->id], ['penerima' => ['Contoh Penerima A', 'Contoh Penerima B'][$i % 2], 'tanggal_diterima' => $tgl], $umum);
            }
        }
        for ($i = 0; $i < 12; $i++) {
            $hari = $sekarang->copy()->subDays((11 - $i) * 27);
            Carbon::setTestNow($hari);
            $k = $keluar->catat(['nomor_surat' => '-', 'tanggal_surat' => $hari->format('Y-m-d'), 'tujuan' => $contoh[$i % 8][0], 'perihal' => 'Balasan: '.$contoh[$i % 8][1], 'penandatangan' => 'Kepala Dinas', 'unit_id' => (string) $unit[$i % 6], 'membalas' => $i > 8 ? (string) $i : ''], '000', true, $umum);
            if ($i < 10) {
                $keluar->tandaiDikirim($k->id, ['dikirim_pada' => $hari->format('Y-m-d'), 'cara_kirim' => 'Diantar langsung'], $umum);
            }
            if ($i < 8) {
                $keluar->catatPenerima($k->id, ['penerima' => 'Contoh Penerima A', 'tanggal_diterima' => $hari->format('Y-m-d')], $umum);
            }
        }
        Carbon::setTestNow();
        $this->info('Data contoh siap: 34 surat masuk dan 12 surat keluar.');

        return self::SUCCESS;
    }
}
