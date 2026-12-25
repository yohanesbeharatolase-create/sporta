<?php

namespace App\Livewire;

use Livewire\Attributes\Layout;
use Livewire\Component;

/** Pengaturan untuk petugas Umum: hanya akunnya sendiri. Admin memakai tab "Akun Saya" di Pengaturan. */
#[Layout('layouts.app', ['judul' => 'Pengaturan', 'keterangan' => 'Akun Anda di SPORTA'])]
class HalamanAkun extends Component
{
    public function mount()
    {
        if (auth()->user()->admin()) {
            return $this->redirectRoute('pengaturan', ['tab' => 'saya']);
        }
    }

    public function render()
    {
        return view('livewire.halaman-akun');
    }
}
