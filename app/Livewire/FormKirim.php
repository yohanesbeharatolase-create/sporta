<?php

namespace App\Livewire;

use App\Models\SuratKeluar;
use App\Services\LayananSuratKeluar;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithFileUploads;

/** Surat keluar: tandai dikirim dulu, lalu catat penerimanya. */
class FormKirim extends Component
{
    use Bantuan, WithFileUploads;

    public bool $buka = false;

    #[Locked]
    public ?int $id = null;

    #[Locked]
    public bool $terima = false;

    public string $dikirim_pada = '';

    public string $cara_kirim = 'Diantar langsung';

    public string $penerima = '';

    public string $tanggal_diterima = '';

    public $scan = null;

    #[On('buka-form-kirim')]
    public function mulai(int $id): void
    {
        $this->reset();
        $this->resetValidation();
        $s = SuratKeluar::findOrFail($id);
        $this->id = $id;
        $this->terima = $s->dikirim_pada !== null;
        $this->dikirim_pada = $this->tanggal_diterima = today()->format('Y-m-d');
        $this->buka = true;
    }

    public function simpan(LayananSuratKeluar $layanan): void
    {
        $this->resetValidation();
        $s = $this->terima
            ? $layanan->catatPenerima($this->id, $this->only('penerima', 'tanggal_diterima'), $this->petugas(), $this->scan)
            : $layanan->tandaiDikirim($this->id, $this->only('dikirim_pada', 'cara_kirim'), $this->petugas());
        $this->reset();
        $this->notif("Surat keluar nomor urut $s->nomor_urut: ".SuratKeluar::KEADAAN[$s->keadaan()].'.');
        $this->berubah($s->id);
    }

    public function render()
    {
        return view('livewire.form-kirim', ['surat' => $this->id ? SuratKeluar::find($this->id) : null]);
    }
}
