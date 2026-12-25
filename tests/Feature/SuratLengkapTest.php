<?php

namespace Tests\Feature;

use App\Livewire;
use App\Models\Pengaturan;
use App\Models\SuratKeluar;
use App\Models\SuratMasuk;
use App\Models\User;
use App\Services\Ekspor;
use App\Services\HariKerja;
use App\Services\JadwalAcara;
use App\Services\LayananSuratKeluar;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire as LW;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class SuratLengkapTest extends TestCase
{
    private function lk(): LayananSuratKeluar
    {
        return app(LayananSuratKeluar::class);
    }

    private function keluar(User $u, array $ganti = [], $scan = null): SuratKeluar
    {
        return $this->lk()->catat($ganti + ['nomor_surat' => 'K/'.uniqid(), 'tanggal_surat' => today()->format('Y-m-d'), 'tujuan' => 'Bappeda', 'perihal' => 'Penyampaian data'], '', false, $u, $scan)->fresh();
    }

    private function ditolak(string $kunci, callable $f): void
    {
        try {
            $f();
            $this->fail("$kunci seharusnya ditolak");
        } catch (ValidationException $e) {
            $this->assertArrayHasKey($kunci, $e->errors());
        }
    }

    private function hari(int $n): string
    {
        return today()->addDays($n)->format('Y-m-d');
    }

    public function test_surat_keluar_dikoreksi_tanpa_kehilangan_nomor(): void
    {
        [$u, $admin] = [$this->akun(), $this->akun('admin')];
        $s = $this->keluar($u);
        $lain = $this->keluar($u);
        $this->actingAs($u);
        LW::test(Livewire\FormSuratKeluar::class)->call('mulai', $s->id)->assertForbidden();
        try {
            $this->lk()->koreksi($s->id, $s->only('nomor_surat', 'tujuan', 'perihal') + ['tanggal_surat' => $this->hari(0)], 'Salah ketik', $u);
            $this->fail('Umum tidak boleh');
        } catch (AuthorizationException) {
        }
        $this->actingAs($admin);
        LW::test(Livewire\FormSuratKeluar::class)->call('mulai', $s->id)->assertSet('tujuan', 'Bappeda')->set('tujuan', 'Inspektorat')->call('simpan')->assertHasErrors('alasan')
            ->set('alasan', 'Salah tujuan')->set('nomor_surat', $lain->nomor_surat)->call('simpan')->assertHasErrors('nomor_surat')
            ->set('nomor_surat', $s->nomor_surat)->call('simpan')->assertHasNoErrors();
        $this->assertSame(['Inspektorat', $s->nomor_urut, $s->nomor_surat], array_values($s->refresh()->only('tujuan', 'nomor_urut', 'nomor_surat')));
        $log = $s->riwayat->last();
        $this->assertSame(['koreksi', 'Salah tujuan', 'Bappeda'], [$log->aksi, $log->alasan, $log->data_lama['tujuan']]);
        $this->ditolak('tanggal_surat', fn () => $this->lk()->koreksi($s->id, ['tanggal_surat' => (now()->year - 1).'-05-05'] + $s->only('nomor_surat', 'tujuan', 'perihal'), 'Salah tahun', $admin));
    }

    public function test_pengiriman_surat_keluar_sampai_diterima_dan_dapat_dibatalkan_admin(): void
    {
        [$u, $admin] = [$this->akun(), $this->akun('admin')];
        $s = $this->keluar($u, ['tanggal_surat' => $this->hari(-3)]);
        $terima = ['penerima' => 'Rudi', 'tanggal_diterima' => $this->hari(0)];
        $this->ditolak('status', fn () => $this->lk()->catatPenerima($s->id, $terima, $u));
        $this->ditolak('dikirim_pada', fn () => $this->lk()->tandaiDikirim($s->id, ['dikirim_pada' => $this->hari(-4), 'cara_kirim' => 'Surel'], $u));
        $this->ditolak('cara_kirim', fn () => $this->lk()->tandaiDikirim($s->id, ['dikirim_pada' => $this->hari(0), 'cara_kirim' => 'Merpati'], $u));
        $this->actingAs($u);
        LW::test(Livewire\FormKirim::class)->call('mulai', $s->id)->assertSet('terima', false)->set('dikirim_pada', $this->hari(-1))->call('simpan')->assertHasNoErrors();
        $this->assertSame('dikirim', $s->refresh()->keadaan());
        $this->assertSame([0, 1, 0], array_map(fn ($k) => SuratKeluar::saring(['keadaan' => $k])->count(), ['belum', 'dikirim', 'diterima']));
        $this->ditolak('tanggal_diterima', fn () => $this->lk()->catatPenerima($s->id, ['tanggal_diterima' => $this->hari(-2)] + $terima, $u));
        LW::test(Livewire\FormKirim::class)->call('mulai', $s->id)->assertSet('terima', true)->set('penerima', 'Rudi')->set('scan', $this->pdf('BUKTI'))->call('simpan')->assertHasNoErrors();
        $this->assertSame('diterima', $s->refresh()->keadaan());
        $this->get(route('scan.keluar', [$s->id, 'tanda-terima']))->assertOk();
        $this->get(route('surat-keluar.detail', $s))->assertOk()->assertSee('Rudi')->assertDontSee('Khusus Admin');
        $this->assertSame(['dicatat', 'dikirim', 'diterima'], $s->riwayat()->pluck('aksi')->all());
        LW::test(Livewire\DialogKonfirmasi::class)->call('mulai', 'batal_kirim', [$s->id])->assertForbidden();
        $this->flushSession();
        $this->actingAs($admin);
        foreach (['dikirim', 'belum'] as $harap) {
            LW::test(Livewire\DialogKonfirmasi::class)->call('mulai', 'batal_kirim', [$s->id])->set('alasan', 'Salah catat')->call('jalankan')->assertHasNoErrors();
            $this->assertSame($harap, $s->refresh()->keadaan());
        }
        $this->ditolak('status', fn () => $this->lk()->batalkanKirim($s->id, 'Salah catat', $admin));
    }

    public function test_scan_surat_keluar_yang_diganti_tercatat(): void
    {
        $admin = $this->akun('admin');
        $s = $this->keluar($admin, [], $this->pdf('LAMA'));
        $lama = $s->scan_surat;
        $this->lk()->susulkanScan($s->id, $this->pdf('BARU'), $admin);
        $log = $s->riwayat()->where('aksi', 'scan')->sole();
        $this->assertSame([$lama, 'Pindaian surat diganti'], [$log->data_lama['scan_surat'], $log->keterangan]);
        $this->assertFileExists($this->kerja.'/scan/'.$lama);
    }

    public function test_tindak_lanjut_selesai_karena_dicatat_atau_dibalas(): void
    {
        [$u, $admin] = [$this->akun(), $this->akun('admin')];
        $s = $this->surat('naik', $u);
        $s = $this->layanan()->catatHasil($s->id, $this->hasil('PPO', ['tenggat' => $this->hari(1), 'instruksi' => ['Tindak Lanjuti Segera']]), $u);
        $this->layanan()->tandaiDiantar([$s->id], $u);
        $this->layanan()->catatPenerima([$s->id], ['penerima' => 'Sari', 'tanggal_diterima' => $this->hari(0)], $u);
        $tahu = $this->surat('naik', $u);
        $tahu = $this->layanan()->catatHasil($tahu->id, $this->hasil('PO', ['instruksi' => [SuratMasuk::TANPA_TINDAK]]), $u);
        // Surat yang sudah diterima bidang tetap dipantau.
        $this->assertSame([$s->id], SuratMasuk::saring(['status' => 'tindak'])->pluck('id')->all());
        $this->ditolak('status', fn () => $this->layanan()->catatTindak($tahu->id, ['ditindak_pada' => $this->hari(0), 'tindak_catatan' => 'x'], $u));

        $this->actingAs($u);
        LW::test(Livewire\FormTindak::class)->call('mulai', $s->id)->call('simpan')->assertHasErrors('tindak_catatan')->set('tindak_catatan', 'Data dikirim')->call('simpan')->assertHasNoErrors();
        $this->assertFalse($s->fresh()->tindakTerbuka());
        $this->layanan()->bukaTindak($s->id, 'Belum selesai', $admin);
        $this->assertTrue($s->fresh()->tindakTerbuka());

        // Balasan menutupnya, dan menghapus balasan membukanya lagi.
        LW::withQueryParams(['balas' => $s->id])->test(Livewire\FormSuratKeluar::class)->assertSet('buka', true)->assertSet('membalas', "$s->nomor_urut/$s->tahun")
            ->assertSet('tujuan', $s->pengirim)->assertSee($s->perihal)->call('simpan')->assertHasNoErrors();
        $b = SuratKeluar::sole();
        $this->assertSame($s->id, $b->membalas_id);
        $this->assertFalse($s->fresh()->tindakTerbuka());
        $this->get(route('surat-masuk.detail', $s))->assertOk()->assertSee($b->nomor_surat);
        $this->get(route('surat-keluar.detail', $b))->assertOk()->assertSee("Surat masuk $s->nomor_urut/$s->tahun");
        $this->lk()->hapus($b->id, 'Salah catat', $admin);
        $this->assertTrue($s->fresh()->tindakTerbuka());
        $this->ditolak('membalas', fn () => $this->keluar($u, ['membalas' => '999']));
    }

    public function test_pengingat_tenggat(): void
    {
        $u = $this->akun();
        $id = [];
        foreach ([1, 3, 4] as $n) {
            $s = $this->surat('naik', $u, ['pengirim' => "Pengirim tenggat $n"]);
            $id[$n] = $this->layanan()->catatHasil($s->id, $this->hasil('PPO', ['tenggat' => $this->hari($n)]), $u)->id;
        }
        $this->assertSame([$id[1], $id[3]], HariKerja::tenggatDekat()->pluck('id')->all());
        Pengaturan::simpan(['batas_tenggat' => '0']);
        $this->assertSame(0, HariKerja::tenggatDekat()->count());
        $this->travel(2)->days();
        $this->assertSame([$id[1]], SuratMasuk::saring(['status' => 'tenggat_lewat'])->pluck('id')->all());
        $this->actingAs($u)->get('/')->assertOk()->assertSee('Pengirim tenggat 1')->assertSee('Terlambat 1 hari');

        // Surat yang tertahan sekaligus dekat tenggat hanya tampil sekali, di bagian Tenggat.
        SuratMasuk::whereKey($id[1])->update(['langkah_terakhir_pada' => now()->subDays(20)]);
        $lain = $this->surat('naik', $u, ['pengirim' => 'Pengirim tertahan saja']);
        SuratMasuk::whereKey($lain->id)->update(['langkah_terakhir_pada' => now()->subDays(20)]);
        foreach ([Livewire\Lonceng::class => 'daftar', Livewire\Dashboard::class => 'perhatian'] as $kelas => $kunci) {
            LW::test($kelas)->assertViewHas($kunci, fn ($d) => $d->modelKeys() === [$lain->id])->assertViewHas('tenggat', fn ($d) => $d->modelKeys() === [$id[1]]);
        }
        $this->assertSame(['Hari ini', '2 hari lagi'], [HariKerja::sisa(today()), HariKerja::sisa(today()->addDays(2))]);
    }

    public function test_undangan_lampiran_dan_tembusan(): void
    {
        $this->actingAs($this->akun());
        $f = LW::test(Livewire\FormSuratMasuk::class)->call('mulai')->fill($this->data(['lampiran' => '2 lembar', 'tembusan' => 'Sekda']))
            ->set('undangan', true)->set('acara_jam', '09:30')->set('acara_tempat', 'Balai Kota')->call('simpan')->assertHasErrors('acara_tanggal');
        $f->set('acara_tanggal', $this->hari(2))->call('simpan')->assertHasNoErrors();
        $s = SuratMasuk::sole();
        $this->assertSame(['2 lembar', 'Sekda', $this->hari(2), '09:30'], [$s->lampiran, $s->tembusan, $s->acara_tanggal->format('Y-m-d'), $s->acara_jam]);
        LW::test(Livewire\FormAcara::class)->call('mulai', $s->id)->assertSet('acara_tempat', 'Balai Kota')->set('acara_petugas', 'Kabid PPO')->call('simpan')->assertHasNoErrors();
        $this->get('/undangan')->assertOk()->assertSee('Balai Kota')->assertSee('Kabid PPO')->assertSee('2 hari lagi');
        $this->get('/undangan?waktu=lewat')->assertOk()->assertDontSee('Balai Kota');
        // Centang undangan dilepas: jadwalnya tidak ikut tersimpan.
        LW::test(Livewire\FormSuratMasuk::class)->call('mulai')->fill($this->data(['nomor_surat' => 'lain']))->set('undangan', true)->set('acara_tanggal', $this->hari(1))->set('undangan', false)->call('simpan')->assertHasNoErrors();
        $this->assertNull(SuratMasuk::latest('id')->first()->acara_tanggal);
    }

    private function undangan(User $u, string $jam, string $hadir, array $ganti = []): SuratMasuk
    {
        $s = $this->surat('dicatat', $u, $ganti + ['nomor_surat' => uniqid(), 'acara_tanggal' => $this->hari(2), 'acara_jam' => $jam]);

        return $hadir === '' ? $s : $this->layanan()->aturAcara($s->id, ['acara_tanggal' => $s->acara_tanggal->format('Y-m-d'), 'acara_jam' => $jam, 'acara_petugas' => $hadir], $u);
    }

    public function test_undangan_bentrok_diperingatkan(): void
    {
        $u = $this->akun();
        $this->actingAs($u);
        $a = $this->undangan($u, '09:00', 'Drs. Budi Santoso, M.Si dan Sari', ['perihal' => 'Rapat KONI']);
        $b = $this->undangan($u, '10:30', '');

        // Penyimpanan pertama hanya memperingatkan, yang kedua menyimpan.
        $f = LW::test(Livewire\FormAcara::class)->call('mulai', $b->id)->set('acara_petugas', 'Bapak Budi Santoso, S.H.')->call('simpan')
            ->assertSet('buka', true)->assertSee("undangan nomor urut $a->nomor_urut/$a->tahun")->assertSee('Rapat KONI')->assertSee('Tetap Simpan');
        $this->assertNull($b->refresh()->acara_petugas);
        $f->call('simpan')->assertHasNoErrors()->assertSet('buka', false);
        $this->assertSame('Bapak Budi Santoso, S.H.', $b->refresh()->acara_petugas);
        $this->get('/undangan')->assertOk()->assertSee("Bentrok dengan no. $a->nomor_urut/$a->tahun")->assertSee("Bentrok dengan no. $b->nomor_urut/$b->tahun");

        $cari = fn (string $jam, string $hadir, int $hari = 2) => JadwalAcara::bentrok($this->hari($hari), $jam, $hadir, $b->id)->pluck('id')->all();
        $this->assertSame([$a->id], $cari('', 'sari'), 'Jam kosong dapat kapan saja.');
        $this->assertSame([$a->id], $cari('10:59', 'Budi'));
        $this->assertSame([], $cari('11:00', 'Budi'));
        $this->assertSame([], $cari('09:00', 'Rina, M.Si'), 'Gelar yang sama bukan orang yang sama.');
        $this->assertSame([], $cari('09:00', 'Budi', 3));
        $this->assertSame([], $cari('09:00', ''));

        // Menyimpan ulang jadwal yang sama tidak bentrok dengan dirinya sendiri.
        $c = $this->undangan($u, '15:00', 'Rina');
        LW::test(Livewire\FormAcara::class)->call('mulai', $c->id)->call('simpan')->assertSet('buka', false);
        // Undangan yang ditolak tidak dihadiri.
        $this->layanan()->naikkan([$a->id], $u);
        $this->layanan()->catatHasil($a->id, ['hasil' => 'tidak_acc', 'tanggal_keputusan' => $this->hari(0), 'alasan_tolak' => 'Tidak perlu'], $u);
        $this->assertSame([], $cari('09:00', 'Budi'));
    }

    public function test_bentrok_dengan_surat_rahasia_tidak_membocorkan_isinya(): void
    {
        [$pencatat, $lain] = [$this->akun(), $this->akun()];
        $this->undangan($pencatat, '09:00', 'Budi', ['sifat' => 'rahasia', 'perihal' => 'ISIGELAP']);
        $b = $this->undangan($lain, '09:00', '');
        $this->actingAs($lain);
        LW::test(Livewire\FormAcara::class)->call('mulai', $b->id)->assertDontSee('Budi')->set('acara_petugas', 'Budi')->call('simpan')->assertSet('buka', false);
        $this->get('/undangan')->assertOk()->assertDontSee('Bentrok')->assertDontSee('ISIGELAP');
        $this->flushSession();
        $this->actingAs($this->akun('admin'))->get('/undangan')->assertOk()->assertSee('Bentrok');
    }

    public function test_lokasi_arsip_surat_masuk_dan_keluar(): void
    {
        $u = $this->akun();
        $this->actingAs($u);
        foreach ([[$this->surat('dicatat', $u), false], [$this->keluar($u), true]] as [$s, $keluar]) {
            LW::test(Livewire\FormArsip::class)->call('mulai', $s->id, $keluar)->call('simpan')->assertHasErrors('arsip_lokasi')
                ->set('arsip_lokasi', 'Lemari 2 rak 3')->set('arsip_kode', '005')->set('arsip_sampai', $this->hari(-1))->call('simpan')->assertHasNoErrors();
            $this->assertSame('arsip', $s->riwayat()->get()->last()->aksi);
            $this->assertSame([$s->id], $s::saring(['cari' => 'rak 3'])->pluck('id')->all());
            $this->assertSame([$s->id], $s::saring($keluar ? ['keadaan' => 'simpan_habis'] : ['status' => 'simpan_habis'])->pluck('id')->all());
        }
    }

    public function test_isi_surat_rahasia_disamarkan_di_semua_layar(): void
    {
        [$pencatat, $lain, $admin] = [$this->akun(), $this->akun(), $this->akun('admin')];
        $rahasia = ['sifat' => 'rahasia', 'perihal' => 'ISIGELAP', 'tembusan' => 'ISIGELAP', 'catatan' => 'ISIGELAP'];
        $m = $this->surat('naik', $pencatat, $rahasia + ['pengirim' => 'ISIGELAP', 'nomor_surat' => 'ISIGELAP', 'acara_tanggal' => $this->hari(1), 'acara_tempat' => 'ISIGELAP'], 'PPO', $this->pdf());
        $m = $this->layanan()->catatHasil($m->id, $this->hasil('PPO', ['tenggat' => $this->hari(1), 'catatan_disposisi' => 'ISIGELAP']), $pencatat);
        $k = $this->keluar($pencatat, ['sifat' => 'rahasia', 'perihal' => 'ISIGELAP', 'tujuan' => 'ISIGELAP', 'tembusan' => 'ISIGELAP', 'membalas' => (string) $m->nomor_urut], $this->pdf());
        SuratMasuk::whereKey($m->id)->update(['langkah_terakhir_pada' => now()->subDays(20)]);
        $layar = ['/', '/surat-masuk', '/surat-turun', '/surat-keluar', '/undangan', '/rekap', "/surat-masuk/$m->id", "/surat-keluar/$k->id", "/surat-keluar?balas=$m->id"];

        $this->actingAs($lain);
        foreach ($layar as $url) {
            $this->get($url)->assertOk()->assertDontSee('ISIGELAP');
        }
        LW::test(Livewire\Lonceng::class)->assertDontSee('ISIGELAP');
        LW::test(Livewire\FormHasil::class)->call('mulai', $m->id)->assertDontSee('ISIGELAP');
        LW::test(Livewire\FormSuratMasuk::class)->call('mulai')->assertDontSee('ISIGELAP');
        LW::test(Livewire\FormAcara::class)->call('mulai', $m->id)->assertForbidden();
        $this->assertSame([0, 0], [SuratMasuk::saring(['cari' => 'ISIGELAP'])->count(), SuratKeluar::saring(['cari' => 'ISIGELAP'])->count()]);
        foreach (["/scan/keluar/$k->id", "/cetak/disposisi/$m->id", "/cetak/tanda-terima-keluar/$k->id"] as $url) {
            $this->get($url)->assertForbidden();
        }
        foreach ([Ekspor::excelMasuk(SuratMasuk::with('unit')->lazy()), Ekspor::excelKeluar(SuratKeluar::with('unit', 'membalas')->lazy())] as $f) {
            $this->assertStringNotContainsString('ISIGELAP', json_encode(IOFactory::load($f)->getActiveSheet()->toArray()));
            unlink($f);
        }
        // Petugas lain tetap dapat mengantar suratnya.
        $this->layanan()->tandaiDiantar([$m->id], $lain);

        foreach ([$pencatat, $admin] as $u) {
            $this->flushSession();
            $this->actingAs($u)->get("/surat-masuk/$m->id")->assertOk()->assertSee('ISIGELAP');
            $this->get("/surat-keluar/$k->id")->assertOk()->assertSee('ISIGELAP');
            $this->get("/scan/keluar/$k->id")->assertOk();
            $this->assertSame(1, SuratKeluar::saring(['cari' => 'ISIGELAP'])->count());
        }
    }

    public function test_agenda_dan_rekap_surat_keluar_per_unit(): void
    {
        $u = $this->akun();
        $this->keluar($u, ['unit_id' => (string) $this->unit('PPO')->id]);
        $this->keluar($u, ['unit_id' => '']);
        $this->actingAs($u);
        $this->assertStringStartsWith('%PDF', $this->get('/cetak/agenda-keluar')->assertOk()->getContent());
        $this->assertSame(1, SuratKeluar::saring(['unit' => (string) $this->unit('PPO')->id])->count());
        LW::test(Livewire\Rekap::class)->assertSeeInOrder(['PPO <b>1</b>', 'Tanpa unit <b>1</b>'], false);
        $this->get('/ekspor/keluar')->assertOk();
        $this->ditolak('unit_id', fn () => $this->keluar($u, ['unit_id' => '99999']));
    }
}
