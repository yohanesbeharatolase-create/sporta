<?php

namespace App\Livewire;

use App\Models\SuratMasuk;
use Livewire\Attributes\On;
use Livewire\Component;

#[On('surat-berubah')]
class LencanaMenu extends Component
{
    public function render()
    {
        return view('livewire.lencana-menu', ['jumlah' => SuratMasuk::where('status', 'dicatat')->count()]);
    }
}
