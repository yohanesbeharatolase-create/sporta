<?php

namespace Tests\Feature;

use App\Livewire\FormSuratMasuk;
use App\Livewire\HalamanPengaturan;
use App\Models\Pengaturan;
use App\Models\SuratMasuk;
use App\Services\Baca\HentiBaca;
use App\Services\Baca\PembacaanScan;
use App\Services\Baca\PembacaScan;
use App\Services\Baca\PengenalSurat;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class BacaScanTest extends TestCase
{
    /** Baris teks menjadi kata beserta letaknya, seperti keluaran pembaca PDF. */
    private function kenali(string $surat, array $tersimpan = []): array
    {
        $baris = [];
        foreach (explode("\n", $surat) as $y => $isi) {
            preg_match_all('/\S+/u', $isi, $m, PREG_OFFSET_CAPTURE);
            if ($m[0]) {
                $baris[] = ['y' => $y, 'celah' => 2.5, 'kata' => array_map(fn ($k) => ['x' => $k[1], 'x2' => $k[1] + strlen($k[0]), 't' => $k[0], 'c' => 100.0], $m[0])];
            }
        }

        return array_map(fn ($x) => $x['nilai'], (new PengenalSurat($tersimpan, Carbon::parse('2026-12-24')))->kenali($baris));
    }

    /** File sungguhan di folder tes: UploadedFile palsu hilang begitu tidak dipegang. */
    private function berkas(string $isi = 'uji'): string
    {
        file_put_contents($f = $this->kerja.'/'.uniqid().'.pdf', "%PDF-1.4\n1 0 obj<</Type/Catalog>>endobj\n%$isi\n%%EOF");

        return $f;
    }

    private function surat1(array $ganti = []): string
    {
        return strtr(<<<'S'
                    PEMERINTAH KOTA MEDAN
                      DINAS PENDIDIKAN
              Jalan Contoh No. 1 Medan 20123

Nomor    : 421.3/11.a/DISDIK/2026                      Medan, 23 Desember 2026
Sifat    : Penting
Hal      : Permohonan Data Atlet                       Kepada Yth.
           Pelajar Tahun 2026                          Kepala Dinas Pemuda dan Olahraga

     Dengan hormat, kami mengundang Bapak/Ibu pada:
     Hari/Tanggal : Kamis, 31 Desember 2026
     Pendaftaran ditutup tanggal 28/12/2026 di Medan.
S, $ganti);
    }

    public function test_isian_dikenali_dan_tanggal_acara_tidak_tertukar(): void
    {
        $this->assertEquals(['pengirim' => 'Dinas Pendidikan Kota Medan', 'nomor_surat' => '421.3/11.a/DISDIK/2026', 'tanggal_surat' => '2026-12-23',
            'perihal' => 'Permohonan Data Atlet Pelajar Tahun 2026', 'sifat' => 'penting'], $this->kenali($this->surat1()));
        foreach (['23-12-2026', '23/12/2026', '23 Des 2026'] as $t) {
            $this->assertSame('2026-12-23', $this->kenali($this->surat1(['23 Desember 2026' => $t]))['tanggal_surat'] ?? null, $t);
        }
    }

    public function test_yang_tidak_tertulis_dibiarkan_kosong(): void
    {
        $x = $this->kenali($this->surat1(['Nomor    : 421.3/11.a/DISDIK/2026' => 'Nomor    : 421.3/       /DISDIK/2026', 'Medan, 23 Desember 2026' => 'Medan,    Desember 2026', "Sifat    : Penting\n" => '']));
        $this->assertArrayNotHasKey('nomor_surat', $x);
        $this->assertArrayNotHasKey('tanggal_surat', $x, 'Tanggal acara tidak boleh menjadi tanggal surat.');
        $this->assertArrayNotHasKey('sifat', $x);
        $this->assertSame([], $this->kenali("Kepada Yth.\nKepala Dinas Pemuda dan Olahraga\ndi Medan"));
    }

    public function test_pengirim_dicocokkan_dengan_yang_tersimpan(): void
    {
        $this->assertSame('DINAS PENDIDIKAN Kota Medan', $this->kenali($this->surat1(), ['DINAS PENDIDIKAN Kota Medan'])['pengirim']);
        $sekolah = "SMP NEGERI 3 MEDAN\nJalan Contoh No. 1\nNomor : 1/A/2026";
        $this->assertSame('SMP Negeri 3 Medan', $this->kenali($sekolah, ['SMP Negeri 5 Medan'])['pengirim'], 'Sekolah lain tidak boleh dianggap sama.');
    }

    public function test_tulisan_di_dalam_logo_tidak_menjadi_pengirim(): void
    {
        $surat = <<<'S'
                             KOMUNITAS CATUR REMAJA
PERSATUAN CATUR Anu
'TELUK CONTOH                 LINGKUNGAN 07 TELUK CONTOH
                      JL. CONTOH IX LINGK. 7, KEL. TELUK CONTOH, KEC. MEDAN CONTOH
                                                      Medan,    Desember 2026
No       :     /KCR.LK07/XII/2026
Perihal  : Permohonan Bantuan Papan Catur
S;
        $this->assertEquals(['pengirim' => 'Komunitas Catur Remaja Lingkungan 07 Teluk Contoh', 'perihal' => 'Permohonan Bantuan Papan Catur'], $this->kenali($surat));
        $tanpaAlamat = preg_replace('/^ +JL\..*\n/m', '', $surat);
        $this->assertSame('Komunitas Catur Remaja Lingkungan 07 Teluk Contoh', $this->kenali($tanpaAlamat)['pengirim']);
    }

    public function test_dua_bacaan_yang_berbeda_tidak_dianggap_yakin(): void
    {
        $x = fn ($n, $m) => ['nomor_surat' => ['nilai' => $n, 'yakin' => true, 'mutu' => $m]];
        $this->assertTrue(PembacaScan::sepakat([$x('1/A', 90), $x('1/A', 80)])['nomor_surat']['yakin']);
        $beda = PembacaScan::sepakat([$x('1/A', 80), $x('7/A', 90)])['nomor_surat'];
        $this->assertFalse($beda['yakin']);
        $this->assertSame('7/A', $beda['nilai']);
        $this->assertFalse(PembacaScan::sepakat([$x('1/A', 90), []])['nomor_surat']['yakin']);
    }

    public function test_memilih_scan_membuat_folder_privat_dan_tidak_menyimpan_surat(): void
    {
        $this->actingAs($u = $this->akun());
        $jahat = UploadedFile::fake()->createWithContent('a" & del x & ".pdf', "%PDF-1.4\n%uji\n%%EOF");
        $t = Livewire::test(FormSuratMasuk::class)->call('mulai')->set('pengirim', 'Diketik petugas')->set('scan', $jahat)->assertDispatched('baca-siap', baca: true);
        $id = $t->get('bacaId');
        $this->assertTrue(Str::isUuid($id));
        $this->assertEqualsCanonicalizing(['info.json', 'sumber.pdf'], array_map('basename', glob(PembacaanScan::folder($id).'/*')));
        $t->assertSet('pengirim', 'Diketik petugas');
        $this->assertSame(0, SuratMasuk::count());

        $t->call('bacaUlang')->assertDispatched('baca-siap', ulang: true);
        $this->assertNotSame($id, $baru = $t->get('bacaId'));
        $t->call('mulai');
        $this->assertNull(PembacaanScan::sumber($baru) && ! is_file(PembacaanScan::folder($baru).'/buang') ? $baru : null, 'Pembacaan lama harus ditandai untuk dibuang.');
    }

    public function test_file_tidak_sah_ditolak_saat_dipilih(): void
    {
        $this->actingAs($this->akun());
        Livewire::test(FormSuratMasuk::class)->call('mulai')->set('scan', UploadedFile::fake()->createWithContent('x.pdf', '<?php echo 1;'))
            ->assertHasErrors('scan')->assertSet('bacaId', null)->assertSet('scan', null);
    }

    public function test_fitur_dapat_dimatikan(): void
    {
        $this->actingAs($this->akun('admin'));
        Livewire::test(HalamanPengaturan::class)->set('tab', 'baca')->set('isi.baca_scan', '0')->call('simpanBaca')->assertHasNoErrors();
        $this->assertSame('0', Pengaturan::ambil('baca_scan'));
        Livewire::test(FormSuratMasuk::class)->call('mulai')->set('scan', $this->pdf())->assertDispatched('baca-siap', baca: false);
    }

    public function test_hasil_dan_pratinjau_hanya_untuk_pengunggah(): void
    {
        $id = PembacaanScan::mulai($this->berkas(), $u = $this->akun());
        $this->get("/baca-scan/$id")->assertRedirect('/masuk');
        foreach ([$this->akun(), $this->akun('admin')] as $lain) {
            $this->flushSession();
            $this->actingAs($lain)->get("/baca-scan/$id")->assertNotFound();
            $this->get("/baca-scan/$id/pratinjau")->assertNotFound();
            $this->post("/baca-scan/$id/lewati")->assertNotFound();
        }
        $this->flushSession();
        $this->actingAs($u)->get("/baca-scan/$id")->assertOk()->assertJson(['status' => 'jalan']);
        $r = $this->get("/baca-scan/$id/pratinjau")->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringContainsString('no-store', $r->headers->get('Cache-Control'));
        $this->get('/baca-scan/..%2f..%2f.env')->assertNotFound();
        $this->post("/baca-scan/$id/lewati")->assertNoContent();
        $this->get("/baca-scan/$id")->assertJson(['status' => 'gagal']);
    }

    public function test_file_rusak_dan_waktu_habis_memberi_pesan_ramah_tanpa_isi_surat_di_log(): void
    {
        $u = $this->akun();
        config(['logging.default' => 'single', 'logging.channels.single.path' => $log = $this->kerja.'/uji.log']);
        logger()->error('awal');
        $id = PembacaanScan::mulai($this->berkas('ISI RAHASIA SEKALI'), $u);
        PembacaanScan::kerjakan($id, []);
        $this->assertSame(HentiBaca::PESAN['rusak'], PembacaanScan::status($id)['pesan']);
        $this->assertStringContainsString('awal', file_get_contents($log));
        $this->assertStringNotContainsString('ISI RAHASIA', file_get_contents($log));

        config(['sporta.detik_baca' => -10]);
        $id = PembacaanScan::mulai($this->berkas(), $u);
        $this->assertSame(HentiBaca::PESAN['waktu'], PembacaanScan::status($id)['pesan']);
        PembacaanScan::kerjakan($id, []);
        $this->assertSame(HentiBaca::PESAN['waktu'], PembacaanScan::status($id)['pesan']);
    }

    public function test_dibuang_setelah_24_jam_dan_setelah_disimpan(): void
    {
        $u = $this->akun();
        [$lama, $baru] = [PembacaanScan::mulai($this->berkas(), $u), PembacaanScan::mulai($this->berkas(), $u)];
        touch(PembacaanScan::folder($lama), time() - 25 * 3600);
        File::ensureDirectoryExists($bukan = config('sporta.folder_baca').'/bukan-milik-pembaca');
        touch($bukan, time() - 25 * 3600);
        PembacaanScan::bersihkan();
        $this->assertDirectoryDoesNotExist(PembacaanScan::folder($lama));
        $this->assertDirectoryExists(PembacaanScan::folder($baru));
        $this->assertDirectoryExists($bukan);

        $this->actingAs($u);
        $t = Livewire::test(FormSuratMasuk::class)->call('mulai')->fill($this->data())->set('scan', $this->pdf());
        PembacaanScan::kerjakan($id = $t->get('bacaId'), []);
        $t->call('simpan')->assertHasNoErrors();
        $this->assertDirectoryDoesNotExist(PembacaanScan::folder($id));
        $this->assertNotNull(SuratMasuk::first()->scan_surat, 'Scan tetap ikut tersimpan.');
    }

    public function test_scan_gambar_terbaca_dan_file_asli_tidak_berubah(): void
    {
        if (! PembacaScan::siap()) {
            $this->markTestSkipped('Tesseract belum terpasang.');
        }
        require_once base_path('tests/BacaScan/buat.php');
        $c = (require base_path('tests/BacaScan/contoh.php'))['scan-miring'];
        $asal = buat_contoh(str_replace('\\', '/', $this->kerja).'/contoh', 'scan-miring', $c);
        $sidik = hash_file('sha256', $asal);
        $id = PembacaanScan::mulai($asal, $this->akun());
        PembacaanScan::kerjakan($id, []);
        $x = PembacaanScan::status($id);
        $this->assertSame('ocr', $x['cara'] ?? null);
        $this->assertSame('005/0342', $x['isian']['nomor_surat']['nilai']);
        $this->assertSame('2026-12-07', $x['isian']['tanggal_surat']['nilai']);
        $this->assertSame($sidik, hash_file('sha256', $asal));
        $this->assertSame($sidik, hash_file('sha256', PembacaanScan::sumber($id)));
        $this->assertEqualsCanonicalizing(['info.json', 'hasil.json', 'sumber.pdf'], array_map('basename', glob(PembacaanScan::folder($id).'/*')), 'Gambar kerja harus sudah dibuang.');
    }
}
