<?php

namespace Tests\Feature;

use App\Livewire;
use App\Models\IsiScan;
use App\Models\LogAktivitas;
use App\Models\Pengaturan;
use App\Models\PesananNomor;
use App\Models\SuratKeluar;
use App\Models\SuratMasuk;
use App\Models\User;
use App\Services\LayananSuratKeluar;
use App\Services\NomorUrut;
use App\Services\PengindeksScan;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire as LW;
use Tests\TestCase;

/** Kode PRD: RB-1 sampai RB-3, LA-1 sampai LA-4, RN-1, dan CS-1. */
class SampahLogTest extends TestCase
{
    private function lk(): LayananSuratKeluar
    {
        return app(LayananSuratKeluar::class);
    }

    private function keluar(User $u, string $nomor, array $ganti = [], ?int $pesanan = null): SuratKeluar
    {
        return $this->lk()->catat($ganti + ['nomor_surat' => $nomor, 'tanggal_surat' => today()->format('Y-m-d'), 'tujuan' => 'Bappeda', 'perihal' => 'Penyampaian data'], '', false, $u, null, $pesanan)->fresh();
    }

    private function ditolak(string $kunci, callable $f): string
    {
        try {
            $f();
        } catch (ValidationException $e) {
            $this->assertArrayHasKey($kunci, $e->errors());

            return $e->errors()[$kunci][0];
        }
        $this->fail("$kunci seharusnya ditolak");
    }

    public function test_halaman_baru_hanya_untuk_admin(): void
    {
        $s = $this->surat();
        $this->layanan()->hapus($s->id, 'Salah catat', $this->akun('admin'));
        $this->actingAs($u = $this->akun());
        foreach (['surat-terhapus', 'log-aktivitas'] as $r) {
            $this->get("/$r")->assertForbidden();
            $this->get(route('pengaturan', ['tab' => $r === 'surat-terhapus' ? 'terhapus' : 'log']))->assertForbidden();
        }
        LW::test(Livewire\SuratTerhapus::class)->assertForbidden();
        LW::test(Livewire\HalamanLog::class)->assertForbidden();
        LW::test(Livewire\DialogKonfirmasi::class)->call('mulai', 'pulih', [$s->id])->assertForbidden();
        $this->expectException(AuthorizationException::class);
        $this->layanan()->pulihkan($s->id, 'Coba-coba', $u);
    }

    public function test_surat_masuk_pulih_dengan_nomor_status_scan_dan_riwayat_semula(): void
    {
        $admin = $this->akun('admin');
        $s = $this->surat('diterima', null, ['perihal' => 'Perihal yang terhapus'], 'PPO', $this->pdf('ISI'));
        $kolom = ['nomor_urut', 'tahun', 'status', 'scan_surat', 'penerima', 'unit_id', 'hasil'];
        $semula = $s->only($kolom);
        $riwayat = $s->riwayat()->pluck('aksi')->all();
        $this->layanan()->hapus($s->id, 'Salah catat', $admin);

        $this->actingAs($admin);
        $this->get('/surat-terhapus')->assertRedirect(route('pengaturan', ['tab' => 'terhapus']));
        $this->get('/log-aktivitas')->assertRedirect(route('pengaturan', ['tab' => 'log']));
        $this->get(route('pengaturan', ['tab' => 'terhapus']))->assertOk()->assertSee('Perihal yang terhapus')->assertSee('Salah catat')->assertSee($admin->nama);
        LW::test(Livewire\DialogKonfirmasi::class)->call('mulai', 'pulih', [$s->id])->assertSee('Perihal yang terhapus')
            ->call('jalankan')->assertHasErrors('alasan')->set('alasan', 'Ternyata benar')->call('jalankan')->assertHasNoErrors();
        $s = SuratMasuk::findOrFail($s->id);
        $this->assertEquals($semula, $s->only($kolom));
        $this->assertSame([...$riwayat, 'hapus', 'pulih'], $s->riwayat()->pluck('aksi')->all());
        $this->assertSame('Ternyata benar', $s->riwayat->last()->alasan);
        $this->get(route('surat-masuk.detail', $s))->assertOk()->assertSee('Surat dipulihkan');
        $this->get(route('pengaturan', ['tab' => 'terhapus']))->assertOk()->assertDontSee('Perihal yang terhapus');
    }

    public function test_surat_keluar_pulih_kecuali_nomornya_sudah_dipakai(): void
    {
        $admin = $this->akun('admin');
        $a = $this->keluar($admin, 'N / 1');
        $this->lk()->hapus($a->id, 'Salah catat', $admin);
        $b = $this->keluar($admin, 'N/1', ['tujuan' => 'Inspektorat']);

        $this->actingAs($admin);
        $this->get(route('pengaturan', ['tab' => 'terhapus', 'surat' => 'keluar']))->assertOk()->assertSee('Bappeda')->assertSee('Salah catat');
        LW::test(Livewire\DialogKonfirmasi::class)->call('mulai', 'pulih_keluar', [$a->id])->set('alasan', 'Dipakai lagi')->call('jalankan')
            ->assertHasErrors('status')->assertSee("nomor urut $b->nomor_urut/$b->tahun untuk Inspektorat");
        $this->assertSoftDeleted($a);

        $this->lk()->hapus($b->id, 'Salah nomor', $admin);
        $p = $this->lk()->pesan(['nomor_surat' => 'N/1', 'tanggal_surat' => today()->format('Y-m-d'), 'keperluan' => 'Rapat'], '', false, $admin);
        $this->assertStringContainsString('sudah dipesan', $this->ditolak('status', fn () => $this->lk()->pulihkan($a->id, 'Dipakai lagi', $admin)));
        $this->lk()->batalkanPesanan($p->id, 'Tidak jadi', $admin);

        $pulih = $this->lk()->pulihkan($a->id, 'Dipakai lagi', $admin)->fresh();
        $this->assertSame([$a->nomor_urut, 'N / 1', 'n/1', null, null], array_values($pulih->only('nomor_urut', 'nomor_surat', 'kunci_nomor', 'alasan_hapus', 'dihapus_oleh')));
        $this->assertSame(['dicatat', 'hapus', 'pulih'], $pulih->riwayat()->pluck('aksi')->all());
        $this->ditolak('nomor_surat', fn () => $this->keluar($admin, 'n/1'));
    }

    public function test_login_logout_dan_perubahan_pengaturan_tercatat_tanpa_password(): void
    {
        $admin = $this->akun('admin');
        LW::test(Livewire\Masuk::class)->set('username', $admin->username)->set('password', 'PasswordSalah1')->call('masuk')->assertHasErrors('username');
        LW::test(Livewire\Masuk::class)->set('username', 'PasswordSalahTempat')->set('password', 'x')->call('masuk')->assertHasErrors('username');
        LW::test(Livewire\Masuk::class)->set('username', $admin->username)->set('password', 'rahasia-uji')->call('masuk')->assertHasNoErrors();
        $this->assertSame(['login_gagal', 'login_gagal', 'login'], LogAktivitas::where('jenis', 'akses')->orderBy('id')->pluck('aksi')->all());
        $this->assertSame($admin->id, LogAktivitas::where('aksi', 'login')->sole()->user_id);

        $h = LW::test(Livewire\HalamanPengaturan::class)->set('isi.kepala_nama', 'Budi')->call('simpanPejabat')
            ->set('awal_masuk', '120')->call('simpanNomor')
            ->call('bukaForm', 'unit')->set('nama', 'Bidang Uji')->set('singkat', 'Uji')->call('simpanForm')->assertHasNoErrors()
            ->call('bukaForm', 'akun')->set('nama', 'Sari')->set('username', 'sari')->set('password', 'PasswordBaru1')->set('password_confirmation', 'PasswordBaru1')->call('simpanForm')->assertHasNoErrors();
        $sari = User::where('username', 'sari')->sole();
        $h->call('bukaForm', 'password', $sari->id)->set('password', 'PasswordBaru2')->set('password_confirmation', 'PasswordBaru2')->call('simpanForm')->assertHasNoErrors()
            ->call('ubahAktif', 'akun', $sari->id);
        $semua = LogAktivitas::pluck('keterangan')->implode("\n");
        foreach (['Nama Kepala Dinas dari "" menjadi "Budi"', 'Nomor surat masuk berikutnya', 'menjadi 120', 'Unit Bidang Uji', 'Akun Sari (sari, Umum)', 'kata sandi diganti', 'dinonaktifkan', 'Nama pengguna tidak dikenal'] as $teks) {
            $this->assertStringContainsString($teks, $semua);
        }
        foreach (['PasswordSalah', 'PasswordBaru', 'rahasia-uji', '$2y$'] as $teks) {
            $this->assertStringNotContainsString($teks, $semua);
        }
        $jumlah = LogAktivitas::count();
        Pengaturan::simpan(['kepala_nama' => 'Budi', 'kode_keluar' => '005']);
        $this->assertSame($jumlah, LogAktivitas::count(), 'Simpan tanpa perubahan tidak dicatat');

        $this->post(route('keluar'), ['otomatis' => 1])->assertRedirect(route('login'));
        $log = LogAktivitas::latest('id')->first();
        $this->assertSame(['logout', $admin->id], [$log->aksi, $log->user_id]);
        $this->assertStringContainsString('otomatis', $log->keterangan);
    }

    public function test_log_menggabungkan_semua_kegiatan_dan_dapat_disaring(): void
    {
        [$u, $admin] = [$this->akun(), $this->akun('admin')];
        $this->travelTo(now()->subDays(10));
        $lama = $this->surat('dicatat', $u, ['pengirim' => 'Pengirim Lama']);
        $this->travelBack();
        $this->travelTo(now()->subMinutes(2));
        $k = $this->keluar($u, 'K/9', ['tujuan' => 'Tujuan Baru']);
        $this->travelBack();
        $this->layanan()->hapus($lama->id, 'Salah catat', $admin);

        $this->actingAs($admin);
        $isi = fn (array $f) => LogAktivitas::gabungan($f)->get()->map(fn ($r) => "$r->jenis:$r->aksi")->all();
        $this->assertSame(['masuk:hapus', 'keluar:dicatat', 'masuk:dicatat'], array_values(array_filter($isi([]), fn ($x) => ! str_starts_with($x, 'akun'))));
        $this->assertSame(['masuk:hapus'], $isi(['jenis' => 'khusus']));
        $this->assertSame(['keluar:dicatat'], $isi(['jenis' => 'keluar']));
        $this->assertSame(['keluar:dicatat', 'masuk:dicatat'], $isi(['petugas' => $u->id]));
        $this->assertSame(['masuk:dicatat'], $isi(['jenis' => 'masuk', 'sampai' => today()->subDays(5)->format('Y-m-d')]));
        $this->assertSame(['masuk:hapus'], $isi(['jenis' => 'masuk', 'dari' => today()->subDays(5)->format('Y-m-d')]));
        LW::test(Livewire\HalamanLog::class)->assertSee('Pengirim Lama')->assertSee('Tujuan Baru')->assertSee('Salah catat')
            ->set('jenis', 'keluar')->assertDontSee('Pengirim Lama')->assertSee(route('surat-keluar.detail', $k->id))->call('bersihkan')->assertSee('Pengirim Lama');
    }

    public function test_log_tidak_dapat_diubah_atau_dihapus(): void
    {
        LogAktivitas::catat('akses', 'login', 'asli');
        $l = LogAktivitas::where('keterangan', 'asli')->sole();
        foreach ([fn () => $l->update(['keterangan' => 'palsu']), fn () => $l->delete()] as $f) {
            try {
                $f();
                $this->fail('Seharusnya ditolak');
            } catch (\LogicException) {
            }
        }
        $this->assertSame('asli', $l->fresh()->keterangan);
    }

    public function test_nomor_dipesan_lalu_dilengkapi_atau_dibatalkan(): void
    {
        [$u, $admin] = [$this->akun(), $this->akun('admin')];
        $th = now()->year;
        $this->actingAs($u);
        LW::test(Livewire\FormPesanNomor::class)->call('mulai')->set('kode', '005')->call('simpan')->assertHasErrors('keperluan')
            ->set('keperluan', 'Undangan rapat')->call('simpan')->assertHasNoErrors();
        $p = PesananNomor::sole();
        $this->assertSame([1, "005 / 1 / DISPORA / $th"], [$p->nomor_urut, $p->nomor_surat]);
        $this->assertSame(0, SuratKeluar::count());

        // Nomor pesanan tidak dipakai surat lain, dan penghitung sudah maju.
        $this->assertStringContainsString('Undangan rapat', $this->ditolak('nomor_surat', fn () => $this->keluar($u, "005/1/DISPORA/$th")));
        $this->assertSame(2, NomorUrut::berikutnya('keluar', $th));
        $this->ditolak('awal_keluar', fn () => NomorUrut::aturAwal('keluar', $th, 1));

        $this->get(route('surat-keluar'))->assertOk()->assertSee('Undangan rapat')->assertDontSee('batal_pesan');
        $f = LW::test(Livewire\FormSuratKeluar::class)->call('mulai', null, null, $p->id)->assertSet('nomor_surat', $p->nomor_surat)->assertSet('perihal', 'Undangan rapat')
            ->set('tujuan', 'KONI')->set('nomor_surat', 'PALSU/1')->set('tanggal_surat', ($th - 1).'-12-30')->call('simpan')->assertHasErrors('tanggal_surat')
            ->set('tanggal_surat', today()->format('Y-m-d'))->call('simpan')->assertHasNoErrors();
        $s = SuratKeluar::sole();
        $this->assertSame([1, $p->nomor_surat, $s->id], [$s->nomor_urut, $s->nomor_surat, $p->refresh()->surat_keluar_id]);
        $this->ditolak('status', fn () => $this->keluar($u, '-', [], $p->id));
        $this->assertSame(2, $this->keluar($u, 'LAIN/2')->nomor_urut);

        $q = $this->lk()->pesan(['nomor_surat' => 'X/3', 'tanggal_surat' => today()->format('Y-m-d'), 'keperluan' => 'Batal nanti'], '', false, $u);
        LW::test(Livewire\DialogKonfirmasi::class)->call('mulai', 'batal_pesan', [$q->id])->assertForbidden();
        $this->flushSession();
        $this->actingAs($admin);
        LW::test(Livewire\DialogKonfirmasi::class)->call('mulai', 'batal_pesan', [$q->id])->assertSee('X/3')->set('alasan', 'Tidak jadi')->call('jalankan')->assertHasNoErrors();
        $this->ditolak('status', fn () => $this->keluar($u, '-', [], $q->id));
        $this->assertSame(4, $this->keluar($u, 'X/3')->nomor_urut, 'Nomor urut yang batal tidak digunakan kembali');
        $this->assertSame(['pesan', 'pesan', 'batal_pesan'], LogAktivitas::where('jenis', 'nomor')->orderBy('id')->pluck('aksi')->all());
    }

    public function test_isi_scan_dicari_dan_surat_rahasia_tetap_terlindungi(): void
    {
        [$pencatat, $lain, $admin] = [$this->akun(), $this->akun(), $this->akun('admin')];
        $biasa = $this->surat('dicatat', $pencatat, [], 'PPO', $this->pdf('A'));
        $rahasia = $this->surat('dicatat', $pencatat, ['sifat' => 'rahasia'], 'PPO', $this->pdf('B'));
        $k = $this->lk()->catat(['nomor_surat' => 'S/1', 'tanggal_surat' => today()->format('Y-m-d'), 'tujuan' => 'KONI', 'perihal' => 'Data', 'sifat' => 'rahasia'], '', false, $pencatat, $this->pdf('C'));
        foreach ([$biasa, $rahasia, $k] as $s) {
            IsiScan::create(['berkas' => $s->scan_surat, 'teks' => 'Kegiatan di Stadion Teladan pada 12 Mei 2026 bersama panitia']);
        }
        $cari = function (User $u, string $kata) {
            $this->actingAs($u);

            return [SuratMasuk::saring(['cari' => $kata])->pluck('id')->all(), SuratKeluar::saring(['cari' => $kata])->pluck('id')->all()];
        };
        $this->assertSame([[$biasa->id], []], $cari($lain, 'stadion teladan'));
        $this->assertSame([[$biasa->id, $rahasia->id], [$k->id]], $cari($pencatat, 'stadion teladan'));
        $this->assertSame([[$biasa->id, $rahasia->id], [$k->id]], $cari($admin, 'stadion teladan'));
        $this->assertSame([[], []], $cari($admin, '12'), 'Angka pendek tidak dicari di dalam pindaian');

        $this->actingAs($lain);
        $this->assertSame([$biasa->id], array_keys(IsiScan::cuplikan(SuratMasuk::all(), 'Teladan')));
        LW::test(Livewire\DaftarSuratMasuk::class)->set('cari', 'Teladan')->assertSee('Dalam pindaian:')->assertSee('Stadion Teladan');

        // Surat yang kemudian dijadikan Rahasia langsung ikut terlindungi.
        $this->layanan()->koreksiData($biasa->id, $this->data(['sifat' => 'rahasia']), 'Ternyata rahasia', $admin);
        $this->assertSame([[], []], $cari($lain, 'stadion teladan'));
    }

    public function test_scan_dibaca_di_latar_belakang_dan_yang_rusak_tidak_diulang_terus(): void
    {
        $file = $this->kerja.'/surat.pdf';
        Pdf::loadHTML('<p>Surat ini dari dinas untuk kegiatan pada tanggal 12 Mei di Stadion Teladan.</p><div style="page-break-before: always">Lampiran surat ini adalah daftar peserta dari Kelurahan Harjosari untuk kegiatan yang sama.</div>')->save($file);
        $s = $this->surat('dicatat', null, [], 'PPO', new UploadedFile($file, 'surat.pdf', null, null, true));
        $rusak = $this->surat('dicatat', null, ['nomor_surat' => '2'], 'PPO', $this->pdf());
        unlink($this->kerja.'/scan/'.$rusak->scan_surat);

        $this->assertSame(1, PengindeksScan::kerjakan());
        $teks = IsiScan::where('berkas', $s->scan_surat)->value('teks');
        $this->assertStringContainsString('Stadion Teladan', $teks);
        $this->assertStringContainsString('Harjosari', $teks, 'Halaman kedua ikut dibaca');
        $this->assertSame([1, 2, 1], [PengindeksScan::jumlahTerbaca(), PengindeksScan::jumlahScan(), PengindeksScan::sisa()]);
        PengindeksScan::kerjakan();
        PengindeksScan::kerjakan();
        $this->assertSame(0, PengindeksScan::sisa());
        $this->assertSame(['indeks.kunci'], array_map('basename', glob($this->kerja.'/baca/*')), 'Folder kerja dibuang');

        Pengaturan::simpan(['baca_scan' => '0']);
        IsiScan::query()->delete();
        $this->assertSame(0, PengindeksScan::kerjakan());
    }
}
