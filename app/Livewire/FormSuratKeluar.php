<?php

namespace App\Livewire;

use App\Models\Pengaturan;
use App\Models\PesananNomor;
use App\Models\SuratKeluar;
use App\Models\SuratMasuk;
use App\Models\Unit;
use App\Services\LayananSuratKeluar;
use App\Services\NomorUrut;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithFileUploads;

/** Mencatat surat keluar. Dengan $koreksi terisi: koreksi data oleh Admin. */
class FormSuratKeluar extends Component
{
    use Bantuan, WithFileUploads;

    private const ISI = ['nomor_surat', 'tanggal_surat', 'tujuan', 'perihal', 'penandatangan', 'sifat', 'lampiran', 'tembusan', 'unit_id', 'membalas'];

    public bool $buka = false;

    #[Locked]
    public ?int $koreksi = null;

    /** Terisi bila surat memakai nomor yang sudah dipesan. */
    #[Locked]
    public ?int $pesanan = null;

    public string $kode = '';

    public string $nomor_surat = '';

    /** Saran terakhir; bila isian masih sama, nomor final dibuat ulang saat menyimpan. */
    public string $saran = '';

    public string $tanggal_surat = '';

    public string $tujuan = '';

    public string $perihal = '';

    public string $penandatangan = '';

    public string $sifat = 'biasa';

    public string $lampiran = '';

    public string $tembusan = '';

    public string $unit_id = '';

    /** Nomor urut surat masuk yang dibalas, misalnya 12/2026. */
    public string $membalas = '';

    public string $alasan = '';

    public $scan = null;

    /** Tombol "Buat Balasan" di detail surat masuk membuka halaman ini dengan ?balas=id. */
    public function mount(): void
    {
        if ($id = request()->integer('balas')) {
            $this->mulai(membalas: $id);
            // Supaya form tidak terbuka lagi saat halaman dimuat ulang.
            $this->js("history.replaceState(history.state, '', location.pathname)");
        }
    }

    #[On('buka-form-keluar')]
    public function mulai(?int $koreksi = null, ?int $membalas = null, ?int $pesanan = null): void
    {
        $this->reset();
        $this->resetValidation();
        if ($koreksi) {
            $this->authorize('admin');
            $s = SuratKeluar::with('membalas')->findOrFail($koreksi);
            $this->koreksi = $s->id;
            foreach (['nomor_surat', 'tujuan', 'perihal', 'penandatangan', 'lampiran', 'tembusan', 'unit_id'] as $k) {
                $this->$k = (string) $s->$k;
            }
            $this->sifat = $s->sifat->value;
            $this->tanggal_surat = $s->tanggal_surat->format('Y-m-d');
            $this->membalas = $s->membalas ? "{$s->membalas->nomor_urut}/{$s->membalas->tahun}" : '';
        } else {
            $this->tanggal_surat = today()->format('Y-m-d');
            $this->kode = Pengaturan::ambil('kode_keluar');
            $this->penandatangan = Pengaturan::ambil('kepala_nama');
            if ($pesanan) {
                $p = PesananNomor::menunggu()->findOrFail($pesanan);
                [$this->pesanan, $this->nomor_surat, $this->perihal] = [$p->id, $p->nomor_surat, $p->keperluan];
                $this->tanggal_surat = $p->tanggal_surat->format('Y-m-d');
            } else {
                $this->sarankan();
            }
            if ($membalas) {
                $this->isiBalasan(SuratMasuk::findOrFail($membalas));
            }
        }
        $this->buka = true;
    }

    private function isiBalasan(SuratMasuk $s): void
    {
        $this->membalas = "$s->nomor_urut/$s->tahun";
        $this->unit_id = (string) $s->unit_id;
        if ($s->terlihat()) {
            $this->tujuan = $s->pengirim;
            $this->perihal = mb_substr('Balasan: '.$s->perihal, 0, 1000);
        }
        if ($s->sifat->value === 'rahasia') {
            $this->sifat = 'rahasia';
        }
    }

    public function updated(string $nama): void
    {
        $this->resetValidation($nama);
        if (! $this->koreksi && ! $this->pesanan && in_array($nama, ['kode', 'tanggal_surat'], true)) {
            $this->sarankan();
        }
    }

    public function sarankan(bool $paksa = false): void
    {
        $tahun = (int) substr($this->tanggal_surat, 0, 4) ?: now()->year;
        $baru = LayananSuratKeluar::saran($this->kode, NomorUrut::berikutnya('keluar', $tahun), $tahun);
        if ($paksa || $this->nomor_surat === $this->saran) {
            $this->nomor_surat = $baru;
        }
        $this->saran = $baru;
    }

    public function simpan(LayananSuratKeluar $layanan): void
    {
        $this->resetValidation();
        $data = $this->only(self::ISI);
        if ($this->koreksi) {
            $s = $layanan->koreksi($this->koreksi, $data, $this->alasan, $this->petugas());
            $pesan = "Koreksi surat keluar nomor urut $s->nomor_urut tersimpan.";
        } else {
            $s = $layanan->catat($data, $this->kode, $this->nomor_surat === $this->saran, $this->petugas(), $this->scan, $this->pesanan);
            $pesan = "Surat keluar tercatat: $s->nomor_surat";
        }
        $this->reset();
        $this->notif($pesan);
        $this->berubah($s->id);
    }

    public function render()
    {
        return view('livewire.form-surat-keluar', [
            'daftarTujuan' => $this->buka ? SuratKeluar::query()->terlihat()->toBase()->selectRaw('tujuan, count(*) n')->groupBy('tujuan')->orderByDesc('n')->limit(300)->pluck('tujuan') : [],
            'units' => $this->buka ? Unit::urut()->where(fn ($q) => $q->where('aktif', true)->orWhere('id', (int) $this->unit_id))->get() : [],
            'asal' => $this->buka && trim($this->membalas) !== '' ? LayananSuratKeluar::cariMasuk($this->membalas) : null,
        ]);
    }
}
