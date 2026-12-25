<?php

namespace Tests\Feature;

use App\Livewire;
use App\Models\CatatanBackup;
use App\Models\Pengaturan;
use App\Models\HariLibur;
use App\Models\LogAktivitas;
use App\Models\SuratMasuk;
use App\Services\Backup;
use App\Services\Cetak;
use App\Services\Ekspor;
use App\Services\HariKerja;
use App\Services\Impor;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire as LW;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;
use ZipArchive;

class DokumenTest extends TestCase
{
    private function buka(string $path)
    {
        return IOFactory::load($path)->getActiveSheet();
    }

    public function test_excel_ekspor_dibuka_kembali(): void
    {
        $u = $this->akun();
        $s = $this->surat('diterima', $u, ['pengirim' => '=HYPERLINK("http://jahat","x")', 'nomor_surat' => '0012', 'perihal' => '+62 @uji'], 'PPO', $this->pdf());
        $this->surat('turun', $u, ['pengirim' => '-minus', 'nomor_surat' => '@cmd'], 'arsip');
        $this->surat('dicatat', $u);
        $r = $this->actingAs($u)->get('/ekspor/excel')->assertOk();
        copy($r->baseResponse->getFile()->getPathname(), $f = $this->kerja.'/a.xlsx');
        $l = $this->buka($f);
        $this->assertSame(['Nomor Urut', 'Pengirim', 'Tanggal Surat', 'Nomor Surat', 'Perihal', 'Tanggal Masuk Surat', 'Disposisi', 'Penerima'], $l->rangeToArray('A1:H1')[0]);
        $this->assertSame('H', $l->getHighestDataColumn());
        $this->assertSame(DataType::TYPE_NUMERIC, $l->getCell('A2')->getDataType());
        $this->assertSame("http://127.0.0.1:8000/scan/masuk/$s->id/surat", $l->getCell('A2')->getHyperlink()->getUrl());
        $this->assertFalse($l->getCell('A3')->hasHyperlink());
        foreach (['C2', 'F2'] as $sel) {
            $this->assertTrue(Date::isDateTime($l->getCell($sel)));
            $this->assertSame('dd/mm/yyyy', $l->getStyle($sel)->getNumberFormat()->getFormatCode());
            $this->assertSame(today()->format('Y-m-d'), Date::excelToDateTimeObject($l->getCell($sel)->getValue())->format('Y-m-d'));
        }
        foreach (['B2' => '=HYPERLINK("http://jahat","x")', 'D2' => '0012', 'E2' => '+62 @uji', 'B3' => '-minus', 'D3' => '@cmd'] as $sel => $isi) {
            $this->assertSame([DataType::TYPE_STRING, $isi], [$l->getCell($sel)->getDataType(), $l->getCell($sel)->getValue()], $sel);
        }
        $this->assertSame(['PPO', 'Sari', 'Arsip Umum', null, null, null], [$l->getCell('G2')->getValue(), $l->getCell('H2')->getValue(), $l->getCell('G3')->getValue(), $l->getCell('H3')->getValue(), $l->getCell('G4')->getValue(), $l->getCell('H4')->getValue()]);
        $this->assertSame(['A2', 'A1:H4', true, true], [$l->getFreezePane(), $l->getAutoFilter()->getRange(), $l->getStyle('A1')->getFont()->getBold(), $l->getStyle('E2')->getAlignment()->getWrapText()]);
        $zip = new ZipArchive;
        $zip->open($f);
        $this->assertStringNotContainsString('<f>', $zip->getFromName('xl/worksheets/sheet1.xml'));
    }

    public function test_tautan_zip_menunjuk_scan_yang_benar_dan_rahasia_tidak_ikut(): void
    {
        $u = $this->akun('admin');
        $this->surat('dicatat', $u, [], 'PPO', $this->pdf('ISI-SATU'));
        $this->surat('dicatat', $u, ['sifat' => 'rahasia'], 'PPO', $this->pdf('ISI-RAHASIA'));
        $this->surat('dicatat', $u, [], 'PPO', $this->pdf('ISI-TIGA'));
        foreach ([false => [2 => 'ISI-SATU', 3 => null, 4 => 'ISI-TIGA'], true => [2 => 'ISI-SATU', 3 => 'ISI-RAHASIA', 4 => 'ISI-TIGA']] as $rahasia => $harap) {
            $r = $this->actingAs($u)->get('/ekspor/zip'.($rahasia ? '?rahasia=1' : ''))->assertOk();
            $tujuan = $this->kerja.'/ekstrak'.(int) $rahasia;
            $zip = new ZipArchive;
            $this->assertTrue($zip->open($r->baseResponse->getFile()->getPathname()));
            $zip->extractTo($tujuan);
            $zip->close();
            $l = $this->buka("$tujuan/Surat Masuk SPORTA.xlsx");
            foreach ($harap as $baris => $isi) {
                $sel = $l->getCell("A$baris");
                if ($isi === null) {
                    $this->assertFalse($sel->hasHyperlink());

                    continue;
                }
                $url = $sel->getHyperlink()->getUrl();
                $this->assertStringStartsWith('scan/', $url);
                $this->assertStringContainsString($isi, file_get_contents("$tujuan/$url"));
            }
            $this->assertCount(count(array_filter($harap)), File::files("$tujuan/scan"));
        }
    }

    public function test_cetakan_pdf(): void
    {
        $u = $this->akun();
        $biasa = $this->surat('diantar', $u);
        $panjang = $this->surat('dicatat', $u, ['pengirim' => str_repeat('Dinas Panjang ', 14), 'nomor_surat' => str_repeat('123/ABC/', 18), 'perihal' => mb_substr(str_repeat('Permohonan dukungan kegiatan kepemudaan ', 30), 0, 1000), 'catatan' => mb_substr(str_repeat('Catatan panjang sekali ', 50), 0, 1000)]);
        foreach ([$biasa, $panjang] as $s) {
            $this->assertSame(1, Cetak::halaman(Cetak::disposisi($s)));
        }
        $isi = view('pdf.disposisi', ['surat' => $biasa, 'huruf' => 13, 'ruang' => 118, 'p' => \App\Models\Pengaturan::semua()])->render();
        $this->assertSame(2, substr_count(preg_replace('~<br>\s*|\s~', '', $isi), preg_replace('~\s~', '', e($biasa->nomor_surat))));
        foreach ([$biasa->perihal, $biasa->pengirim, tgl($biasa->tanggal_surat), tgl($biasa->tanggal_masuk), 'YTH. BAPAK KADISPORA'] as $x) {
            $this->assertStringContainsString(e($x), $isi);
        }
        $this->actingAs($u);
        foreach (["/cetak/disposisi/$biasa->id", "/cetak/tanda-terima?surat=$biasa->id", '/cetak/agenda'] as $url) {
            $this->assertStringStartsWith('%PDF', $this->get($url)->assertOk()->getContent());
        }
        $this->get("/cetak/tanda-terima?surat=$panjang->id")->assertNotFound();
        $this->get('/cetak/agenda?dari=salah')->assertRedirect();
    }

    private function bukuLama(array $baris, bool $tautan = true): string
    {
        $buku = new Spreadsheet;
        $l = $buku->getActiveSheet();
        $l->fromArray([Ekspor::KOLOM_MASUK, ...$baris], null, 'A1', true);
        if ($tautan) {
            File::ensureDirectoryExists($this->kerja.'/lama/scan');
            file_put_contents($this->kerja.'/lama/scan/a.pdf', $this->pdf('LAMA')->getContent());
            $l->getCell('A2')->getHyperlink()->setUrl('scan/a.pdf');
            $l->getCell('A3')->getHyperlink()->setUrl('scan/hilang.pdf');
        }
        (new Xlsx($buku))->save($f = $this->kerja.'/lama.xlsx');

        return $f;
    }

    public function test_impor_excel_lama(): void
    {
        $admin = $this->akun('admin');
        $excel = Date::formattedPHPToExcel(2025, 3, 4);
        $f = $this->bukuLama([
            [7, 'A', $excel, '1/X', 'Perihal', '05/03/2025', 'PPO', 'Dewi'],
            [9, 'B', '4/3/2025', '2/X', 'Perihal', '05/03/2025', 'Arsip Umum', ''],
            [10, 'C', '04/03/2025', '3/X', 'Perihal', '05/03/2025', 'Tidak ACC - Diarsipkan', null],
            [11, 'D', '04/03/2025', '4/X', 'Perihal', '05/03/2025', 'Bidang Pembudayaan Olahraga', null],
            [12, 'E', '04/03/2025', '5/X', 'Perihal', '05/03/2025', null, null],
        ]);
        $impor = new Impor;
        $baris = $impor->baca($f, $this->kerja.'/lama');
        $this->assertSame([], array_merge(...array_column($baris, 'masalah')));
        $this->assertSame(5, $impor->simpan($baris, $admin));
        $this->assertSame([7 => 'diterima', 9 => 'arsip', 10 => 'arsip', 11 => 'turun', 12 => 'dicatat'], SuratMasuk::orderBy('nomor_urut')->get()->mapWithKeys(fn ($s) => [$s->nomor_urut => $s->status->value])->all());
        $satu = SuratMasuk::where('nomor_urut', 7)->sole();
        $this->assertSame(['2025-03-04', 2025], [$satu->tanggal_surat->format('Y-m-d'), $satu->tahun]);
        $this->assertStringContainsString('LAMA', file_get_contents($this->kerja.'/scan/'.$satu->scan_surat));
        $this->assertNull(SuratMasuk::where('nomor_urut', 9)->sole()->scan_surat);
        $this->assertSame(13, $this->surat('dicatat', $admin, ['tanggal_masuk' => '2025-06-01', 'tanggal_surat' => '2025-06-01'])->nomor_urut);

        // Diimpor lagi: ditolak, data yang ada tidak berubah.
        $ulang = $impor->baca($f);
        $this->assertStringContainsString('sudah ada', $ulang[0]['masalah'][0]);
        $this->expectException(ValidationException::class);
        $impor->simpan($ulang, $admin);
    }

    public function test_impor_semua_atau_tidak_sama_sekali_lewat_layar(): void
    {
        $this->actingAs($this->akun('admin'));
        $f = $this->bukuLama([[1, 'A', '04/03/2025', '1', 'P', '05/03/2025', '', ''], [1, '', '31/02/2025', '2', 'P', '05/03/2025', 'Bidang Entah', '']], false);
        $berkas = UploadedFile::fake()->createWithContent('lama.xlsx', file_get_contents($f));
        LW::test(Livewire\ImporExcel::class)->set('berkas', $berkas)->call('periksa')->assertSee('2 surat ditemukan, 1 bermasalah')->assertSee('sama dengan baris 2')->assertSee('tidak dikenali')->assertSee('Pengirim kosong')
            ->call('simpan')->assertHasErrors('berkas');
        $this->assertSame(0, SuratMasuk::count());
        $benar = UploadedFile::fake()->createWithContent('b.xlsx', file_get_contents($this->bukuLama([[1, 'A', '04/03/2025', '1', 'P', '05/03/2025', '', ''], [2, 'B', '04/03/2025', '', 'P', '05/03/2025', '', ''], [3, 'C', '04/03/2025', '-', 'P', '05/03/2025', '', '']], false)));
        LW::test(Livewire\ImporExcel::class)->set('berkas', $benar)->call('periksa')->call('simpan')->assertHasNoErrors()->assertRedirect(route('surat-masuk'));
        $this->assertSame(['1', '', ''], SuratMasuk::orderBy('nomor_urut')->pluck('nomor_surat')->all());
    }

    public function test_hari_libur_bukan_hari_kerja(): void
    {
        $jumat = Carbon::parse('2026-07-03');
        $this->travelTo($jumat->copy()->setTime(10, 0));
        $s = $this->surat();
        $this->actingAs($this->akun('admin'));
        // Rabu 1 Juli ada di luar rentang; Sabtu dan Minggu dilewati.
        $h = LW::test(Livewire\HalamanPengaturan::class)->set('tab', 'libur')->assertSee('Belum ada hari libur 2026')
            ->call('bukaForm', 'libur')->call('simpanForm')->assertHasErrors(['nama', 'tanggal'])
            ->set('nama', 'Libur Uji')->set('tanggal', '2026-07-08')->set('sampai', '2026-07-07')->call('simpanForm')->assertHasErrors('sampai')
            ->set('sampai', '2026-09-08')->call('simpanForm')->assertHasErrors('sampai')
            ->set('sampai', '2026-07-13')->call('simpanForm')->assertHasNoErrors()->assertDispatched('surat-berubah')->assertSee('Libur Uji');
        $this->assertSame(['2026-07-08', '2026-07-09', '2026-07-10', '2026-07-13'], HariLibur::orderBy('tanggal')->toBase()->pluck('tanggal')->all());
        $h->call('bukaForm', 'libur')->set('nama', 'Lagi')->set('tanggal', '2026-07-08')->call('simpanForm')->assertHasErrors('tanggal')
            ->set('tanggal', '2026-07-11')->call('simpanForm')->assertHasErrors('tanggal')
            ->set('tanggal', '2026-07-01')->call('simpanForm')->assertHasNoErrors();
        foreach (['2026-07-07' => 2, '2026-07-08' => 2, '2026-07-13' => 2, '2026-07-14' => 3, '2026-07-20' => 7] as $sampai => $n) {
            $this->assertSame($n, HariKerja::lewat($jumat, Carbon::parse($sampai)), $sampai);
        }
        foreach (['2026-07-13' => 0, '2026-07-14' => 1] as $hari => $n) {
            $this->travelTo(Carbon::parse("$hari 09:00"));
            $this->assertSame($n, HariKerja::perluPerhatian()->count(), $hari);
        }
        $h->call('hapusLibur', HariLibur::where('tanggal', '2026-07-08')->sole()->id);
        $this->assertSame(4, HariKerja::lewat($s->langkah_terakhir_pada));
        $this->assertSame(['tambah', 'tambah', 'hapus_libur'], LogAktivitas::where('jenis', 'pengaturan')->orderBy('id')->pluck('aksi')->all());
        $this->get(route('pengaturan', ['tab' => 'log']))->assertOk()->assertSee('Hari libur dihapus');
    }

    public function test_hari_kerja_dan_dashboard(): void
    {
        $jumat = Carbon::parse('2026-07-03');
        $this->assertSame(1, HariKerja::lewat($jumat, Carbon::parse('2026-07-06')));
        $this->assertSame(0, HariKerja::lewat($jumat, Carbon::parse('2026-07-05')));
        $this->assertSame(11, HariKerja::lewat($jumat, Carbon::parse('2026-07-20')));
        $this->travelTo(Carbon::parse('2026-07-03 10:00'));
        $u = $this->akun();
        $s = $this->surat('dicatat', $u, ['pengirim' => 'Pengirim Tertahan']);
        foreach (['2026-07-07' => 0, '2026-07-08' => 1, '2026-07-10' => 1, '2026-07-13' => 1] as $hari => $n) {
            $this->travelTo(Carbon::parse("$hari 09:00"));
            $this->assertSame($n, HariKerja::perluPerhatian()->count(), $hari);
        }
        $this->assertTrue(HariKerja::merah(HariKerja::lewat($s->langkah_terakhir_pada)));
        $this->actingAs($u)->get('/')->assertOk()->assertSee('Pengirim Tertahan')->assertSee('Terlambat 6 hari')->assertSee('Belum pernah ada pencadangan');
        foreach (['/surat-masuk', '/surat-turun', '/surat-keluar', '/rekap'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_backup_gagal_dan_batas_tiga_puluh(): void
    {
        Pengaturan::simpan(['folder_backup' => 'Q:\\tidak-ada']);
        $this->assertSame('gagal', Backup::jalankan()->status);
        $this->assertStringContainsString('gagal', Backup::peringatan());
        Pengaturan::simpan(['folder_backup' => $this->kerja.'/backup']);
        File::ensureDirectoryExists($this->kerja.'/backup');
        for ($i = 1; $i <= 31; $i++) {
            touch(sprintf('%s/backup/SPORTA-2020-01-%02d_080000.zip', $this->kerja, $i));
        }
        file_put_contents($this->kerja.'/backup/milik-orang-lain.zip', 'x');
        $c = Backup::jalankan();
        $this->assertSame('berhasil', $c->status, (string) $c->pesan);
        $this->assertNull(Backup::peringatan());
        $this->assertCount(30, File::glob($this->kerja.'/backup/SPORTA-*.zip'));
        $this->assertFileExists($this->kerja.'/backup/milik-orang-lain.zip');
        $this->assertFileExists($c->berkas);
        CatatanBackup::query()->update(['mulai' => now()->subDays(4)]);
        $this->assertStringContainsString('lebih dari 3 hari', Backup::peringatan());
    }

    public function test_logo_login_tampil_bila_ada_dan_admin_dapat_menggantinya(): void
    {
        $admin = $this->akun('admin');
        $this->get('/masuk')->assertOk()->assertDontSee('/aset/logo', false)->assertDontSee('class="garis"', false)->assertDontSee('tempat', false);
        $this->get('/aset/logo-dispora')->assertNotFound();
        imagepng(imagecreatetruecolor(40, 40), $this->kerja.'/bawaan/logo-dispora.png');
        $this->get('/masuk')->assertSee('/aset/logo-dispora', false)->assertDontSee('/aset/logo?', false)->assertSee('class="garis"', false);
        imagepng(imagecreatetruecolor(30, 40), $this->kerja.'/bawaan/logo-medan.png');
        $this->get('/masuk')->assertSee('/aset/logo-dispora', false)->assertSee('/aset/logo?', false);
        $isi = fn (string $jenis) => file_get_contents($this->get("/aset/$jenis")->assertOk()->baseResponse->getFile()->getPathname());
        $this->assertSame(file_get_contents($this->kerja.'/bawaan/logo-medan.png'), $isi('logo'));

        $this->actingAs($admin);
        $baru = UploadedFile::fake()->image('dispora.png', 90, 30);
        $asli = file_get_contents($baru->getPathname());
        \Livewire\Livewire::test(\App\Livewire\HalamanPengaturan::class)->set('logo_dispora', $baru)->call('simpanKop')->assertHasNoErrors();
        $this->assertSame($asli, $isi('logo-dispora'));
        $this->assertSame(file_get_contents($this->kerja.'/bawaan/logo-medan.png'), $isi('logo'));
        \Livewire\Livewire::test(\App\Livewire\HalamanPengaturan::class)->call('hapusAset', 'logo_dispora');
        $this->assertSame(file_get_contents($this->kerja.'/bawaan/logo-dispora.png'), $isi('logo-dispora'));
    }

    public function test_foto_gedung_menggantikan_pemandangan_login(): void
    {
        $this->akun('admin');
        $this->get('/masuk')->assertOk()->assertDontSee('/aset/foto', false);
        imagepng(imagecreatetruecolor(72, 48), $this->kerja.'/bawaan/gedung-dispora.png');
        $this->get('/masuk')->assertOk()->assertSee('/aset/foto', false);
        $this->get('/aset/foto')->assertOk()->assertHeader('Content-Type', 'image/webp');
    }
}
