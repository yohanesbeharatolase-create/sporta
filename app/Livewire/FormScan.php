<?php

namespace App\Livewire;

use App\Models\SuratKeluar;
use App\Models\SuratMasuk;
use App\Services\LayananSurat;
use App\Services\LayananSuratKeluar;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithFileUploads;

class FormScan extends Component
{
    use Bantuan, WithFileUploads;

    public bool $buka = false;

    #[Locked]
    public ?int $id = null;

    #[Locked]
    public bool $keluar = false;

    public $scan = null;

    #[On('buka-form-scan')]
    public function mulai(int $id, bool $keluar = false): void
    {
        $this->reset();
        $this->resetValidation();
        [$this->id, $this->keluar, $this->buka] = [$id, $keluar, true];
    }

    public function simpan(LayananSurat $masuk, LayananSuratKeluar $keluar): void
    {
        $this->resetValidation();
        $s = ($this->keluar ? $keluar : $masuk)->susulkanScan($this->id, $this->scan, $this->petugas());
        $this->reset();
        $this->notif("Pindaian surat nomor urut $s->nomor_urut tersimpan.");
        $this->berubah($s->id);
    }

    public function render()
    {
        return view('livewire.form-scan', ['surat' => $this->id ? ($this->keluar ? SuratKeluar::find($this->id) : SuratMasuk::find($this->id)) : null]);
    }
}
