<?php

namespace App\Livewire;

use App\Models\Pengaturan;
use App\Services\LayananSuratKeluar;
use App\Services\NomorUrut;
use Livewire\Attributes\On;
use Livewire\Component;

/** Memesan nomor surat keluar sebelum data suratnya lengkap. */
class FormPesanNomor extends Component
{
    use Bantuan;

    public bool $buka = false;

    public string $kode = '';

    public string $nomor_surat = '';

    /** Saran terakhir; bila isian masih sama, nomor final dibuat ulang saat menyimpan. */
    public string $saran = '';

    public string $tanggal_surat = '';

    public string $keperluan = '';

    #[On('buka-form-pesan')]
    public function mulai(): void
    {
        $this->reset();
        $this->resetValidation();
        $this->tanggal_surat = today()->format('Y-m-d');
        $this->kode = Pengaturan::ambil('kode_keluar');
        $this->sarankan();
        $this->buka = true;
    }

    public function updated(string $nama): void
    {
        $this->resetValidation($nama);
        if (in_array($nama, ['kode', 'tanggal_surat'], true)) {
            $this->sarankan();
        }
    }

    public function sarankan(bool $paksa = false): void
    {
        $tahun = (int) substr($this->tanggal_surat, 0, 4) ?: now()->year;
        $baru = LayananSuratKeluar::saran($this->kode, NomorUrut::berikutnya('keluar', $tahun), $tahun);
        if ($paksa || $this->nomor_surat === $this->saran) {
            $this->nomor_surat = $baru;
        }
        $this->saran = $baru;
    }

    public function simpan(LayananSuratKeluar $layanan): void
    {
        $this->resetValidation();
        $p = $layanan->pesan($this->only('nomor_surat', 'tanggal_surat', 'keperluan'), $this->kode, $this->nomor_surat === $this->saran, $this->petugas());
        $this->reset();
        $this->notif("Nomor dipesan: $p->nomor_surat");
        $this->berubah();
    }

    public function render()
    {
        return view('livewire.form-pesan-nomor');
    }
}
