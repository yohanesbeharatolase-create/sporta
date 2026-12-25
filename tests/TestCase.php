<?php

namespace Tests;

use App\Models\SuratMasuk;
use App\Models\Unit;
use App\Models\User;
use App\Services\LayananSurat;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;

abstract class TestCase extends BaseTestCase
{
    use CreatesApplication {
        createApplication as buatAplikasi;
    }
    use RefreshDatabase;

    protected string $kerja;

    /** Berjalan sebelum RefreshDatabase: tes tidak boleh menyentuh data nyata. */
    public function createApplication()
    {
        $app = $this->buatAplikasi();
        if (! str_ends_with((string) $app['config']->get('database.connections.mysql.database'), '_test')) {
            fwrite(STDERR, "BERHENTI: tes hanya boleh memakai basis data berakhiran _test.\n");
            exit(1);
        }

        return $app;
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->kerja = storage_path('framework/testing/'.'sporta-'.bin2hex(random_bytes(8)));
        File::ensureDirectoryExists($this->kerja.'/bawaan');
        config(['sporta.folder_scan' => $this->kerja.'/scan', 'sporta.folder_aset' => $this->kerja.'/aset',
            'sporta.folder_baca' => $this->kerja.'/baca',
            'sporta.folder_backup_bawaan' => $this->kerja.'/backup', 'sporta.folder_bawaan' => $this->kerja.'/bawaan']);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->kerja);
        parent::tearDown();
    }

    protected function akun(string $role = 'umum'): User
    {
        return User::create(['nama' => ucfirst($role), 'username' => $role.uniqid(), 'role' => $role, 'password' => 'rahasia-uji']);
    }

    protected function data(array $ganti = []): array
    {
        return $ganti + ['pengirim' => 'KONI Kota Medan', 'tanggal_surat' => today()->format('Y-m-d'), 'nomor_surat' => '01/KONI/2026',
            'perihal' => 'Undangan rapat', 'tanggal_masuk' => today()->format('Y-m-d'), 'sifat' => 'biasa', 'catatan' => ''];
    }

    protected function pdf(string $isi = 'uji'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('scan.pdf', "%PDF-1.4\n1 0 obj<</Type/Catalog>>endobj\n%$isi\n%%EOF");
    }

    protected function unit(string $singkat): Unit
    {
        return Unit::where('singkat', $singkat)->firstOrFail();
    }

    protected function layanan(): LayananSurat
    {
        return app(LayananSurat::class);
    }

    /** Surat yang sudah sampai pada langkah tertentu. */
    protected function surat(string $sampai = 'dicatat', ?User $u = null, array $data = [], string $tujuan = 'PPO', $scan = null): SuratMasuk
    {
        $u ??= $this->akun();
        $s = $this->layanan()->catat($this->data($data), $u, $scan);
        $langkah = array_search($sampai, ['dicatat', 'naik', 'turun', 'diantar', 'diterima'], true);
        $langkah >= 1 && $this->layanan()->naikkan([$s->id], $u);
        $langkah >= 2 && $this->layanan()->catatHasil($s->id, $this->hasil($tujuan), $u);
        $langkah >= 3 && $this->layanan()->tandaiDiantar([$s->id], $u);
        $langkah >= 4 && $this->layanan()->catatPenerima([$s->id], ['penerima' => 'Sari', 'tanggal_diterima' => today()->format('Y-m-d')], $u);

        return $s->fresh();
    }

    protected function hasil(string $tujuan = 'PPO', array $ganti = []): array
    {
        return $ganti + ['hasil' => 'acc', 'tanggal_keputusan' => today()->format('Y-m-d'), 'tujuan' => $tujuan === 'arsip' ? 'arsip' : (string) $this->unit($tujuan)->id];
    }
}
