<?php

namespace Tests\Feature;

use App\Livewire;
use App\Models\HariLibur;
use App\Services\LayananSuratKeluar;
use DOMDocument;
use DOMElement;
use DOMXPath;
use Livewire\Livewire as LW;
use Tests\TestCase;

/** Syarat WCAG 2.2 tingkat AA yang dapat diperiksa dari HTML dan warna.css. */
class AksesibilitasTest extends TestCase
{
    private function periksa(string $html, string $halaman, bool $utuh = true): DOMXPath
    {
        $d = new DOMDocument;
        @$d->loadHTML('<?xml encoding="utf-8">'.$html);
        $x = new DOMXPath($d);
        $masalah = [];
        $catat = function (string $apa, DOMElement $e) use (&$masalah, $d) {
            $masalah[] = $apa.': '.mb_substr(preg_replace('/\s+/', ' ', $d->saveHTML($e)), 0, 160);
        };
        $semua = fn (string $q) => iterator_to_array($x->query($q));
        $id = array_map(fn ($e) => $e->getAttribute('id'), $semua('//*[@id]'));
        foreach (array_filter(array_count_values($id), fn ($n) => $n > 1) as $k => $n) {
            $masalah[] = "id kembar: $k ($n kali)";
        }
        $nama = fn (DOMElement $e) => trim($e->getAttribute('aria-label')) ?: trim($e->textContent) ?: trim(implode('', array_map(fn ($i) => $i->getAttribute('alt'), iterator_to_array($x->query('.//img', $e)))));

        foreach ($semua('//input[not(@type="hidden") and not(@aria-hidden="true")] | //select | //textarea') as $e) {
            $label = $e->getAttribute('id') !== '' ? $x->query('//label[@for="'.$e->getAttribute('id').'"]')->item(0) : null;
            $label ??= $x->query('ancestor::label', $e)->item(0);
            if (trim($e->getAttribute('aria-label')) === '' && (! $label || trim($label->textContent) === '')) {
                $catat('isian tanpa nama', $e);
            }
        }
        foreach ($semua('//label[@for]') as $e) {
            in_array($e->getAttribute('for'), $id, true) || $catat('label tidak menunjuk isian', $e);
        }
        foreach ($semua('//*[@aria-describedby or @aria-labelledby or @aria-controls]') as $e) {
            foreach (['aria-describedby', 'aria-labelledby', 'aria-controls'] as $a) {
                foreach (preg_split('/\s+/', $e->getAttribute($a), -1, PREG_SPLIT_NO_EMPTY) as $k) {
                    in_array($k, $id, true) || $catat("$a menunjuk id yang tidak ada ($k)", $e);
                }
            }
        }
        foreach ($semua('//button | //a[@href] | //summary') as $e) {
            $nama($e) !== '' || $catat('tombol atau tautan tanpa nama', $e);
        }
        foreach ($semua('//img[not(@alt)] | //iframe[not(@title)] | //canvas[not(@aria-label)]') as $e) {
            $catat('gambar atau bingkai tanpa keterangan', $e);
        }
        foreach ($semua('//th[not(@scope)] | //table[not(@aria-label)] | //svg[not(@aria-hidden) and not(ancestor::*[@aria-hidden])]') as $e) {
            $catat('tabel atau ikon belum lengkap', $e);
        }
        foreach ($semua('//*[@tabindex > 0]') as $e) {
            $catat('urutan tab dipaksa', $e);
        }
        if ($utuh) {
            $this->assertSame('id', $x->query('/html')->item(0)->getAttribute('lang'), $halaman);
            $this->assertNotSame('', trim($x->query('//title')->item(0)->textContent), $halaman);
            $this->assertSame(1, $x->query('//main')->length, "$halaman: satu <main>");
            $this->assertSame(1, $x->query('//h1')->length, "$halaman: satu <h1>");
        }
        $this->assertSame([], $masalah, $halaman);

        return $x;
    }

    private function buka(string $url): DOMXPath
    {
        return $this->periksa($this->get($url)->assertOk()->getContent(), $url);
    }

    public function test_halaman_sebelum_login(): void
    {
        $this->buka(route('akun-pertama'));
        $this->akun('admin');
        $this->buka(route('beranda'));
        $this->buka(route('daftar'));
        $x = $this->buka(route('login'));
        $this->assertSame(2, $x->query('//input[@aria-required="true" and @aria-describedby="pesan"]')->length);
        $this->periksa($this->get('/tidak-ada')->assertNotFound()->getContent(), '404');
    }

    public function test_semua_halaman_setelah_login(): void
    {
        $u = $this->akun('admin');
        $this->actingAs($u);
        $ada = $this->surat('dicatat', $u, scan: $this->pdf());
        foreach (['naik', 'turun', 'diantar', 'diterima'] as $langkah) {
            $terakhir = $this->surat($langkah, $u, ['nomor_surat' => $langkah]);
        }
        $undangan = $this->surat('dicatat', $u, ['nomor_surat' => 'U', 'undangan' => true, 'acara_tanggal' => today()->addDay()->format('Y-m-d'), 'acara_jam' => '09:00', 'sifat' => 'penting']);
        $this->layanan()->hapus($this->surat('dicatat', $u, ['nomor_surat' => 'H'])->id, 'Dobel', $u);
        $keluar = app(LayananSuratKeluar::class)->catat(['nomor_surat' => 'K/1', 'tanggal_surat' => today()->format('Y-m-d'), 'tujuan' => 'Bappeda', 'perihal' => 'Data'], '', false, $u, null);
        HariLibur::create(['tanggal' => today()->startOfYear()->addDays(200)->format('Y-m-d'), 'nama' => 'Libur uji']);

        $x = $this->buka(route('dashboard'));
        $this->assertSame('#isi', $x->query('//body//a')->item(0)->getAttribute('href'), 'Tautan lewati menu harus yang pertama.');
        $this->assertSame(12, $x->query('//table[@aria-label="Surat masuk dan keluar per bulan"]/tbody/tr')->length);
        foreach (['surat-masuk', 'surat-masuk.unggah', 'surat-turun', 'surat-keluar', 'undangan', 'rekap', 'impor'] as $r) {
            $this->buka(route($r));
        }
        foreach ([$ada, $terakhir, $undangan] as $s) {
            $this->buka(route('surat-masuk.detail', $s));
        }
        $this->buka(route('surat-keluar.detail', $keluar));
        foreach (array_keys(Livewire\HalamanPengaturan::TAB) as $tab) {
            $this->buka(route('pengaturan', ['tab' => $tab]));
        }
        $this->buka(route('surat-masuk', ['cari' => 'tidak ada yang cocok']));
        $this->buka(route('rekap', ['dari' => '1999-01-01', 'sampai' => '1999-01-02']));
        $this->flushSession();
        $this->actingAs($this->akun());
        $this->buka(route('akun-saya'));
    }

    public function test_pesan_kesalahan_terhubung_dengan_isiannya(): void
    {
        $u = $this->akun('admin');
        $this->actingAs($u);
        $t = LW::test(Livewire\FormSuratMasuk::class)->call('mulai')->set('pengirim', '')->set('perihal', '')->set('tanggal_surat', '')->call('simpan')->assertHasErrors(['pengirim', 'perihal', 'tanggal_surat']);
        $x = $this->periksa($t->html(), 'formulir surat masuk', false);
        foreach (['pengirim', 'perihal', 'tanggal_surat'] as $k) {
            $e = $x->query("//*[@id='form-surat-masuk-$k']")->item(0);
            $this->assertSame(['true', 'true'], [$e->getAttribute('aria-invalid'), $e->getAttribute('aria-required')], $k);
            $this->assertStringContainsString("form-surat-masuk-$k-galat", $e->getAttribute('aria-describedby'));
            $this->assertNotSame('', trim($x->query("//*[@id='form-surat-masuk-$k-galat']")->item(0)->textContent));
        }
        $s = $this->surat('naik', $u);
        $x = $this->periksa(LW::test(Livewire\FormHasil::class)->call('mulai', $s->id)->set('hasil', '')->call('simpan')->assertHasErrors('hasil')->html(), 'formulir hasil', false);
        $this->assertSame('hasil-galat', $x->query('//fieldset[@role="radiogroup"]')->item(0)->getAttribute('aria-describedby'));
        auth()->logout();
        $this->periksa(LW::test(Livewire\Masuk::class)->set('username', 'x')->set('password', 'x')->call('masuk')->assertHasErrors()->assertSeeHtml('aria-invalid="true"')->assertSee('salah')->html(), 'login', false);
    }

    public function test_warna_memenuhi_kontras(): void
    {
        preg_match_all('/--color-([\w-]+): (#[0-9a-f]{6});/', file_get_contents(resource_path('css/warna.css')), $m);
        $w = array_combine($m[1], $m[2]);
        $terang = function (string $hex) {
            [$r, $g, $b] = array_map(fn ($c) => ($c /= 255) <= 0.03928 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4, sscanf($hex, '#%02x%02x%02x'));

            return 0.2126 * $r + 0.7152 * $g + 0.0722 * $b;
        };
        $cek = function (float $batas, array $pasangan) use ($w, $terang) {
            foreach ($pasangan as [$a, $b]) {
                [$x, $y] = [$terang($w[$a]), $terang($w[$b])];
                $this->assertGreaterThanOrEqual($batas, (max($x, $y) + 0.05) / (min($x, $y) + 0.05), "$a di atas $b");
            }
        };
        $cek(4.5, [['tinta', 'latar'], ['redup', 'putih'], ['redup', 'latar'], ['hijau-tombol', 'putih'], ['putih', 'hijau-tekan'], ['putih', 'merah'], ['merah-teks', 'putih'], ['tinta', 'emas'],
            ['abu-teks', 'abu-lembut'], ['kuning-teks', 'kuning-lembut'], ['merah-teks', 'merah-lembut'], ['merah-teks', 'merah-muda'], ['ungu-teks', 'ungu-lembut'], ['biru-teks', 'biru-lembut'], ['hijau-teks', 'hijau-muda'], ['lila-teks', 'lila-lembut']]);
        // Tepi isian, tanda fokus, ikon, dan garis grafik.
        $cek(3, [['garis-isian', 'putih'], ['garis-isian', 'latar'], ['hijau-tombol', 'latar'], ['hijau-logo', 'putih'], ['emas', 'hijau-tua'], ['emas-tua', 'putih'], ['emas-tua', 'kuning-lembut'],
            ['grafik-biasa', 'putih'], ['grafik-penting', 'putih'], ['grafik-segera', 'putih'], ['grafik-rahasia', 'putih']]);
    }
}
