<?php

namespace App\Livewire;

use App\Models\SuratKeluar;
use App\Models\SuratMasuk;
use App\Services\LayananSurat;
use App\Services\LayananSuratKeluar;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

/** Tempat berkas kertasnya disimpan, untuk surat masuk dan surat keluar. */
class FormArsip extends Component
{
    use Bantuan;

    public bool $buka = false;

    #[Locked]
    public ?int $id = null;

    #[Locked]
    public bool $keluar = false;

    public string $arsip_lokasi = '';

    public string $arsip_kode = '';

    public string $arsip_sampai = '';

    #[On('buka-form-arsip')]
    public function mulai(int $id, bool $keluar = false): void
    {
        $this->reset();
        $this->resetValidation();
        [$this->id, $this->keluar] = [$id, $keluar];
        $s = $this->surat();
        abort_unless((bool) $s, 404);
        $this->arsip_lokasi = (string) $s->arsip_lokasi;
        $this->arsip_kode = (string) $s->arsip_kode;
        $this->arsip_sampai = $s->arsip_sampai?->format('Y-m-d') ?? '';
        $this->buka = true;
    }

    public function simpan(LayananSurat $masuk, LayananSuratKeluar $keluar): void
    {
        $this->resetValidation();
        $s = ($this->keluar ? $keluar : $masuk)->aturArsip($this->id, $this->only('arsip_lokasi', 'arsip_kode', 'arsip_sampai'), $this->petugas());
        $this->reset();
        $this->notif("Lokasi arsip surat nomor urut $s->nomor_urut tersimpan.");
        $this->berubah($s->id);
    }

    private function surat(): SuratMasuk|SuratKeluar|null
    {
        return $this->id ? ($this->keluar ? SuratKeluar::find($this->id) : SuratMasuk::find($this->id)) : null;
    }

    public function render()
    {
        $lokasi = fn (string $kelas) => $kelas::whereNotNull('arsip_lokasi')->distinct()->orderBy('arsip_lokasi')->limit(200)->pluck('arsip_lokasi');

        return view('livewire.form-arsip', [
            'surat' => $this->surat(),
            'saran' => $this->buka ? $lokasi(SuratMasuk::class)->merge($lokasi(SuratKeluar::class))->unique()->values() : [],
        ]);
    }
}
