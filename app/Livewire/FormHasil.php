<?php

namespace App\Livewire;

use App\Models\SuratMasuk;
use App\Models\Unit;
use App\Services\LayananSurat;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithFileUploads;

class FormHasil extends Component
{
    use Bantuan, WithFileUploads;

    public bool $buka = false;

    #[Locked]
    public ?int $id = null;

    #[Locked]
    public bool $koreksi = false;

    public string $hasil = '';

    public string $tanggal_keputusan = '';

    public string $tujuan = '';

    public array $instruksi = [];

    public string $catatan_disposisi = '';

    public string $tenggat = '';

    public string $alasan_tolak = '';

    public string $alasan = '';

    public $scan = null;

    #[On('buka-form-hasil')]
    public function mulai(int $id, bool $koreksi = false): void
    {
        $this->reset();
        $this->resetValidation();
        $s = SuratMasuk::findOrFail($id);
        $this->id = $id;
        $this->tanggal_keputusan = today()->format('Y-m-d');
        if ($koreksi) {
            $this->authorize('admin');
            $this->koreksi = true;
            $this->hasil = (string) $s->hasil;
            $this->tanggal_keputusan = $s->tanggal_keputusan?->format('Y-m-d') ?? '';
            $this->tujuan = $s->arsip_umum ? 'arsip' : (string) $s->unit_id;
            $this->instruksi = $s->instruksi ?? [];
            $this->catatan_disposisi = (string) $s->catatan_disposisi;
            $this->tenggat = $s->tenggat?->format('Y-m-d') ?? '';
            $this->alasan_tolak = (string) $s->alasan_tolak;
        }
        $this->buka = true;
    }

    public function simpan(LayananSurat $layanan): void
    {
        $this->resetValidation();
        $data = $this->only('hasil', 'tanggal_keputusan', 'tujuan', 'instruksi', 'catatan_disposisi', 'tenggat', 'alasan_tolak');
        $s = $this->koreksi
            ? $layanan->koreksiHasil($this->id, $data, $this->alasan, $this->petugas(), $this->scan)
            : $layanan->catatHasil($this->id, $data, $this->petugas(), $this->scan);
        $koreksi = $this->koreksi;
        $this->reset();
        $this->notif(($koreksi ? 'Koreksi hasil' : 'Hasil')." surat nomor urut $s->nomor_urut tersimpan. Status: {$s->status->label()}.");
        $this->berubah($s->id);
    }

    public function render()
    {
        $surat = $this->id ? SuratMasuk::find($this->id) : null;

        return view('livewire.form-hasil', [
            'surat' => $surat,
            'units' => $this->buka ? Unit::urut()->where(fn ($q) => $q->where('aktif', true)->orWhere('id', $surat?->unit_id))->get() : [],
        ]);
    }
}
