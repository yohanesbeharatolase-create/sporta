<?php

namespace App\Livewire;

use App\Models\IsiScan;
use App\Models\SuratMasuk;
use App\Models\Unit;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app', ['judul' => 'Surat Masuk', 'keterangan' => 'Catat surat sekali, lalu pantau hingga diterima bidang'])]
class DaftarSuratMasuk extends Component
{
    use Bantuan, WithPagination;

    #[Url(except: '')]
    public string $cari = '';

    #[Url(except: '')]
    public string $status = '';

    #[Url(except: '')]
    public string $unit = '';

    #[Url(except: '')]
    public string $sifat = '';

    #[Url(except: '')]
    public string $dari = '';

    #[Url(except: '')]
    public string $sampai = '';

    public array $pilih = [];

    public array $sorot = [];

    public function updated(string $nama): void
    {
        if (! str_starts_with($nama, 'pilih')) {
            $this->resetPage();
            $this->pilih = [];
        }
        $this->sorot = [];
    }

    #[On('surat-berubah')]
    public function segarkan(array $id = []): void
    {
        $this->sorot = $id;
        $this->pilih = [];
    }

    public function bersihkan(): void
    {
        $this->reset('cari', 'status', 'unit', 'sifat', 'dari', 'sampai', 'pilih', 'sorot');
        $this->resetPage();
    }

    public function render()
    {
        $f = $this->only('cari', 'status', 'unit', 'sifat', 'dari', 'sampai');
        foreach (['dari', 'sampai'] as $t) {
            $f[$t] = preg_match('/^\d{4}-\d{2}-\d{2}$/', $f[$t]) ? $f[$t] : '';
        }
        $terpilih = $this->pilih ? SuratMasuk::whereIn('id', array_map('intval', $this->pilih))->get(['id', 'status']) : collect();

        $daftar = SuratMasuk::with('unit', 'balasan')->saring($f)->orderByDesc('tahun')->orderByDesc('nomor_urut')->paginate(20);

        return view('livewire.daftar-surat-masuk', [
            'daftar' => $daftar,
            'cuplikan' => IsiScan::cuplikan($daftar->items(), $this->cari),
            'units' => Unit::urut()->get(),
            'adaSaringan' => implode('', $f) !== '',
            'bisaNaik' => $terpilih->isNotEmpty() && $terpilih->every(fn ($s) => $s->status->value === 'dicatat'),
            'bisaCetak' => $terpilih->isNotEmpty() && $terpilih->every(fn ($s) => $s->status->value === 'turun'),
        ]);
    }
}
