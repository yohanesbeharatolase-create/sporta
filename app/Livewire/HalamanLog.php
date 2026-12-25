<?php

namespace App\Livewire;

use App\Models\LogAktivitas;
use App\Models\User;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/** Isi tab "Log Aktivitas" di Pengaturan. */
class HalamanLog extends Component
{
    use WithPagination;

    /** Nama halaman sendiri, supaya tidak bercampur dengan tab lain di Pengaturan. */
    private const HALAMAN = 'hal_log';

    #[Url(except: '')]
    public string $petugas = '';

    #[Url(except: '')]
    public string $jenis = '';

    #[Url(except: '')]
    public string $dari = '';

    #[Url(except: '')]
    public string $sampai = '';

    public function boot(): void
    {
        // Diperiksa pada setiap permintaan, termasuk aksi Livewire.
        $this->authorize('admin');
    }

    public function updated(): void
    {
        $this->resetPage(self::HALAMAN);
    }

    public function bersihkan(): void
    {
        $this->reset();
        $this->resetPage(self::HALAMAN);
    }

    public function render()
    {
        $f = $this->only('petugas', 'jenis', 'dari', 'sampai');
        foreach (['dari', 'sampai'] as $t) {
            $f[$t] = preg_match('/^\d{4}-\d{2}-\d{2}$/', $f[$t]) ? $f[$t] : '';
        }
        $f['jenis'] = isset(LogAktivitas::JENIS[$f['jenis']]) ? $f['jenis'] : '';

        return view('livewire.halaman-log', [
            'daftar' => LogAktivitas::gabungan($f)->paginate(30, pageName: self::HALAMAN),
            'akun' => User::where('menunggu', false)->orderBy('nama')->get(['id', 'nama']),
            'saringan' => array_filter($f),
        ]);
    }
}
