<?php

namespace App\Livewire;

use App\Models\User;
use App\Services\HariKerja;
use Livewire\Attributes\On;
use Livewire\Component;

#[On('surat-berubah')]
class Lonceng extends Component
{
    public function render()
    {
        $pendaftar = auth()->user()?->admin() ? User::where('menunggu', true)->count() : 0;
        $tenggat = HariKerja::tenggatDekat()->limit(6)->get();

        return view('livewire.lonceng', [
            // Satu surat bisa tertahan sekaligus dekat tenggat; tetap dihitung sekali.
            'jumlah' => HariKerja::perluPerhatian()->pluck('id')->merge(HariKerja::tenggatDekat()->pluck('id'))->unique()->count(),
            'pendaftar' => $pendaftar,
            'tenggat' => $tenggat,
            // Yang sudah tampil di Tenggat tidak diulang di Surat tertahan.
            'daftar' => HariKerja::perluPerhatian()->whereNotIn('id', $tenggat->modelKeys())->limit(6)->get(),
        ]);
    }
}
