<?php

namespace App\Livewire;

use App\Models\SuratKeluar;
use Livewire\Attributes\On;
use Livewire\Component;

#[On('surat-berubah')]
class DetailSuratKeluar extends Component
{
    use Bantuan;

    public SuratKeluar $surat;

    public function render()
    {
        $this->surat->load('unit', 'petugas', 'membalas', 'riwayat.petugas');

        return view('livewire.detail-surat-keluar', ['boleh' => $this->surat->terlihat()])
            ->layout('layouts.app', ['judul' => "Surat keluar {$this->surat->nomor_urut}/{$this->surat->tahun}", 'keterangan' => $this->surat->tampil('tujuan')]);
    }
}
