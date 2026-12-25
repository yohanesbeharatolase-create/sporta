<?php

namespace Tests\Feature;

use App\Livewire;
use App\Models\LogAktivitas;
use App\Models\SuratKeluar;
use App\Models\SuratMasuk;
use App\Models\User;
use App\Services\LayananSuratKeluar;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire as LW;
use Tests\TestCase;

class AksesTest extends TestCase
{
    public function test_akun_pertama_hanya_sekali(): void
    {
        $this->get('/masuk')->assertRedirect(route('akun-pertama'));
        LW::test(Livewire\AkunPertama::class)->fill(['nama' => 'Kepala TU', 'username' => 'admin1', 'password' => 'pendek', 'password_confirmation' => 'pendek'])->call('buat')->assertHasErrors('password')
            ->fill(['password' => 'cukup-panjang', 'password_confirmation' => 'cukup-panjang'])->call('buat')->assertRedirect(route('dashboard'));
        $this->assertTrue(User::sole()->admin());
        auth()->logout();
        $this->get('/akun-pertama')->assertNotFound();
        $this->get('/masuk')->assertOk()->assertSee('Masuk ke SPORTA');
    }

    public function test_login_dibatasi_lima_kali_gagal(): void
    {
        $u = $this->akun();
        $f = LW::test(Livewire\Masuk::class)->set('username', $u->username);
        for ($i = 0; $i < 5; $i++) {
            $f->set('password', 'salah')->call('masuk')->assertSee('salah');
        }
        $f->set('password', 'rahasia-uji')->call('masuk')->assertSee('Terlalu banyak percobaan');
        $this->assertGuest();
        $this->travel(61)->seconds();
        $f->set('password', 'rahasia-uji')->call('masuk')->assertRedirect();
        $this->assertAuthenticated();
    }

    public function test_tamu_dan_akun_nonaktif_ditolak(): void
    {
        $s = $this->surat('dicatat', null, [], 'PPO', $this->pdf());
        $this->get('/')->assertRedirect('/beranda');
        foreach (['/surat-masuk', '/rekap', '/ekspor/excel', '/ekspor/zip', "/scan/masuk/$s->id/surat", "/cetak/disposisi/$s->id"] as $url) {
            $this->get($url)->assertRedirect('/masuk');
        }
        $u = $this->akun();
        $u->update(['aktif' => false]);
        $this->actingAs($u)->get('/')->assertRedirect('/masuk');
        LW::test(Livewire\Masuk::class)->set('username', $u->username)->set('password', 'rahasia-uji')->call('masuk')->assertHasErrors('username');
    }

    public function test_halaman_depan_hanya_untuk_tamu(): void
    {
        // Sebelum ada akun, yang pertama dibuka tetap pembuatan akun pertama.
        $this->get('/beranda')->assertRedirect(route('akun-pertama'));
        $u = $this->akun();
        $unit = \App\Models\Unit::where('aktif', true)->first();
        $rahasia = $this->surat('dicatat', $u);
        $this->get('/beranda')->assertOk()->assertSee(route('login'))->assertSee(route('daftar'))->assertSee($unit->nama)
            ->assertSee(route('surat-masuk', ['unit' => $unit->id]))->assertDontSee($rahasia->perihal)->assertDontSee($rahasia->pengirim);
        $unit->update(['aktif' => false]);
        $this->get('/beranda')->assertOk()->assertDontSee($unit->nama);
        // Pencarian dari halaman depan dilanjutkan setelah masuk.
        $this->get('/surat-masuk?cari=undangan')->assertRedirect('/masuk');
        LW::test(Livewire\Masuk::class)->set('username', $u->username)->set('password', 'rahasia-uji')->call('masuk')->assertRedirect(url('/surat-masuk?cari=undangan'));
        $this->actingAs($u)->get('/beranda')->assertRedirect();
    }

    public function test_pendaftaran_baru_dapat_dipakai_setelah_disetujui_admin(): void
    {
        $this->get('/daftar')->assertRedirect(route('akun-pertama'));
        // Akun pertama harus Admin, jadi form yang terlanjur terbuka tidak boleh membuatnya.
        $sementara = $this->akun('admin');
        $f = LW::test(Livewire\Daftar::class);
        $sementara->delete();
        $f->call('daftar')->assertForbidden();
        LogAktivitas::query()->toBase()->delete();
        $admin = $this->akun('admin');
        $isi = ['nama' => 'Rina', 'username' => 'rina', 'password' => 'rahasia-rina', 'password_confirmation' => 'rahasia-rina'];
        LW::test(Livewire\Daftar::class)->fill(['username' => $admin->username] + $isi)->call('daftar')->assertHasErrors('username')
            ->fill(['password_confirmation' => 'beda'] + $isi)->call('daftar')->assertHasErrors('password');
        // Role dan keadaan tidak dapat dititipkan dari form.
        LW::test(Livewire\Daftar::class)->fill($isi)->call('daftar')->assertHasNoErrors()->assertRedirect(route('login'));
        LW::test(Livewire\Daftar::class)->fill(['nama' => 'Budi', 'username' => 'budi'] + $isi)->call('daftar')->assertHasNoErrors();
        [$rina, $budi] = [User::where('username', 'rina')->sole(), User::where('username', 'budi')->sole()];
        $this->assertSame(['umum', false, true], [$rina->role, $rina->aktif, $rina->menunggu]);

        $masuk = fn (string $pw) => LW::test(Livewire\Masuk::class)->set('username', 'rina')->set('password', $pw)->call('masuk');
        $masuk('rahasia-rina')->assertHasErrors('username')->assertSee('belum disetujui Admin');
        $masuk('salah-sekali')->assertHasErrors('username')->assertDontSee('belum disetujui');
        $this->assertGuest();

        $this->actingAs($this->akun());
        LW::test(Livewire\Lonceng::class)->assertDontSee('menunggu persetujuan');
        LW::test(Livewire\HalamanPengaturan::class)->assertForbidden();
        $this->actingAs($admin);
        LW::test(Livewire\Lonceng::class)->assertSee('2 akun menunggu persetujuan');
        $h = LW::test(Livewire\HalamanPengaturan::class)->set('tab', 'akun')->assertSee('Setujui')
            ->call('ubahAktif', 'akun', $rina->id)->call('tolakAkun', $budi->id)->assertDontSee('Setujui');
        $this->assertSame([true, false], [$rina->refresh()->aktif, $rina->menunggu]);
        $this->assertModelMissing($budi);
        $this->assertSame(['daftar', 'daftar', 'ubah', 'tolak_daftar'], LogAktivitas::where('jenis', 'akun')->where('keterangan', 'not like', '%Admin%')->where('keterangan', 'not like', '%Umum (umum%')->orderBy('id')->pluck('aksi')->all());
        // Akun yang sudah pernah dipakai tidak dapat dihapus lewat Tolak.
        $this->expectException(\Illuminate\Database\Eloquent\ModelNotFoundException::class);
        $h->call('tolakAkun', $rina->id);
    }

    public function test_pendaftaran_dibatasi(): void
    {
        $this->akun('admin');
        $kirim = fn (int $i) => LW::test(Livewire\Daftar::class)->fill(['nama' => "Orang $i", 'username' => "orang$i", 'password' => 'rahasia-uji', 'password_confirmation' => 'rahasia-uji'])->call('daftar');
        foreach (range(1, 5) as $i) {
            $kirim($i)->assertHasNoErrors();
        }
        $kirim(6)->assertHasErrors('nama');
        $this->assertSame(5, User::where('menunggu', true)->count());
    }

    public function test_petugas_mengganti_password_sendiri(): void
    {
        [$u, $lain] = [$this->akun(), $this->akun()];
        // Tombolnya di Pengaturan, bukan di menu kiri. Umum hanya mendapat bagian akunnya sendiri.
        $this->actingAs($u)->get('/')->assertOk()->assertDontSee('Ganti Kata Sandi')->assertSee(route('akun-saya'))->assertDontSee(route('pengaturan'));
        $this->get(route('akun-saya'))->assertOk()->assertSee('Ganti Kata Sandi')->assertSee($u->username)->assertDontSee('Akun Petugas');
        $isi = ['password_lama' => 'rahasia-uji', 'password_baru' => 'baru-sekali', 'password_baru_confirmation' => 'baru-sekali'];
        $f = LW::test(Livewire\FormPassword::class)->call('mulai')->assertSet('buka', true)
            ->fill(['password_baru' => 'pendek', 'password_baru_confirmation' => 'pendek'] + $isi)->call('simpan')->assertHasErrors('password_baru')
            ->fill(['password_baru_confirmation' => 'beda-isinya'] + $isi)->call('simpan')->assertHasErrors('password_baru')
            ->fill(['password_baru' => 'rahasia-uji', 'password_baru_confirmation' => 'rahasia-uji'] + $isi)->call('simpan')->assertHasErrors('password_baru')
            ->fill(['password_lama' => 'bukan-ini'] + $isi)->call('simpan')->assertHasErrors('password_lama');
        $this->assertTrue(Hash::check('rahasia-uji', $u->refresh()->password));
        $f->fill($isi)->call('simpan')->assertHasNoErrors()->assertSet('buka', false)->assertSet('password_baru', '')->assertDispatched('notif');
        $this->assertTrue(Hash::check('baru-sekali', $u->refresh()->password));
        $this->assertTrue(Hash::check('rahasia-uji', $lain->refresh()->password));
        // Sesi yang mengganti tetap masuk.
        $this->get('/')->assertOk();
        $log = LogAktivitas::where('user_id', $u->id)->where('jenis', 'akun')->sole();
        $this->assertStringContainsString('kata sandi diganti', $log->keterangan);
        $this->assertStringNotContainsString('baru-sekali', $log->keterangan);
        // Tebakan dibatasi, juga bila tebakan keenam benar.
        $f->call('mulai');
        for ($i = 0; $i < 5; $i++) {
            $f->fill(['password_lama' => "tebak-$i", 'password_baru' => 'lain-lagi', 'password_baru_confirmation' => 'lain-lagi'])->call('simpan')->assertHasErrors('password_lama');
        }
        $f->set('password_lama', 'baru-sekali')->call('simpan')->assertHasErrors('password_lama')->assertSee('Terlalu banyak percobaan');
        $this->assertTrue(Hash::check('baru-sekali', $u->refresh()->password));
    }

    public function test_umum_ditolak_di_halaman_dan_aksi_admin(): void
    {
        $s = $this->surat();
        $this->actingAs($this->akun());
        $this->get('/pengaturan')->assertForbidden();
        $this->get('/impor')->assertForbidden();
        $this->get('/ekspor/zip?rahasia=1')->assertForbidden();
        LW::test(Livewire\HalamanPengaturan::class)->assertForbidden();
        LW::test(Livewire\DialogKonfirmasi::class)->call('mulai', 'hapus', [$s->id])->assertForbidden();
        LW::test(Livewire\FormSuratMasuk::class)->call('mulai', $s->id)->assertForbidden();
        LW::test(Livewire\FormHasil::class)->call('mulai', $s->id, true)->assertForbidden();
        $this->get(route('surat-masuk.detail', $s))->assertOk()->assertDontSee('Khusus Admin')->assertDontSee('Koreksi Data');
        $this->flushSession();
        $this->actingAs($this->akun('admin'))->get('/pengaturan')->assertOk()->assertSee('Ganti Kata Sandi')->assertSee('Akun Petugas');
    }

    public function test_admin_diarahkan_ke_akun_saya_di_pengaturan(): void
    {
        $this->actingAs($this->akun('admin'))->get(route('akun-saya'))->assertRedirect(route('pengaturan', ['tab' => 'saya']));
    }

    public function test_scan_rahasia_hanya_admin_dan_pencatat(): void
    {
        $pencatat = $this->akun();
        $s = $this->surat('dicatat', $pencatat, ['sifat' => 'rahasia'], 'PPO', $this->pdf());
        $url = route('scan.masuk', [$s->id, 'surat']);
        $this->actingAs($this->akun())->get($url)->assertForbidden();
        $this->flushSession();
        $this->actingAs($pencatat)->get($url)->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->flushSession();
        $this->actingAs($this->akun('admin'))->get($url)->assertOk();
    }

    public function test_tipe_file_diperiksa_dari_isinya(): void
    {
        $u = $this->akun();
        $palsu = UploadedFile::fake()->createWithContent('surat.pdf', '<?php echo 1;');
        try {
            $this->surat('dicatat', $u, [], 'PPO', $palsu);
            $this->fail('Berkas palsu diterima');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('scan', $e->errors());
        }
        $this->assertSame(0, SuratMasuk::count());
        try {
            $this->surat('dicatat', $u, [], 'PPO', UploadedFile::fake()->createWithContent('b.pdf', '%PDF-1.4'.str_repeat('x', 20 * 1024 * 1024)));
            $this->fail('Berkas terlalu besar diterima');
        } catch (ValidationException) {
        }
        $this->assertSame('jpg', pathinfo($this->surat('dicatat', $u, [], 'PPO', UploadedFile::fake()->image('a.png.jpg', 50, 50))->scan_surat, PATHINFO_EXTENSION));
    }

    public function test_hanya_komputer_ini_dan_isi_berbahaya_aman(): void
    {
        $this->call('GET', '/masuk', server: ['REMOTE_ADDR' => '192.168.1.20'])->assertForbidden();
        $u = $this->akun();
        $s = $this->surat('dicatat', $u, ['pengirim' => '<script>alert(1)</script>']);
        $this->actingAs($u)->get('/surat-masuk?cari='.urlencode("' OR 1=1 --"))->assertOk()->assertSee('Tidak ada surat yang cocok');
        $this->get('/surat-masuk')->assertDontSee('<script>alert(1)</script>', false);
        $this->get(route('surat-masuk.detail', $s))->assertDontSee('<script>alert(1)</script>', false);
        $this->get('http://jahat.example/masuk')->assertForbidden();
    }

    public function test_admin_aktif_terakhir_tidak_dapat_dinonaktifkan(): void
    {
        $a = $this->akun('admin');
        $this->actingAs($a);
        $h = LW::test(Livewire\HalamanPengaturan::class)->call('ubahAktif', 'akun', $a->id)->assertDispatched('notif', jenis: 'bahaya');
        $h->call('bukaForm', 'akun', $a->id)->set('role', 'umum')->call('simpanForm')->assertHasErrors('role');
        $this->assertTrue($a->refresh()->aktif && $a->admin());
        $this->akun('admin');
        LW::test(Livewire\HalamanPengaturan::class)->call('ubahAktif', 'akun', $a->id);
        $this->assertFalse($a->refresh()->aktif);
    }

    public function test_pengaturan_unit_nomor_dan_kop(): void
    {
        $this->actingAs($this->akun('admin'));
        $h = LW::test(Livewire\HalamanPengaturan::class);
        $h->call('bukaForm', 'unit')->set('nama', 'Sub Bagian Umum')->set('singkat', 'PPO')->call('simpanForm')->assertHasErrors('singkat')
            ->set('singkat', 'Umum')->call('simpanForm')->assertHasNoErrors();
        $h->set('awal_masuk', '120')->call('simpanNomor')->assertHasNoErrors();
        $this->assertSame(120, $this->surat()->nomor_urut);
        $h->set('isi.kop_alamat', 'Alamat uji')->set('logo', UploadedFile::fake()->image('logo.png', 80, 80))->set('foto', UploadedFile::fake()->image('foto.jpg', 2400, 1200))->call('simpanKop')->assertHasNoErrors();
        $this->get('/aset/logo')->assertOk()->assertHeader('Content-Type', 'image/png');
        $foto = $this->get('/aset/foto')->assertOk()->baseResponse->getFile();
        $this->assertSame([1920, 960], array_slice(getimagesize($foto->getPathname()), 0, 2));
        $this->assertLessThan(400 * 1024, $foto->getSize());
    }

    public function test_surat_keluar(): void
    {
        $u = $this->akun();
        $this->actingAs($u);
        $f = LW::test(Livewire\FormSuratKeluar::class)->call('mulai')->set('kode', '400.4');
        $tahun = now()->year;
        $f->assertSet('nomor_surat', "400.4 / 1 / DISPORA / $tahun")->set('tujuan', 'KONI')->set('perihal', 'Balasan')->call('simpan')->assertHasNoErrors();
        $f->call('mulai')->assertSet('nomor_surat', "400.4 / 2 / DISPORA / $tahun")->set('nomor_surat', "400.4/1/dispora/$tahun")->set('tujuan', 'X')->set('perihal', 'Y')->call('simpan')->assertHasErrors('nomor_surat');
        $this->assertSame(1, SuratKeluar::count());
        $s = SuratKeluar::sole();
        $this->get('/surat-keluar')->assertOk()->assertSee('Balasan');
        $this->get(route('cetak.tanda-terima-keluar', $s))->assertOk()->assertHeader('Content-Type', 'application/pdf');
        app(LayananSuratKeluar::class)->hapus($s->id, 'Salah nomor', $this->akun('admin'));
        $f->call('mulai')->assertSet('nomor_surat', "400.4 / 2 / DISPORA / $tahun");
    }
}
