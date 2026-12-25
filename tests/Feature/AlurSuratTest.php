<?php

namespace Tests\Feature;

use App\Livewire;
use App\Models\SuratMasuk;
use App\Services\NomorUrut;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire as LW;
use Tests\TestCase;

class AlurSuratTest extends TestCase
{
    public function test_acc_ke_ppo_dari_awal_sampai_selesai_lewat_layar(): void
    {
        $this->actingAs($this->akun());
        LW::test(Livewire\FormSuratMasuk::class)->call('mulai')->assertSet('buka', true)
            ->fill($this->data())->set('scan', $this->pdf())->call('simpan')->assertHasNoErrors()->assertDispatched('surat-berubah');
        $s = SuratMasuk::sole();
        $this->assertSame('dicatat', $s->status->value);
        $this->assertFileExists($this->kerja.'/scan/'.$s->scan_surat);

        LW::test(Livewire\DialogKonfirmasi::class)->call('mulai', 'naikkan', [$s->id])->call('jalankan')->assertHasNoErrors();
        $this->assertSame('naik', $s->refresh()->status->value);

        LW::test(Livewire\FormHasil::class)->call('mulai', $s->id)->fill($this->hasil('PPO'))->call('simpan')->assertHasNoErrors();
        $this->assertSame('turun', $s->refresh()->status->value);
        LW::test(Livewire\SuratTurun::class)->assertSee('Belum diantar')->assertSee('KONI Kota Medan')
            ->call('cetakTandaTerima', [$s->id])->assertDispatched('buka-tab')->assertSee('Menunggu tanda terima');
        $this->assertNotNull($s->refresh()->diantar_pada);
        $this->assertNull($s->penerima);
        LW::test(Livewire\DaftarSuratMasuk::class)->assertSee('Menunggu tanda terima');

        LW::test(Livewire\FormPenerima::class)->call('mulai', [$s->id])
            ->set('penerima', 'Budi')->set('tanggal_diterima', today()->format('Y-m-d'))->call('simpan')->assertHasNoErrors();
        $this->assertSame(['diterima', 'Budi', 'PPO'], [$s->refresh()->status->value, $s->penerima, $s->disposisi()]);
        $this->assertSame(['dicatat', 'naik', 'hasil', 'diantar', 'diterima'], $s->riwayat->pluck('aksi')->all());
        $this->assertNotNull($s->riwayat->last()->created_at);
        $this->get(route('surat-masuk.detail', $s))->assertOk()->assertSee('Budi');
    }

    public function test_arsip_umum_dan_tidak_acc_langsung_diarsipkan(): void
    {
        $u = $this->akun();
        $a = $this->surat('turun', $u, ['perihal' => 'Surat untuk arsip'], 'arsip');
        $b = $this->surat('naik', $u, ['perihal' => 'Surat ditolak']);
        // Tujuan yang ikut terkirim harus diabaikan bila Tidak ACC.
        $b = $this->layanan()->catatHasil($b->id, ['hasil' => 'tidak_acc', 'alasan_tolak' => 'Jadwal penuh'] + $this->hasil('PO'), $u);
        $this->assertSame(['arsip', 'Arsip Umum'], [$a->status->value, $a->disposisi()]);
        $this->assertSame(['arsip', 'Tidak Disetujui - Diarsipkan', null], [$b->status->value, $b->disposisi(), $b->unit_id]);
        $this->actingAs($u);
        LW::test(Livewire\SuratTurun::class)->assertDontSee('Surat untuk arsip')->assertDontSee('Surat ditolak')->assertSee('Tidak ada surat yang harus diantar');
    }

    public function test_satu_surat_tidak_dapat_punya_dua_tujuan(): void
    {
        $u = $this->akun();
        $s = $this->surat('naik', $u);
        try {
            $this->layanan()->catatHasil($s->id, $this->hasil('PPO', ['tujuan' => [$this->unit('PPO')->id, $this->unit('PO')->id]]), $u);
            $this->fail('Dua tujuan diterima.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('tujuan', $e->errors());
        }
        $this->assertSame('naik', $s->refresh()->status->value);
        $this->expectException(QueryException::class);
        DB::table('surat_masuk')->where('id', $s->id)->update(['unit_id' => $this->unit('PPO')->id, 'arsip_umum' => 1]);
    }

    public function test_perpindahan_tidak_sah_ditolak(): void
    {
        $u = $this->akun();
        $id = [];
        foreach (['dicatat', 'naik', 'turun', 'diantar', 'diterima'] as $k) {
            $id[$k] = $this->surat($k, $u)->id;
        }
        $id['arsip'] = $this->surat('turun', $u, [], 'arsip')->id;
        $terima = ['penerima' => 'X', 'tanggal_diterima' => today()->format('Y-m-d')];
        $aksi = [
            'naik' => [fn ($i) => $this->layanan()->naikkan([$i], $u), ['naik', 'turun', 'diantar', 'diterima', 'arsip']],
            'hasil' => [fn ($i) => $this->layanan()->catatHasil($i, $this->hasil(), $u), ['dicatat', 'turun', 'diantar', 'diterima', 'arsip']],
            'diantar' => [fn ($i) => $this->layanan()->tandaiDiantar([$i], $u), ['dicatat', 'naik', 'diterima', 'arsip']],
            'terima' => [fn ($i) => $this->layanan()->catatPenerima([$i], $terima, $u), ['dicatat', 'naik', 'turun', 'diterima', 'arsip']],
        ];
        foreach ($aksi as $nama => [$kerja, $dariStatus]) {
            foreach ($dariStatus as $dari) {
                $sebelum = SuratMasuk::find($id[$dari])->getAttributes();
                try {
                    $kerja($id[$dari]);
                    $this->fail("$nama dari $dari seharusnya ditolak");
                } catch (ValidationException) {
                    $this->assertSame($sebelum, SuratMasuk::find($id[$dari])->getAttributes());
                }
            }
        }
    }

    public function test_istilah_lama_tetap_dikenali(): void
    {
        $this->assertSame('Diajukan ke pimpinan', teks_riwayat('Dibawa ke lantai 2'));
        $this->assertSame('Tidak disetujui: ditunda', teks_riwayat('Tidak ACC: ditunda'));
        $baca = new \ReflectionMethod(\App\Services\Impor::class, 'disposisi');
        foreach (['Tidak ACC - Diarsipkan', \App\Models\SuratMasuk::TIDAK_ACC] as $teks) {
            $this->assertSame('tidak_acc', $baca->invoke(app(\App\Services\Impor::class), $teks, collect())[0]['hasil'], $teks);
        }
    }

    public function test_naikkan_banyak_surat_batal_semua_bila_satu_tidak_sah(): void
    {
        $u = $this->akun();
        [$a, $b] = [$this->surat('dicatat', $u), $this->surat('naik', $u)];
        try {
            $this->layanan()->naikkan([$a->id, $b->id], $u);
            $this->fail();
        } catch (ValidationException) {
            $this->assertSame('dicatat', $a->refresh()->status->value);
        }
        $c = $this->surat('dicatat', $u);
        $this->assertCount(2, $this->layanan()->naikkan([$a->id, $c->id], $u));
    }

    public function test_aturan_tanggal(): void
    {
        $u = $this->akun();
        $kemarin = today()->subDay()->format('Y-m-d');
        $besok = today()->addDay()->format('Y-m-d');
        $gagal = function (string $kunci, callable $f) {
            try {
                $f();
                $this->fail("$kunci seharusnya ditolak");
            } catch (ValidationException $e) {
                $this->assertArrayHasKey($kunci, $e->errors());
            }
        };
        $s = $this->surat('naik', $u);
        $gagal('tanggal_keputusan', fn () => $this->layanan()->catatHasil($s->id, $this->hasil('PO', ['tanggal_keputusan' => $kemarin]), $u));
        $gagal('tanggal_keputusan', fn () => $this->layanan()->catatHasil($s->id, $this->hasil('PO', ['tanggal_keputusan' => $besok]), $u));
        $gagal('tujuan', fn () => $this->layanan()->catatHasil($s->id, $this->hasil('PO', ['tujuan' => '']), $u));
        $d = $this->surat('diantar', $u);
        $gagal('tanggal_diterima', fn () => $this->layanan()->catatPenerima([$d->id], ['penerima' => 'A', 'tanggal_diterima' => $kemarin], $u));
        $gagal('tanggal_diterima', fn () => $this->layanan()->catatPenerima([$d->id], ['penerima' => 'A', 'tanggal_diterima' => $besok], $u));
        $gagal('penerima', fn () => $this->layanan()->catatPenerima([$d->id], ['penerima' => '', 'tanggal_diterima' => today()->format('Y-m-d')], $u));
        $gagal('tanggal_masuk', fn () => $this->layanan()->catat($this->data(['tanggal_masuk' => $besok]), $u));
    }

    public function test_catat_penerima_sekaligus_hanya_untuk_unit_yang_sama(): void
    {
        $u = $this->akun();
        [$a, $b, $c] = [$this->surat('diantar', $u), $this->surat('diantar', $u), $this->surat('diantar', $u, [], 'PO')];
        $terima = ['penerima' => 'Rina', 'tanggal_diterima' => today()->format('Y-m-d')];
        try {
            $this->layanan()->catatPenerima([$a->id, $c->id], $terima, $u);
            $this->fail();
        } catch (ValidationException) {
        }
        $this->layanan()->catatPenerima([$a->id, $b->id], $terima, $u, $this->pdf());
        $this->assertSame(['Rina', 'Rina', null], [$a->refresh()->penerima, $b->refresh()->penerima, $c->refresh()->penerima]);
    }

    public function test_nomor_urut_berurutan_kembali_ke_satu_dan_tidak_dipakai_ulang(): void
    {
        $admin = $this->akun('admin');
        $lalu = ['tanggal_masuk' => (now()->year - 1).'-12-31', 'tanggal_surat' => (now()->year - 1).'-12-30'];
        $this->assertSame([1, 2], [$this->surat('dicatat', $admin, $lalu)->nomor_urut, $this->surat('dicatat', $admin, $lalu)->nomor_urut]);
        $baru = $this->surat('dicatat', $admin);
        $this->assertSame([1, now()->year], [$baru->nomor_urut, $baru->tahun]);
        $dua = $this->surat('dicatat', $admin);
        $this->layanan()->hapus($dua->id, 'Tercatat dua kali', $admin);
        $this->assertSame(3, $this->surat('dicatat', $admin)->nomor_urut);

        NomorUrut::aturAwal('masuk', now()->year, 250);
        $this->assertSame(250, $this->surat('dicatat', $admin)->nomor_urut);
        $this->expectException(ValidationException::class);
        NomorUrut::aturAwal('masuk', now()->year, 250);
    }

    public function test_batal_dan_koreksi_hanya_admin_dengan_alasan_dan_data_lama_tersimpan(): void
    {
        [$u, $admin] = [$this->akun(), $this->akun('admin')];
        $s = $this->surat('diterima', $u);
        foreach ([fn () => $this->layanan()->batalkanLangkah($s->id, 'Salah catat', $u), fn () => $this->layanan()->koreksiHasil($s->id, $this->hasil('PO'), 'Salah catat', $u), fn () => $this->layanan()->hapus($s->id, 'Salah catat', $u), fn () => $this->layanan()->koreksiData($s->id, $this->data(), 'Salah catat', $u)] as $f) {
            try {
                $f();
                $this->fail('Umum tidak boleh');
            } catch (AuthorizationException) {
                $this->assertSame('diterima', $s->refresh()->status->value);
            }
        }
        try {
            $this->layanan()->batalkanLangkah($s->id, ' ', $admin);
            $this->fail('Alasan wajib');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('alasan', $e->errors());
        }
        $k = $this->layanan()->koreksiHasil($s->id, $this->hasil('PO'), 'Salah pilih unit', $admin);
        $this->assertSame(['turun', 'PO', null, null], [$k->status->value, $k->disposisi(), $k->penerima, $k->diantar_pada]);
        $lama = $s->riwayat()->where('aksi', 'koreksi_hasil')->sole();
        $this->assertSame(['Sari', $this->unit('PPO')->id, 'Salah pilih unit'], [$lama->data_lama['penerima'], $lama->data_lama['unit_id'], $lama->alasan]);
        foreach (['naik', 'dicatat'] as $harap) {
            $this->assertSame($harap, $this->layanan()->batalkanLangkah($s->id, 'Mundur satu langkah', $admin)->status->value);
        }
        $this->assertNull($s->refresh()->hasil);
    }

    public function test_peringatan_surat_kembar_tampil_sekali_lalu_boleh_disimpan(): void
    {
        $this->surat('dicatat', $this->akun());
        $this->actingAs($this->akun());
        $f = LW::test(Livewire\FormSuratMasuk::class)->call('mulai')->fill($this->data(['pengirim' => 'koni kota medan ']))->set('kembar', null)->call('simpan')->assertSee('sudah tercatat');
        $this->assertSame(1, SuratMasuk::count());
        $f->call('simpan')->assertHasNoErrors();
        $this->assertSame(2, SuratMasuk::count());
    }

    public function test_surat_tanpa_nomor_boleh_dicatat(): void
    {
        $u = $this->akun('admin');
        $this->actingAs($u);
        LW::test(Livewire\FormSuratMasuk::class)->call('mulai')->fill($this->data(['pengirim' => 'Warga Contoh', 'nomor_surat' => '']))->call('simpan')->assertHasNoErrors();
        $s = SuratMasuk::firstOrFail();
        $this->assertSame('', $s->nomor_surat);
        foreach (['/surat-masuk', "/surat-masuk/$s->id", "/cetak/disposisi/$s->id", '/cetak/agenda', '/ekspor/excel', '/rekap'] as $url) {
            $this->get($url)->assertOk();
        }

        // Tanda hubung dianggap kosong; kembarnya dikenali dari pengirim dan tanggal surat.
        $f = LW::test(Livewire\FormSuratMasuk::class)->call('mulai')->fill($this->data(['pengirim' => 'Warga Contoh', 'nomor_surat' => ' - ']))->set('kembar', null)->call('simpan')->assertSee('tanggal yang sama sudah tercatat');
        $f->call('simpan')->assertHasNoErrors();
        $this->assertSame(['', ''], SuratMasuk::pluck('nomor_surat')->all());
        LW::test(Livewire\FormSuratMasuk::class)->call('mulai')->fill($this->data(['pengirim' => 'Warga Contoh', 'nomor_surat' => '', 'tanggal_surat' => today()->subDay()->format('Y-m-d')]))->set('kembar', null)->call('simpan')->assertHasNoErrors();
        $this->assertSame(3, SuratMasuk::count());

        // Nomor dapat ditambahkan atau dikosongkan lewat koreksi.
        LW::test(Livewire\FormSuratMasuk::class)->call('mulai', $s->id)->set('nomor_surat', '7/A')->set('alasan', 'Nomor menyusul')->call('simpan')->assertHasNoErrors();
        $this->assertSame('7/A', $s->refresh()->nomor_surat);
    }
}
