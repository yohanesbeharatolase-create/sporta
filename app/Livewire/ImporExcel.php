<?php

namespace App\Livewire;

use App\Services\Impor;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.app', ['judul' => 'Impor Excel Lama', 'keterangan' => 'Pindahkan buku surat masuk yang lama ke SPORTA'])]
class ImporExcel extends Component
{
    use Bantuan, WithFileUploads;

    public $berkas = null;

    public string $folder = '';

    public bool $diperiksa = false;

    public function updated(): void
    {
        $this->diperiksa = false;
        $this->resetValidation();
    }

    public function periksa(): void
    {
        $this->validate(['berkas' => 'required|file|max:30720|extensions:xlsx', 'folder' => 'nullable|string|max:400'], ['berkas.required' => 'Pilih berkas Excel terlebih dahulu.']);
        $this->baca();
        $this->diperiksa = true;
    }

    public function simpan(Impor $impor)
    {
        $this->authorize('admin');
        $this->validate(['berkas' => 'required|file|max:30720|extensions:xlsx']);
        $n = $impor->simpan($this->baca(), $this->petugas());
        $this->berkas->delete();
        session()->flash('notif', ['pesan' => "$n surat lama berhasil diimpor."]);

        return $this->redirectRoute('surat-masuk');
    }

    private function baca(): array
    {
        $this->authorize('admin');

        return app(Impor::class)->baca($this->berkas->getRealPath(), $this->folder);
    }

    public function render()
    {
        // Selalu dibaca ulang dari file, bukan dari data yang lewat browser.
        $baris = $this->diperiksa && $this->berkas ? collect($this->baca()) : collect();
        $salah = $baris->filter(fn ($b) => $b['masalah'] !== []);

        return view('livewire.impor-excel', [
            'jumlah' => $baris->count(),
            'salah' => $salah,
            'tanpaScan' => $baris->whereNull('scan')->count(),
            'perStatus' => $baris->countBy('data.status'),
            'contoh' => $baris->take(15),
        ]);
    }
}
