<?php

namespace App\Livewire;

use App\Models\Pengaturan;
use App\Models\SuratMasuk;
use App\Services\Baca\PembacaanScan;
use App\Services\Berkas;
use App\Services\LayananSurat;
use App\Services\NomorUrut;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithFileUploads;

/** Mencatat surat baru. Dengan $koreksi terisi: koreksi data oleh Admin. */
class FormSuratMasuk extends Component
{
    use Bantuan, WithFileUploads;

    public bool $buka = false;

    #[\Livewire\Attributes\Locked]
    public ?int $koreksi = null;

    public string $pengirim = '';

    public string $tanggal_surat = '';

    public string $nomor_surat = '';

    public string $perihal = '';

    public string $tanggal_masuk = '';

    public string $sifat = 'biasa';

    public string $catatan = '';

    public string $lampiran = '';

    public string $tembusan = '';

    public bool $undangan = false;

    public string $acara_tanggal = '';

    public string $acara_jam = '';

    public string $acara_tempat = '';

    public string $alasan = '';

    public $scan = null;

    /** Folder pembacaan untuk scan yang sedang dipilih. */
    #[Locked]
    public ?string $bacaId = null;

    public ?string $kembar = null;

    private const ISI = ['pengirim', 'tanggal_surat', 'nomor_surat', 'perihal', 'tanggal_masuk', 'sifat', 'catatan', 'lampiran', 'tembusan', 'acara_tanggal', 'acara_jam', 'acara_tempat'];

    #[On('buka-form-surat')]
    public function mulai(?int $koreksi = null): void
    {
        PembacaanScan::buang($this->bacaId);
        $this->reset();
        $this->resetValidation();
        $this->tanggal_masuk = today()->format('Y-m-d');
        if ($koreksi) {
            $this->authorize('admin');
            $s = SuratMasuk::findOrFail($koreksi);
            $this->koreksi = $s->id;
            $this->fill(['pengirim' => $s->pengirim, 'nomor_surat' => $s->nomor_surat, 'perihal' => $s->perihal, 'catatan' => (string) $s->catatan,
                'lampiran' => (string) $s->lampiran, 'tembusan' => (string) $s->tembusan, 'undangan' => $s->acara_tanggal !== null,
                'acara_tanggal' => $s->acara_tanggal?->format('Y-m-d') ?? '', 'acara_jam' => (string) $s->acara_jam, 'acara_tempat' => (string) $s->acara_tempat,
                'sifat' => $s->sifat->value, 'tanggal_surat' => $s->tanggal_surat->format('Y-m-d'), 'tanggal_masuk' => $s->tanggal_masuk->format('Y-m-d')]);
        }
        $this->buka = true;
    }

    public function updated(string $nama): void
    {
        $this->resetValidation($nama);
        if (in_array($nama, ['pengirim', 'nomor_surat', 'tanggal_surat'], true)) {
            $this->kembar = $this->cariKembar();
        }
        if ($nama === 'scan' && ! $this->koreksi) {
            $this->siapkanBaca(self::bacaAktif());
        }
    }

    public static function bacaAktif(): bool
    {
        return Pengaturan::ambil('baca_scan') === '1';
    }

    /** Hasilnya dikirim ke layar lewat rute baca-scan; form ini tidak pernah menyimpan sendiri. */
    private function siapkanBaca(bool $baca, bool $ulang = false): void
    {
        PembacaanScan::buang($this->bacaId);
        $this->bacaId = null;
        if (! $this->scan) {
            return;
        }
        try {
            Berkas::periksa($this->scan, 'scan');
        } catch (ValidationException $e) {
            $this->scan = null;
            $this->dispatch('baca-siap', id: null, baca: false, ulang: false);
            throw $e;
        }
        $this->bacaId = PembacaanScan::mulai($this->scan->getRealPath(), $this->petugas(), $baca);
        $this->dispatch('baca-siap', id: $this->bacaId, baca: $baca, ulang: $ulang);
    }

    public function bacaUlang(): void
    {
        $this->siapkanBaca(self::bacaAktif(), true);
    }

    /** Dipanggil saat form ditutup tanpa disimpan. */
    public function tutupBaca(): void
    {
        PembacaanScan::buang($this->bacaId);
        $this->reset('bacaId', 'scan');
    }

    public function simpan(LayananSurat $layanan): void
    {
        $this->resetValidation();
        $data = $this->only(self::ISI);
        if (! $this->undangan) {
            $data = ['acara_tanggal' => '', 'acara_jam' => '', 'acara_tempat' => ''] + $data;
        } elseif ($this->acara_tanggal === '') {
            throw ValidationException::withMessages(['acara_tanggal' => 'Isi tanggal acaranya atau hapus centang undangan.']);
        }

        if ($this->koreksi) {
            $s = $layanan->koreksiData($this->koreksi, $data, $this->alasan, $this->petugas());
            $pesan = "Koreksi surat nomor urut $s->nomor_urut tersimpan.";
        } else {
            // Peringatan kembar harus sempat terlihat sekali sebelum surat disimpan.
            $kembar = $this->cariKembar();
            if ($kembar && $kembar !== $this->kembar) {
                $this->kembar = $kembar;

                return;
            }
            $s = $layanan->catat($data, $this->petugas(), $this->scan);
            $pesan = "Surat tercatat dengan nomor urut $s->nomor_urut.";
        }
        PembacaanScan::buang($this->bacaId);
        $this->reset();
        $this->notif($pesan);
        $this->berubah($s->id);
    }

    private function cariKembar(): ?string
    {
        return LayananSurat::kembar($this->pengirim, $this->nomor_surat, $this->tanggal_surat, $this->koreksi);
    }

    public function render()
    {
        $tahun = (int) substr($this->tanggal_masuk, 0, 4);

        return view('livewire.form-surat-masuk', [
            'gambar' => $this->bacaId && ! str_ends_with((string) PembacaanScan::sumber($this->bacaId), '.pdf'),
            'nomorUrut' => match (true) {
                ! $this->buka => '',
                $this->koreksi !== null => SuratMasuk::whereKey($this->koreksi)->value('nomor_urut'),
                default => $tahun > 1989 ? NomorUrut::berikutnya('masuk', $tahun) : '-',
            },
            'saran' => $this->buka ? SuratMasuk::query()->terlihat()->toBase()->selectRaw('pengirim, count(*) n')->groupBy('pengirim')->orderByDesc('n')->limit(500)->pluck('pengirim') : [],
        ]);
    }
}
