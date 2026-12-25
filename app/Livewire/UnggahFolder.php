<?php

namespace App\Livewire;

use App\Enums\Sifat;
use App\Models\SuratMasuk;
use App\Services\Baca\PembacaanScan;
use App\Services\LayananSurat;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Symfony\Component\HttpFoundation\File\File;

/** Memeriksa scan dari satu folder, lalu mencatatnya sekaligus. Tiap surat tetap lewat LayananSurat. */
#[Layout('layouts.app', ['judul' => 'Unggah Folder', 'keterangan' => 'Unggah banyak surat sekaligus atau satu surat'])]
class UnggahFolder extends Component
{
    use Bantuan;

    private const ISI = ['pengirim', 'tanggal_surat', 'nomor_surat', 'perihal', 'sifat'];

    /** @var array<string, array> menurut nomor pembacaan, urut seperti di folder */
    public array $baris = [];

    public string $tanggal_masuk = '';

    public function mount(): void
    {
        $this->tanggal_masuk = today()->format('Y-m-d');
        foreach (array_keys(PembacaanScan::daftarFolder($this->petugas())) as $id) {
            $this->tambah($id);
        }
        $this->periksaKembar();
    }

    /** Dipanggil setelah satu scan selesai dibaca. */
    public function muat(string $id): void
    {
        $this->tambah($id);
        $this->periksaKembar();
    }

    private function tambah(string $id): void
    {
        $info = PembacaanScan::daftarFolder($this->petugas())[$id] ?? null;
        $hasil = $info ? PembacaanScan::status($id) : null;
        if (! $info || isset($this->baris[$id]) || $hasil['status'] === 'jalan') {
            return;
        }
        $isian = $hasil['isian'] ?? [];
        $baca = array_map(fn ($x) => $x['nilai'], $isian);
        $this->baris[$id] = array_replace([
            'pengirim' => '', 'tanggal_surat' => '', 'nomor_surat' => '', 'perihal' => '', 'sifat' => 'biasa',
            'ragu' => array_keys(array_filter($isian, fn ($x) => ! $x['yakin'])),
        ], array_intersect_key($baca, array_flip(self::ISI)), PembacaanScan::isian($id) ?? [], [
            'nama' => $info['nama'], 'urut' => $info['urut'], 'pilih' => false, 'kembar' => null,
            'pesan' => $hasil['status'] === 'gagal' && $info['baca'] ? $hasil['pesan'].' Isi secara manual.' : '',
            'gambar' => ! str_ends_with((string) PembacaanScan::sumber($id), '.pdf'),
        ]);
        uasort($this->baris, fn ($a, $b) => $a['urut'] <=> $b['urut']);
    }

    public function updated(string $nama): void
    {
        $this->resetValidation($nama);
        [$awal, $id, $isian] = explode('.', $nama) + [null, null, null];
        if ($awal !== 'baris' || ! isset($this->baris[$id]) || ! in_array($isian, self::ISI, true)) {
            return;
        }
        $this->baris[$id]['ragu'] = array_values(array_diff($this->baris[$id]['ragu'], [$isian]));
        if (PembacaanScan::milik($id, $this->petugas())) {
            PembacaanScan::simpanIsian($id, array_intersect_key($this->baris[$id], array_flip([...self::ISI, 'ragu'])));
        }
        $this->periksaKembar();
    }

    /** Peringatan yang baru muncul melepas centangnya, supaya sempat dibaca sebelum surat disimpan. */
    private function periksaKembar(): void
    {
        $ada = [];
        foreach ($this->baris as $id => $b) {
            $kembar = LayananSurat::kembar($b['pengirim'], $b['nomor_surat'], $b['tanggal_surat']);
            $nomor = LayananSurat::nomorSurat($b['nomor_surat']);
            if (trim($b['pengirim']) !== '' && ($nomor !== '' || $b['tanggal_surat'] !== '')) {
                $kunci = mb_strtolower(trim($b['pengirim'])).'|'.($nomor !== '' ? $nomor : $b['tanggal_surat']);
                $kembar ??= isset($ada[$kunci]) ? 'Sama dengan surat lain di daftar ini: '.$ada[$kunci].'.' : null;
                $ada[$kunci] ??= $b['nama'];
            }
            if ($kembar && $kembar !== $b['kembar']) {
                $this->baris[$id]['pilih'] = false;
            }
            $this->baris[$id]['kembar'] = $kembar;
        }
    }

    private static function lengkap(array $b): bool
    {
        return trim($b['pengirim']) !== '' && trim($b['perihal']) !== '' && trim($b['tanggal_surat']) !== '';
    }

    /** Yang masih kuning atau mungkin kembar harus dicentang sendiri oleh petugas. */
    public function centangLengkap(): void
    {
        foreach ($this->baris as $id => $b) {
            $this->baris[$id]['pilih'] = $b['pilih'] || (self::lengkap($b) && ! $b['kembar'] && ! $b['ragu']);
        }
    }

    public function simpan(LayananSurat $layanan): void
    {
        $this->resetValidation();
        $this->periksaKembar();
        $nomor = $tersimpan = [];
        $gagal = 0;
        foreach (array_filter($this->baris, fn ($b) => $b['pilih']) as $id => $b) {
            // Baris yang scannya tidak ada lagi berarti sudah disimpan atau dibuang dari tab lain.
            $sumber = isset(PembacaanScan::daftarFolder($this->petugas())[$id]) ? PembacaanScan::sumber($id) : null;
            if (! $sumber) {
                $this->addError("baris.$id.pengirim", 'Pindaian ini sudah tidak ada. Mungkin sudah disimpan dari tab lain, atau sudah lebih dari 24 jam.');
                $gagal++;

                continue;
            }
            try {
                $s = $layanan->catat(array_intersect_key($b, array_flip(self::ISI)) + ['tanggal_masuk' => $this->tanggal_masuk], $this->petugas(), new File($sumber));
            } catch (ValidationException $e) {
                foreach ($e->errors() as $isian => $pesan) {
                    $this->addError(in_array($isian, self::ISI, true) ? "baris.$id.$isian" : ($isian === 'tanggal_masuk' ? 'tanggal_masuk' : "baris.$id.pengirim"), $pesan[0]);
                }
                $gagal++;

                continue;
            }
            PembacaanScan::buang($id);
            unset($this->baris[$id]);
            $nomor[] = $s->nomor_urut;
            $tersimpan[] = $s->id;
        }
        $this->periksaKembar();
        if ($nomor) {
            $this->notif(count($nomor).' surat tercatat, nomor urut '.min($nomor).(count($nomor) > 1 ? ' sampai '.max($nomor) : '').'.');
            $this->berubah(...$tersimpan);
        }
        if ($gagal) {
            $this->notif("$gagal surat belum tersimpan. Perbaiki isian yang ditandai merah.", 'bahaya');
        } elseif (! $nomor) {
            $this->notif('Centang surat yang sudah dicocokkan terlebih dahulu.', 'bahaya');
        }
    }

    public function buang(string $id): void
    {
        if (isset(PembacaanScan::daftarFolder($this->petugas())[$id])) {
            PembacaanScan::buang($id);
        }
        unset($this->baris[$id]);
        $this->resetValidation();
        $this->periksaKembar();
    }

    public function render()
    {
        return view('livewire.unggah-folder', [
            'menunggu' => array_values(array_diff(array_keys(PembacaanScan::daftarFolder($this->petugas())), array_keys($this->baris))),
            'dipilih' => count(array_filter($this->baris, fn ($b) => $b['pilih'])),
            'sifat' => Sifat::cases(),
            'saran' => $this->baris ? SuratMasuk::query()->terlihat()->toBase()->selectRaw('pengirim, count(*) n')->groupBy('pengirim')->orderByDesc('n')->limit(500)->pluck('pengirim') : [],
        ]);
    }
}
