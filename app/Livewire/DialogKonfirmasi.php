<?php

namespace App\Livewire;

use App\Models\PesananNomor;
use App\Models\SuratKeluar;
use App\Models\SuratMasuk;
use App\Services\LayananSurat;
use App\Services\LayananSuratKeluar;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

/** Konfirmasi yang selalu menyebutkan surat mana yang terdampak. */
class DialogKonfirmasi extends Component
{
    use Bantuan;

    private const KELUAR = ['hapus_keluar', 'batal_kirim', 'pulih_keluar'];

    public bool $buka = false;

    #[Locked]
    public string $aksi = '';

    #[Locked]
    public array $id = [];

    public string $alasan = '';

    #[On('buka-konfirmasi')]
    public function mulai(string $aksi, array $id): void
    {
        abort_unless(in_array($aksi, ['naikkan', 'batal', 'buka_tindak', 'hapus', 'pulih', 'batal_pesan', ...self::KELUAR], true), 404);
        if ($aksi !== 'naikkan') {
            $this->authorize('admin');
        }
        $this->reset();
        $this->resetValidation();
        [$this->aksi, $this->id, $this->buka] = [$aksi, array_map('intval', $id), true];
    }

    public function jalankan(LayananSurat $masuk, LayananSuratKeluar $keluar)
    {
        $this->resetValidation();
        $u = $this->petugas();
        $id = $this->id[0] ?? 0;
        $aksi = $this->aksi;
        $daftarId = $this->id;
        $pesan = match ($aksi) {
            'naikkan' => $masuk->naikkan($daftarId, $u)->count().' surat diajukan ke pimpinan.',
            'batal' => 'Langkah terakhir dibatalkan. Status sekarang: '.$masuk->batalkanLangkah($id, $this->alasan, $u)->status->label().'.',
            'buka_tindak' => 'Surat nomor urut '.$masuk->bukaTindak($id, $this->alasan, $u)->nomor_urut.' kembali menunggu tindak lanjut.',
            'batal_kirim' => 'Langkah pengiriman surat keluar nomor urut '.$keluar->batalkanKirim($id, $this->alasan, $u)->nomor_urut.' dibatalkan.',
            'hapus' => 'Surat nomor urut '.$masuk->hapus($id, $this->alasan, $u)->nomor_urut.' dihapus. Nomornya tidak digunakan kembali.',
            'hapus_keluar' => 'Surat keluar nomor urut '.$keluar->hapus($id, $this->alasan, $u)->nomor_urut.' dihapus.',
            'pulih' => 'Surat nomor urut '.$masuk->pulihkan($id, $this->alasan, $u)->nomor_urut.' dipulihkan.',
            'pulih_keluar' => 'Surat keluar nomor urut '.$keluar->pulihkan($id, $this->alasan, $u)->nomor_urut.' dipulihkan.',
            'batal_pesan' => 'Pesanan nomor '.$keluar->batalkanPesanan($id, $this->alasan, $u)->nomor_surat.' dibatalkan. Nomor urutnya tidak digunakan kembali.',
        };
        $this->reset();
        if (str_starts_with($aksi, 'hapus')) {
            // Halaman detailnya sudah tidak ada, jadi selalu kembali ke daftar.
            session()->flash('notif', ['pesan' => $pesan]);

            return $this->redirectRoute($aksi === 'hapus' ? 'surat-masuk' : 'surat-keluar', navigate: true);
        }
        $this->notif($pesan);
        $aksi === 'batal_pesan' ? $this->berubah() : $this->berubah(...$daftarId);
    }

    public function render()
    {
        $model = match (true) {
            $this->aksi === 'batal_pesan' => PesananNomor::query(),
            in_array($this->aksi, self::KELUAR, true) => SuratKeluar::query(),
            default => SuratMasuk::query(),
        };
        if (str_starts_with($this->aksi, 'pulih')) {
            $model->onlyTrashed();
        }

        return view('livewire.dialog-konfirmasi', ['daftar' => $this->id ? $model->whereIn('id', $this->id)->orderBy('nomor_urut')->get() : collect()]);
    }
}
