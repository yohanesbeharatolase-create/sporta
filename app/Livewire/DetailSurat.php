<?php

namespace App\Livewire;

use App\Models\SuratMasuk;
use Livewire\Attributes\On;
use Livewire\Component;

#[On('surat-berubah')]
class DetailSurat extends Component
{
    use Bantuan;

    public SuratMasuk $surat;

    public function render()
    {
        $this->surat->load('unit', 'petugas', 'riwayat.petugas', 'balasan');

        return view('livewire.detail-surat', ['boleh' => $this->surat->scanBolehDibuka($this->petugas())])
            ->layout('layouts.app', ['judul' => "Surat nomor urut {$this->surat->nomor_urut}/{$this->surat->tahun}", 'keterangan' => $this->surat->tampil('pengirim')]);
    }
}
