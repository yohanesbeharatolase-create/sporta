<?php

namespace App\Livewire;

use App\Models\SuratMasuk;
use App\Services\LayananSurat;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

class FormTindak extends Component
{
    use Bantuan;

    public bool $buka = false;

    #[Locked]
    public ?int $id = null;

    public string $ditindak_pada = '';

    public string $tindak_catatan = '';

    #[On('buka-form-tindak')]
    public function mulai(int $id): void
    {
        $this->reset();
        $this->resetValidation();
        $this->id = SuratMasuk::findOrFail($id)->id;
        $this->ditindak_pada = today()->format('Y-m-d');
        $this->buka = true;
    }

    public function simpan(LayananSurat $layanan): void
    {
        $this->resetValidation();
        $s = $layanan->catatTindak($this->id, $this->only('ditindak_pada', 'tindak_catatan'), $this->petugas());
        $this->reset();
        $this->notif("Tindak lanjut surat nomor urut $s->nomor_urut selesai.");
        $this->berubah($s->id);
    }

    public function render()
    {
        return view('livewire.form-tindak', ['surat' => $this->id ? SuratMasuk::find($this->id) : null]);
    }
}
