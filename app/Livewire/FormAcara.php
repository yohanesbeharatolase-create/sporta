<?php

namespace App\Livewire;

use App\Models\SuratMasuk;
use App\Services\JadwalAcara;
use App\Services\LayananSurat;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

/** Jadwal undangan dan siapa yang hadir atau mewakili. */
class FormAcara extends Component
{
    use Bantuan;

    public bool $buka = false;

    #[Locked]
    public ?int $id = null;

    public string $acara_tanggal = '';

    public string $acara_jam = '';

    public string $acara_tempat = '';

    public string $acara_petugas = '';

    /** Peringatan bentrok yang sedang tampil. */
    #[Locked]
    public string $bentrok = '';

    #[On('buka-form-acara')]
    public function mulai(int $id): void
    {
        $this->reset();
        $this->resetValidation();
        $s = SuratMasuk::findOrFail($id);
        abort_unless($s->terlihat(), 403);
        $this->id = $s->id;
        $this->acara_tanggal = $s->acara_tanggal?->format('Y-m-d') ?? '';
        $this->acara_jam = (string) $s->acara_jam;
        $this->acara_tempat = (string) $s->acara_tempat;
        $this->acara_petugas = (string) $s->acara_petugas;
        $this->buka = true;
    }

    public function simpan(LayananSurat $layanan): void
    {
        $this->resetValidation();
        // Peringatan harus sempat terlihat sekali; menekan Simpan lagi berarti tetap disimpan.
        $bentrok = $this->cariBentrok();
        if ($bentrok !== '' && $bentrok !== $this->bentrok) {
            $this->bentrok = $bentrok;

            return;
        }
        $s = $layanan->aturAcara($this->id, $this->only('acara_tanggal', 'acara_jam', 'acara_tempat', 'acara_petugas'), $this->petugas());
        $this->reset();
        $this->notif("Jadwal acara surat nomor urut $s->nomor_urut tersimpan.");
        $this->berubah($s->id);
    }

    private function cariBentrok(): string
    {
        return JadwalAcara::bentrok($this->acara_tanggal, $this->acara_jam, $this->acara_petugas, $this->id)->take(3)
            ->map(fn (SuratMasuk $s) => "{$s->acara_petugas} sudah dijadwalkan ".tgl($s->acara_tanggal).($s->acara_jam ? " pukul $s->acara_jam" : ' (jam belum diisi)')." di undangan nomor urut $s->nomor_urut/$s->tahun, $s->perihal.")
            ->implode("\n");
    }

    public function render()
    {
        return view('livewire.form-acara', [
            'surat' => $this->id ? SuratMasuk::find($this->id) : null,
            // Nama yang ditulis sama membuat jadwal bentrok lebih mudah dikenali.
            'saran' => $this->buka ? SuratMasuk::query()->terlihat()->whereNotNull('acara_petugas')->toBase()->selectRaw('acara_petugas, count(*) n')->groupBy('acara_petugas')->orderByDesc('n')->limit(200)->pluck('acara_petugas') : [],
        ]);
    }
}
