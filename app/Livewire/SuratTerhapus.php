<?php

namespace App\Livewire;

use App\Models\SuratKeluar;
use App\Models\SuratMasuk;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/** Isi tab "Surat Terhapus" di Pengaturan. */
#[On('surat-berubah')]
class SuratTerhapus extends Component
{
    use WithPagination;

    public const TAB = ['masuk' => 'Surat Masuk', 'keluar' => 'Surat Keluar'];

    /** Nama halaman sendiri, supaya tidak bercampur dengan tab lain di Pengaturan. */
    private const HALAMAN = 'hal_terhapus';

    #[Url(as: 'surat')]
    public string $tab = 'masuk';

    #[Url(except: '')]
    public string $cari = '';

    public function boot(): void
    {
        // Diperiksa pada setiap permintaan, termasuk aksi Livewire.
        $this->authorize('admin');
    }

    public function updated(): void
    {
        $this->resetPage(self::HALAMAN);
    }

    public function render()
    {
        $keluar = $this->tab === 'keluar';

        return view('livewire.surat-terhapus', [
            'keluar' => $keluar,
            'daftar' => ($keluar ? SuratKeluar::onlyTrashed() : SuratMasuk::onlyTrashed()->with('unit'))->with('penghapusan.petugas')
                ->saring(['cari' => $this->cari])->orderByDesc('deleted_at')->orderByDesc('id')->paginate(20, pageName: self::HALAMAN),
        ]);
    }
}
