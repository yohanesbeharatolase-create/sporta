<?php

namespace App\Livewire;

use App\Models\SuratKeluar;
use App\Models\SuratMasuk;
use App\Models\Unit;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app', ['judul' => 'Rekap & Excel', 'keterangan' => 'Unduh rekap dan cetak buku agenda'])]
class Rekap extends Component
{
    public string $dari = '';

    public string $sampai = '';

    public string $unit = '';

    public bool $rahasia = false;

    public function mount(): void
    {
        $this->periode('bulan');
    }

    public function periode(string $p): void
    {
        [$this->dari, $this->sampai] = match ($p) {
            'bulan' => [now()->startOfMonth()->format('Y-m-d'), now()->endOfMonth()->format('Y-m-d')],
            'lalu' => [now()->startOfMonth()->subMonth()->format('Y-m-d'), now()->startOfMonth()->subDay()->format('Y-m-d')],
            'tahun' => [now()->startOfYear()->format('Y-m-d'), now()->endOfYear()->format('Y-m-d')],
            default => ['', ''],
        };
    }

    public function render()
    {
        $f = $this->only('dari', 'sampai', 'unit');
        foreach (['dari', 'sampai'] as $t) {
            $f[$t] = preg_match('/^\d{4}-\d{2}-\d{2}$/', $f[$t]) ? $f[$t] : '';
        }
        // Arsip Umum dan Tidak ACC hanya berlaku untuk surat masuk.
        $keluar = fn () => SuratKeluar::saring($f);
        $q = fn () => SuratMasuk::saring($f);

        return view('livewire.rekap', [
            'units' => Unit::urut()->get(),
            'param' => array_filter($f),
            'jumlah' => $q()->count(),
            'tanpaScan' => $q()->whereNull('scan_surat')->count(),
            'jumlahRahasia' => $q()->where('sifat', 'rahasia')->whereNotNull('scan_surat')->count(),
            'jumlahKeluar' => $keluar()->count(),
            'keluarPerUnit' => $keluar()->toBase()->selectRaw('unit_id, count(*) n')->groupBy('unit_id')->pluck('n', 'unit_id'),
            'contoh' => $q()->with('unit')->orderBy('tahun')->orderBy('nomor_urut')->limit(8)->get(),
        ]);
    }
}
