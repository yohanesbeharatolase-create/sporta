<?php

namespace App\Livewire;

use App\Models\IsiScan;
use App\Models\PesananNomor;
use App\Models\SuratKeluar;
use App\Models\Unit;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app', ['judul' => 'Surat Keluar', 'keterangan' => 'Surat yang dikirim oleh Dinas'])]
class DaftarSuratKeluar extends Component
{
    use WithPagination;

    #[Url(except: '')]
    public string $cari = '';

    #[Url(except: '')]
    public string $keadaan = '';

    #[Url(except: '')]
    public string $unit = '';

    #[Url(except: '')]
    public string $dari = '';

    #[Url(except: '')]
    public string $sampai = '';

    public array $sorot = [];

    public function updated(): void
    {
        $this->resetPage();
        $this->sorot = [];
    }

    #[On('surat-berubah')]
    public function segarkan(array $id = []): void
    {
        $this->sorot = $id;
    }

    public function bersihkan(): void
    {
        $this->reset();
        $this->resetPage();
    }

    public function render()
    {
        $f = $this->only('cari', 'keadaan', 'unit', 'dari', 'sampai');
        foreach (['dari', 'sampai'] as $t) {
            $f[$t] = preg_match('/^\d{4}-\d{2}-\d{2}$/', $f[$t]) ? $f[$t] : '';
        }

        $daftar = SuratKeluar::with('unit')->saring($f)->orderByDesc('tahun')->orderByDesc('nomor_urut')->paginate(20);

        return view('livewire.daftar-surat-keluar', [
            'daftar' => $daftar,
            'cuplikan' => IsiScan::cuplikan($daftar->items(), $this->cari),
            'pesanan' => PesananNomor::with('petugas')->menunggu()->orderBy('tahun')->orderBy('nomor_urut')->get(),
            'units' => Unit::urut()->get(),
            'saringan' => array_filter($f),
        ]);
    }
}
