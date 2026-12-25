<?php

namespace App\Livewire;

use App\Models\SuratMasuk;
use App\Services\LayananSurat;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithFileUploads;

class FormPenerima extends Component
{
    use Bantuan, WithFileUploads;

    public bool $buka = false;

    #[Locked]
    public array $id = [];

    public string $penerima = '';

    public string $tanggal_diterima = '';

    public $scan = null;

    #[On('buka-form-penerima')]
    public function mulai(array $id): void
    {
        $this->reset();
        $this->resetValidation();
        $this->id = array_map('intval', $id);
        $this->tanggal_diterima = today()->format('Y-m-d');
        $this->buka = $this->id !== [];
    }

    public function simpan(LayananSurat $layanan): void
    {
        $this->resetValidation();
        $daftar = $layanan->catatPenerima($this->id, $this->only('penerima', 'tanggal_diterima'), $this->petugas(), $this->scan);
        $this->reset();
        $this->notif($daftar->count() > 1 ? $daftar->count().' surat selesai: Diterima Bidang.' : "Surat nomor urut {$daftar->first()->nomor_urut} selesai: Diterima Bidang.");
        $this->berubah(...$daftar->pluck('id')->all());
    }

    public function render()
    {
        $daftar = $this->id ? SuratMasuk::with('unit')->whereIn('id', $this->id)->orderBy('tahun')->orderBy('nomor_urut')->get() : collect();

        return view('livewire.form-penerima', [
            'daftar' => $daftar,
            'saran' => $daftar->isEmpty() ? [] : SuratMasuk::where('unit_id', $daftar->first()->unit_id)->whereNotNull('penerima')->toBase()->selectRaw('penerima, count(*) n')->groupBy('penerima')->orderByDesc('n')->limit(50)->pluck('penerima'),
        ]);
    }
}
