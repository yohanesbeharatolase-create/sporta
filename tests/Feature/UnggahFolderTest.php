<?php

namespace Tests\Feature;

use App\Livewire\UnggahFolder;
use App\Models\Pengaturan;
use App\Models\SuratMasuk;
use App\Models\User;
use App\Services\Baca\GabungGambar;
use App\Services\Baca\PembacaanScan;
use App\Services\Berkas;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;
use Tests\TestCase;

class UnggahFolderTest extends TestCase
{
    /** Mengunggah satu file seperti yang dilakukan layar, lalu memasang hasil bacanya. */
    private function unggah(User $u, string $nama, int $urut, ?array $isian = [], ?UploadedFile $scan = null, string $jenis = 'folder'): string
    {
        $this->flushSession(); // Berganti petugas berarti sesi baru.
        $id = $this->actingAs($u)->postJson(route('unggah-folder'), ['scan' => $scan ?? $this->pdf($nama), 'nama' => $nama, 'urut' => $urut, 'jenis' => $jenis])
            ->assertOk()->json('id');
        if ($isian !== null) {
            file_put_contents(PembacaanScan::folder($id).'/hasil.json', json_encode(['status' => 'selesai', 'isian' => array_map(fn ($n) => ['nilai' => $n, 'yakin' => $n !== 'Ragu'], $isian)]));
        }

        return $id;
    }

    private function isian(string $nomor, array $ganti = []): array
    {
        return $ganti + ['pengirim' => 'KONI Kota Medan', 'tanggal_surat' => today()->format('Y-m-d'), 'nomor_surat' => $nomor, 'perihal' => 'Undangan', 'sifat' => 'penting'];
    }

    public function test_banyak_surat_diperiksa_lalu_disimpan_urut_folder(): void
    {
        $u = $this->akun();
        $dua = $this->unggah($u, 'map/2.pdf', 2, $this->isian('02'));
        $satu = $this->unggah($u, 'map/1.pdf', 1, $this->isian('01'));
        $kurang = $this->unggah($u, 'map/3.pdf', 3, ['pengirim' => 'Ragu']);
        $this->assertSame(0, SuratMasuk::count(), 'Mengunggah belum mencatat surat.');

        $t = Livewire::test(UnggahFolder::class);
        $this->assertSame([$satu, $dua, $kurang], array_keys($t->get('baris')));
        $this->assertSame(['pengirim'], $t->get("baris.$kurang.ragu"));
        $t->assertSee('Isian kuning kurang jelas terbaca')->call('simpan');
        $this->assertSame(0, SuratMasuk::count(), 'Tidak ada yang tersimpan tanpa dicentang.');

        $t->call('centangLengkap')->assertSet("baris.$kurang.pilih", false)
            ->set("baris.$kurang.pilih", true)->call('simpan')
            ->assertHasErrors(["baris.$kurang.perihal", "baris.$kurang.tanggal_surat"]);
        $surat = SuratMasuk::orderBy('nomor_urut')->get();
        $this->assertSame(['01', '02'], $surat->pluck('nomor_surat')->all());
        $this->assertSame([1, 2], $surat->pluck('nomor_urut')->all());
        $this->assertSame('penting', $surat[0]->sifat->value);
        $this->assertTrue($surat->every(fn ($s) => Berkas::ada($s->scan_surat) && $s->dicatat_oleh === $u->id));
        $this->assertDirectoryDoesNotExist(PembacaanScan::folder($satu));
        $this->assertSame([$kurang], array_keys($t->get('baris')), 'Yang belum lengkap tetap di layar.');

        $t->set("baris.$kurang.perihal", 'Data atlet')->set("baris.$kurang.tanggal_surat", today()->format('Y-m-d'))->call('simpan')->assertHasNoErrors();
        $this->assertSame(3, SuratMasuk::count());
    }

    public function test_satu_file_dan_perbaikan_tidak_hilang_saat_halaman_dibuka_lagi(): void
    {
        $u = $this->akun();
        $id = $this->unggah($u, 'satu.pdf', 1, $this->isian('9'));
        Livewire::test(UnggahFolder::class)->set("baris.$id.perihal", 'Diperbaiki petugas');
        Livewire::test(UnggahFolder::class)->assertSet("baris.$id.perihal", 'Diperbaiki petugas')->set("baris.$id.pilih", true)->call('simpan')->assertHasNoErrors();
        $this->assertSame('Diperbaiki petugas', SuratMasuk::sole()->perihal);
    }

    public function test_surat_kembar_diperingatkan_sebelum_disimpan(): void
    {
        $u = $this->akun();
        $this->surat('dicatat', $u, ['nomor_surat' => '77']);
        $lama = $this->unggah($u, 'a.pdf', 1, $this->isian('77'));
        $b = $this->unggah($u, 'b.pdf', 2, $this->isian('78'));
        $c = $this->unggah($u, 'c.pdf', 3, $this->isian('78'));
        $t = Livewire::test(UnggahFolder::class)->assertSee('sudah tercatat')->assertSee('Sama dengan surat lain di daftar ini: b.pdf')
            ->call('centangLengkap')->assertSet("baris.$lama.pilih", false)->assertSet("baris.$b.pilih", true)->assertSet("baris.$c.pilih", false);
        // Tercatat oleh petugas lain setelah dicentang: centangnya dilepas, bukan langsung tersimpan dua kali.
        $this->surat('dicatat', $u, ['nomor_surat' => '78']);
        $t->call('simpan')->assertSet("baris.$b.pilih", false);
        $this->assertSame(2, SuratMasuk::count());
        $t->set("baris.$b.pilih", true)->call('simpan');
        $this->assertSame(3, SuratMasuk::count(), 'Boleh disimpan setelah peringatannya terlihat.');
    }

    public function test_isian_yang_kurang_yakin_tidak_ikut_tercentang_otomatis(): void
    {
        $id = $this->unggah($this->akun(), 'a.pdf', 1, $this->isian('1', ['perihal' => 'Ragu']));
        Livewire::test(UnggahFolder::class)->call('centangLengkap')->assertSet("baris.$id.pilih", false)
            ->set("baris.$id.perihal", 'Sudah dicocokkan')->assertSet("baris.$id.ragu", [])
            ->call('centangLengkap')->assertSet("baris.$id.pilih", true);
    }

    public function test_file_tidak_sah_ditolak_dan_batas_jumlah_dijaga(): void
    {
        $this->actingAs($u = $this->akun());
        $kirim = fn ($scan) => $this->postJson(route('unggah-folder'), ['scan' => $scan, 'nama' => 'x', 'urut' => 1, 'jenis' => 'folder']);
        $kirim(UploadedFile::fake()->createWithContent('palsu.pdf', '<?php echo 1;'))->assertStatus(422);
        config(['sporta.maks_folder' => 1]);
        $kirim($this->pdf())->assertOk();
        $kirim($this->pdf())->assertStatus(422);
        $this->assertCount(1, PembacaanScan::daftarFolder($u));
    }

    public function test_hanya_pengunggah_yang_dapat_melihat_dan_menyimpan(): void
    {
        $this->get(route('surat-masuk.unggah'))->assertRedirect(route('login'));
        $this->post(route('unggah-folder'))->assertRedirect(route('login'));
        $id = $this->unggah($this->akun(), 'rahasia-orang.pdf', 1, $this->isian('5'));
        $halaman = [$this->unggah($this->akun(), '1.png', 1, null, UploadedFile::fake()->image('1.png'), 'halaman'), $id];

        $this->flushSession();
        $this->actingAs($this->akun('admin'));
        $this->get(route('surat-masuk.unggah'))->assertOk()->assertDontSee('rahasia-orang');
        $this->postJson(route('unggah-folder.gabung'), ['id' => $halaman, 'nama' => 'x'])->assertNotFound();
        $t = Livewire::test(UnggahFolder::class)->call('muat', $id)->assertSet('baris', []);
        $t->call('buang', $id);
        $this->assertDirectoryExists(PembacaanScan::folder($id));
    }

    public function test_beberapa_gambar_menjadi_satu_surat(): void
    {
        $u = $this->akun();
        $h = [$this->unggah($u, '1.jpg', 1, null, UploadedFile::fake()->image('1.jpg', 600, 800), 'halaman'),
            $this->unggah($u, '2.png', 2, null, UploadedFile::fake()->image('2.png', 800, 600), 'halaman')];
        $this->assertSame([], PembacaanScan::daftarFolder($u), 'Halaman lepas belum menjadi surat.');
        $id = $this->postJson(route('unggah-folder.gabung'), ['id' => $h, 'nama' => 'surat (2 halaman)'])->assertOk()->json('id');
        $this->assertSame('pdf', Berkas::ekstensiAsli(PembacaanScan::sumber($id)));
        $this->assertStringContainsString('/Count 2', file_get_contents(PembacaanScan::sumber($id)));
        $this->assertSame([$id], array_keys(PembacaanScan::daftarFolder($u)));
        $this->assertDirectoryDoesNotExist(PembacaanScan::folder($h[0]));
        $this->assertSame([], glob(config('sporta.folder_baca').'/gabung-*'));

        file_put_contents(PembacaanScan::folder($id).'/hasil.json', json_encode(['status' => 'gagal', 'alasan' => 'kosong']));
        Livewire::test(UnggahFolder::class)->assertSee('Isi secara manual')
            ->set("baris.$id.pengirim", 'Warga')->set("baris.$id.perihal", 'Izin')->set("baris.$id.tanggal_surat", today()->format('Y-m-d'))
            ->set("baris.$id.pilih", true)->call('simpan')->assertHasNoErrors();
        $this->assertStringEndsWith('.pdf', SuratMasuk::sole()->scan_surat);
    }

    public function test_foto_miring_ditegakkan_saat_digabung(): void
    {
        UploadedFile::fake()->image('x.jpg', 80, 40)->move($this->kerja, 'x.jpg');
        // Catatan arah EXIF 6: foto harus diputar seperempat lingkaran.
        $exif = "Exif\0\0MM\0*\0\0\0\x08\0\x01\x01\x12\0\x03\0\0\0\x01\0\x06\0\0\0\0\0\0";
        $jpg = file_get_contents($this->kerja.'/x.jpg');
        file_put_contents($this->kerja.'/x.jpg', substr($jpg, 0, 2)."\xFF\xE1".pack('n', strlen($exif) + 2).$exif.substr($jpg, 2));
        GabungGambar::pdf([$this->kerja.'/x.jpg'], $this->kerja.'/x.pdf');
        $this->assertStringContainsString('/Width 40/Height 80', file_get_contents($this->kerja.'/x.pdf'));
    }

    public function test_tetap_jalan_bila_baca_scan_dimatikan(): void
    {
        Pengaturan::simpan(['baca_scan' => '0']);
        $id = $this->unggah($this->akun(), 'a.pdf', 1, null);
        Livewire::test(UnggahFolder::class)->assertSet("baris.$id.pengirim", '')->assertDontSee('Pembacaan dilewati');
    }
}
