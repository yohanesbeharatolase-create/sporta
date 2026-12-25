<?php

namespace App\Livewire;

use App\Models\SuratMasuk;
use App\Services\JadwalAcara;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app', ['judul' => 'Agenda Undangan', 'keterangan' => 'Acara dari surat masuk dan nama yang akan hadir'])]
class AgendaUndangan extends Component
{
    use Bantuan, WithPagination;

    #[Url(except: '')]
    public string $waktu = '';

    public array $sorot = [];

    public function updated(): void
    {
        $this->resetPage();
    }

    #[On('surat-berubah')]
    public function segarkan(array $id = []): void
    {
        $this->sorot = $id;
    }

    public function render()
    {
        $lewat = $this->waktu === 'lewat';
        $arah = $lewat ? 'desc' : 'asc';

        $daftar = SuratMasuk::with('unit')->whereDate('acara_tanggal', $lewat ? '<' : '>=', today())
            ->orderBy('acara_tanggal', $arah)->orderBy('acara_jam', $arah)->orderBy('id')->paginate(20);

        return view('livewire.agenda-undangan', [
            'lewat' => $lewat,
            'daftar' => $daftar,
            'bentrok' => $lewat ? [] : JadwalAcara::untukDaftar($daftar->items()),
        ]);
    }
}
