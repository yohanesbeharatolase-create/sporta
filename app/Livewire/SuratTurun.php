<?php

namespace App\Livewire;

use App\Models\SuratMasuk;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Component;

#[Layout('layouts.app', ['judul' => 'Pengantaran Surat', 'keterangan' => 'Surat yang telah didisposisikan dan perlu diantar ke unit tujuan'])]
class SuratTurun extends Component
{
    use Bantuan;

    public array $pilih = [];

    public array $sorot = [];

    #[On('surat-berubah')]
    public function segarkan(array $id = []): void
    {
        $this->sorot = $id;
        $this->pilih = [];
    }

    public function render()
    {
        return view('livewire.surat-turun', [
            'kelompok' => SuratMasuk::with('unit')->where('status', 'turun')->orderBy('tahun')->orderBy('nomor_urut')->get()
                ->groupBy('unit_id')->sortBy(fn ($g) => [$g->first()->unit->urutan, $g->first()->unit_id]),
        ]);
    }
}
