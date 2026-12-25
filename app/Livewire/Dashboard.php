<?php

namespace App\Livewire;

use App\Enums\Sifat;
use App\Models\SuratKeluar;
use App\Models\SuratMasuk;
use App\Models\Unit;
use App\Services\Backup;
use App\Services\HariKerja;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Component;

#[Layout('layouts.app', ['judul' => 'Dasbor', 'keterangan' => 'Ringkasan surat hari ini'])]
#[On('surat-berubah')]
class Dashboard extends Component
{
    public string $tab = '';

    public function render()
    {
        $tahun = now()->year;
        $hitung = fn (string $status) => SuratMasuk::saring(['status' => $status])->count();
        $sifat = SuratMasuk::where('tahun', $tahun)->toBase()->selectRaw('sifat, count(*) n')->groupBy('sifat')->pluck('n', 'sifat');
        $perBulan = function ($q, string $kolom) use ($tahun) {
            $n = $q->whereYear($kolom, $tahun)->toBase()->selectRaw("month($kolom) b, count(*) n")->groupBy('b')->pluck('n', 'b');

            return array_map(fn ($b) => (int) ($n[$b] ?? 0), range(1, 12));
        };
        $perUnit = SuratMasuk::where('tahun', $tahun)->whereNotNull('unit_id')->toBase()->selectRaw('unit_id, count(*) n')->groupBy('unit_id')->pluck('n', 'unit_id');

        $tenggat = HariKerja::tenggatDekat()->limit(5)->get();
        // Yang sudah tampil di Tenggat tidak diulang di Perlu perhatian.
        $perhatian = fn () => HariKerja::perluPerhatian()->whereNotIn('id', $tenggat->modelKeys());

        return view('livewire.dashboard', [
            'tahun' => $tahun,
            'kartu' => [
                ['Belum diajukan', $hitung('dicatat'), 'file-clock', route('surat-masuk', ['status' => 'dicatat'])],
                ['Menunggu disposisi', $hitung('naik'), 'arrow-up-to-line', route('surat-masuk', ['status' => 'naik'])],
                ['Belum diantar', $hitung('belum_diantar'), 'arrow-down-to-line', route('surat-masuk', ['status' => 'belum_diantar'])],
                ['Menunggu tanda terima', $hitung('menunggu'), 'signature', route('surat-masuk', ['status' => 'menunggu'])],
                ['Selesai bulan ini', $hitung('selesai_bulan_ini'), 'circle-check', route('surat-masuk', ['status' => 'selesai_bulan_ini'])],
            ],
            'terbaru' => SuratMasuk::with('unit')->saring(['status' => $this->tab])->orderByDesc('tahun')->orderByDesc('nomor_urut')->limit(6)->get(),
            'sifat' => array_map(fn (Sifat $s) => ['kunci' => $s->value, 'label' => $s->label(), 'jumlah' => (int) ($sifat[$s->value] ?? 0)], Sifat::cases()),
            'masuk' => $perBulan(SuratMasuk::query(), 'tanggal_masuk'),
            'keluar' => $perBulan(SuratKeluar::query(), 'tanggal_surat'),
            'perhatian' => $perhatian()->limit(6)->get(),
            'jumlahPerhatian' => $perhatian()->count(),
            'tenggat' => $tenggat,
            'jumlahTenggat' => HariKerja::tenggatDekat()->count(),
            'jumlahTindak' => SuratMasuk::query()->tindakTerbuka()->count(),
            'acara' => SuratMasuk::whereDate('acara_tanggal', '>=', today())->orderBy('acara_tanggal')->orderBy('acara_jam')->limit(5)->get(),
            'unit' => Unit::urut()->get()->filter(fn ($u) => $u->aktif || isset($perUnit[$u->id]))->map(fn ($u) => ['id' => $u->id, 'nama' => $u->nama, 'jumlah' => (int) ($perUnit[$u->id] ?? 0)])->values(),
            'peringatanBackup' => Backup::peringatan(),
        ]);
    }
}
