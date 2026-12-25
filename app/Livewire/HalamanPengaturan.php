<?php

namespace App\Livewire;

use App\Models\CatatanBackup;
use App\Models\HariLibur;
use App\Models\LogAktivitas;
use App\Models\Pengaturan;
use App\Models\Unit;
use App\Models\User;
use App\Services\Aset;
use App\Services\Backup;
use App\Services\Berkas;
use App\Services\NomorUrut;
use App\Services\PengindeksScan;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.app', ['judul' => 'Pengaturan', 'keterangan' => 'Halaman ini hanya dapat dibuka oleh Admin'])]
class HalamanPengaturan extends Component
{
    use Bantuan, WithFileUploads;

    public const ATURAN_PASSWORD = 'required|string|min:8|max:72|confirmed';

    public const PESAN_USERNAME = 'Nama pengguna hanya boleh berisi huruf, angka, titik, garis bawah, dan tanda hubung.';

    public const TAB = ['saya' => 'Akun Saya', 'kop' => 'Kop & Tampilan', 'pejabat' => 'Pejabat', 'unit' => 'Unit Tujuan', 'akun' => 'Akun Petugas', 'nomor' => 'Nomor & Batas', 'libur' => 'Hari Libur', 'baca' => 'Pembacaan Pindaian', 'backup' => 'Pencadangan', 'terhapus' => 'Surat Terhapus', 'log' => 'Log Aktivitas'];

    #[Url]
    public string $tab = 'saya';

    /** @var array<string, string> */
    public array $isi = [];

    public $logo = null;

    public $logo_dispora = null;

    public $foto = null;

    public string $awal_masuk = '';

    public string $awal_keluar = '';

    public string $tahunLibur = '';

    // Modal unit / akun / password / libur
    public bool $buka = false;

    #[Locked]
    public string $jenis = '';

    #[Locked]
    public ?int $id = null;

    public string $nama = '';

    public string $singkat = '';

    public string $username = '';

    public string $role = 'umum';

    public string $password = '';

    public string $password_confirmation = '';

    public string $tanggal = '';

    public string $sampai = '';

    // Pemilih folder backup
    public bool $jelajah = false;

    public string $lokasi = '';

    public function boot(): void
    {
        // Diperiksa pada setiap permintaan, termasuk aksi Livewire.
        $this->authorize('admin');
    }

    public function mount(): void
    {
        $this->isi = collect(Pengaturan::semua())->only(self::kunci())->all();
        $this->isi['folder_backup'] = Backup::folder();
        $this->tahunLibur = (string) now()->year;
        $this->isiNomor();
    }

    public static function aturanAkun(?int $id = null): array
    {
        return [
            'nama' => ['required', 'string', 'max:100'],
            'username' => ['required', 'string', 'min:3', 'max:50', 'regex:/^[A-Za-z0-9._-]+$/', Rule::unique('users', 'username')->ignore($id)],
        ];
    }

    private static function kunci(): array
    {
        return array_values(array_diff(array_keys(Pengaturan::BAWAAN), ['logo', 'logo_dispora', 'foto_login', 'kode_keluar']));
    }

    public function simpanKop()
    {
        $this->validate([
            'isi.kop_pemerintah' => 'required|string|max:150', 'isi.kop_dinas' => 'required|string|max:150',
            'isi.kop_alamat' => 'nullable|string|max:250', 'isi.kop_telepon' => 'nullable|string|max:60', 'isi.kop_email' => 'nullable|email|max:120',
            'isi.fokus_foto' => 'required|integer|min:0|max:100',
        ], [], ['isi.kop_pemerintah' => 'nama pemerintah', 'isi.kop_dinas' => 'nama dinas', 'isi.kop_email' => 'email', 'isi.kop_alamat' => 'alamat', 'isi.kop_telepon' => 'telepon', 'isi.fokus_foto' => 'titik fokus foto']);
        foreach (['logo', 'logo_dispora', 'foto'] as $k) {
            Berkas::periksa($this->$k, $k);
        }
        if ($this->logo) {
            Aset::simpanLogo($this->logo->getRealPath());
        }
        if ($this->logo_dispora) {
            Aset::simpanLogo($this->logo_dispora->getRealPath(), 'logo_dispora');
        }
        if ($this->foto) {
            Aset::simpanFoto($this->foto->getRealPath());
        }
        $this->simpanIsi('kop_pemerintah', 'kop_dinas', 'kop_alamat', 'kop_telepon', 'kop_email', 'fokus_foto');

        return $this->muatUlang('Kop dan tampilan tersimpan.');
    }

    public function hapusAset(string $kunci)
    {
        abort_unless(in_array($kunci, ['logo', 'logo_dispora', 'foto_login'], true), 404);
        Aset::hapus($kunci);

        return $this->muatUlang($kunci === 'foto_login' ? 'Foto unggahan dihapus.' : 'Logo unggahan dihapus.');
    }

    public function simpanPejabat(): void
    {
        $this->validate(['isi.kepala_nama' => 'nullable|string|max:120']);
        $this->simpanIsi('kepala_nama');
        $this->notif('Data pejabat tersimpan.');
    }

    public function simpanNomor(): void
    {
        $this->validate(['awal_masuk' => 'required|integer|min:1|max:9999999', 'awal_keluar' => 'required|integer|min:1|max:9999999']);
        DB::transaction(function () {
            foreach (['masuk' => $this->awal_masuk, 'keluar' => $this->awal_keluar] as $jenis => $awal) {
                if ((int) $awal !== NomorUrut::berikutnya($jenis, now()->year)) {
                    NomorUrut::aturAwal($jenis, now()->year, (int) $awal);
                }
            }
        });
        $this->isiNomor();
        $this->notif('Nomor berikutnya tersimpan.');
    }

    public function simpanBatas(): void
    {
        $this->validate(['isi.batas_kuning' => 'required|integer|min:0|max:60', 'isi.batas_merah' => 'required|integer|max:90|gt:isi.batas_kuning', 'isi.batas_tenggat' => 'required|integer|min:0|max:60'],
            ['isi.batas_merah.gt' => 'Batas merah harus lebih besar dari batas kuning.'], ['isi.batas_kuning' => 'batas kuning', 'isi.batas_merah' => 'batas merah', 'isi.batas_tenggat' => 'pengingat tenggat']);
        $this->simpanIsi('batas_kuning', 'batas_merah', 'batas_tenggat');
        $this->notif('Batas hari kerja tersimpan.');
        $this->berubah();
    }

    public function simpanBaca(): void
    {
        $this->validate(['isi.baca_scan' => 'required|in:0,1']);
        $this->simpanIsi('baca_scan');
        $this->notif($this->isi['baca_scan'] === '1' ? 'Pembacaan pindaian diaktifkan.' : 'Pembacaan pindaian dinonaktifkan.');
        PengindeksScan::picu();
    }

    /* ---------- Unit dan akun ---------- */

    public function bukaForm(string $jenis, ?int $id = null): void
    {
        abort_unless(in_array($jenis, ['unit', 'akun', 'password', 'libur'], true), 404);
        $this->reset('nama', 'singkat', 'username', 'role', 'password', 'password_confirmation', 'tanggal', 'sampai');
        $this->resetValidation();
        [$this->jenis, $this->id] = [$jenis, $id];
        if ($id && $jenis === 'unit') {
            $this->fill(Unit::findOrFail($id)->only('nama', 'singkat'));
        } elseif ($id && $jenis !== 'libur') {
            $this->fill(User::findOrFail($id)->only('nama', 'username', 'role'));
        }
        $this->buka = true;
    }

    public function simpanForm(): void
    {
        foreach (['nama', 'singkat', 'username'] as $k) {
            $this->$k = trim($this->$k);
        }
        if ($this->jenis === 'libur') {
            $pesan = $this->simpanLibur();
        } elseif ($this->jenis === 'unit') {
            $data = $this->validate([
                'nama' => ['required', 'string', 'max:150', Rule::unique('units', 'nama')->ignore($this->id)],
                'singkat' => ['required', 'string', 'max:40', Rule::unique('units', 'singkat')->ignore($this->id), Rule::notIn(['Arsip Umum', 'Tidak Disetujui', 'Tidak ACC'])],
            ], ['singkat.not_in' => 'Nama singkat ini dipakai khusus oleh SPORTA.']);
            Unit::updateOrCreate(['id' => $this->id], $data + ($this->id ? [] : ['urutan' => Unit::max('urutan') + 1]));
            $pesan = "Unit {$this->singkat} tersimpan.";
        } elseif ($this->jenis === 'password') {
            $this->validate(['password' => self::ATURAN_PASSWORD]);
            $u = User::findOrFail($this->id);
            $u->update(['password' => $this->password]);
            if ($u->is($this->petugas())) {
                session()->put('password_hash_'.auth()->getDefaultDriver(), $u->getAuthPassword());
            }
            $pesan = "Kata sandi {$u->nama} diganti.";
        } else {
            $aturan = self::aturanAkun($this->id) + ['role' => 'required|in:admin,umum'] + ($this->id ? [] : ['password' => self::ATURAN_PASSWORD]);
            $data = $this->validate($aturan, ['username.regex' => self::PESAN_USERNAME]);
            DB::transaction(function () use ($data) {
                if ($this->id && $data['role'] !== 'admin') {
                    $this->pastikanBukanAdminTerakhir($this->id, 'role');
                }
                User::updateOrCreate(['id' => $this->id], $data);
            });
            $pesan = "Akun {$this->nama} tersimpan.";
        }
        $this->buka = false;
        $this->notif($pesan);
    }

    private function simpanLibur(): string
    {
        $this->validate([
            'nama' => 'required|string|max:100',
            'tanggal' => 'required|date_format:Y-m-d|after_or_equal:1990-01-01',
            'sampai' => 'nullable|date_format:Y-m-d|after_or_equal:tanggal',
        ], ['sampai.after_or_equal' => 'Tanggal akhir tidak boleh sebelum tanggal mulai.'], ['nama' => 'nama hari libur']);
        $dari = Carbon::parse($this->tanggal);
        $sampai = Carbon::parse($this->sampai ?: $this->tanggal);
        if ($dari->diffInDays($sampai) > 31) {
            throw ValidationException::withMessages(['sampai' => 'Paling lama 31 hari untuk sekali simpan. Periksa kembali tanggalnya.']);
        }
        $n = HariLibur::tambah($dari, $sampai, $this->nama);
        if (! $n) {
            throw ValidationException::withMessages(['tanggal' => 'Tanggal ini sudah tercatat, atau jatuh pada Sabtu atau Minggu.']);
        }
        $this->tahunLibur = (string) $dari->year;
        $this->berubah();

        return "$n hari libur tersimpan.";
    }

    public function hapusLibur(int $id): void
    {
        $l = HariLibur::findOrFail($id);
        $l->hapus();
        $this->notif("Hari libur {$l->nama} (".tgl($l->tanggal).') dihapus.');
        $this->berubah();
    }

    public function ubahAktif(string $jenis, int $id): void
    {
        try {
            DB::transaction(function () use ($jenis, $id) {
                $m = $jenis === 'unit' ? Unit::findOrFail($id) : User::findOrFail($id);
                if ($jenis !== 'unit' && $m->aktif) {
                    $this->pastikanBukanAdminTerakhir($id, 'status');
                }
                $baru = $jenis !== 'unit' && $m->menunggu;
                $m->update(['aktif' => ! $m->aktif] + ($baru ? ['menunggu' => false] : []));
                $this->notif("{$m->nama} ".($baru ? 'disetujui' : ($m->aktif ? 'diaktifkan' : 'dinonaktifkan')).'.');
                $baru && $this->berubah();
            });
        } catch (ValidationException $e) {
            $this->notif($e->validator->errors()->first(), 'bahaya');
        }
    }

    /** Hanya untuk yang belum pernah disetujui, jadi belum punya catatan apa pun. Akun lain cukup dinonaktifkan. */
    public function tolakAkun(int $id): void
    {
        DB::transaction(function () use ($id) {
            $u = User::where('menunggu', true)->lockForUpdate()->findOrFail($id);
            LogAktivitas::catat('akun', 'tolak_daftar', "Akun {$u->nama} ({$u->username})");
            $u->delete();
            $this->notif("Pendaftaran {$u->nama} ditolak.");
        });
        $this->berubah();
    }

    private function pastikanBukanAdminTerakhir(int $id, string $isian): void
    {
        $admin = User::where('role', 'admin')->where('aktif', true)->lockForUpdate()->pluck('id');
        if ($admin->count() === 1 && $admin->first() === $id) {
            throw ValidationException::withMessages([$isian => 'Ini satu-satunya Admin yang masih aktif. Tambahkan Admin lain terlebih dahulu.']);
        }
    }

    /* ---------- Backup ---------- */

    public function simpanFolder(): void
    {
        $this->validate(['isi.folder_backup' => ['required', 'string', 'max:300', 'regex:/^[A-Za-z]:[\\\\\/]/']],
            ['isi.folder_backup.regex' => 'Tulis alamat lengkap, contohnya E:\Cadangan SPORTA'], ['isi.folder_backup' => 'folder cadangan']);
        try {
            Backup::pastikanDapatDitulis($this->isi['folder_backup']);
        } catch (\RuntimeException $e) {
            throw ValidationException::withMessages(['isi.folder_backup' => $e->getMessage()]);
        }
        $this->simpanIsi('folder_backup');
        $this->jelajah = false;
        $this->notif('Folder cadangan tersimpan.');
    }

    public function backupSekarang(): void
    {
        Backup::mulaiDiLatar();
    }

    public function lihatFolder(string $ke = ''): void
    {
        $this->jelajah = true;
        $this->lokasi = $ke === '' || ! is_dir($ke) ? '' : rtrim(str_replace('/', '\\', realpath($ke)), '\\').'\\';
    }

    public function pakaiFolder(): void
    {
        $this->isi['folder_backup'] = strlen($this->lokasi) <= 3 ? $this->lokasi.'Cadangan SPORTA' : rtrim($this->lokasi, '\\');
        $this->jelajah = false;
        $this->simpanFolder();
    }

    private function isiFolder(): array
    {
        if (! $this->jelajah) {
            return [];
        }
        if ($this->lokasi === '') {
            return array_values(array_filter(array_map(fn ($h) => "$h:\\", range('C', 'Z')), fn ($d) => @is_dir($d)));
        }

        return collect(@scandir($this->lokasi) ?: [])->reject(fn ($n) => in_array($n[0], ['.', '$'], true))
            ->map(fn ($n) => $this->lokasi.$n)->filter(fn ($p) => @is_dir($p) && @is_readable($p))->take(300)->values()->all();
    }

    /* ---------- */

    private function simpanIsi(string ...$kunci): void
    {
        Pengaturan::simpan(collect($this->isi)->only($kunci)->map(fn ($v) => trim((string) $v))->all());
    }

    private function isiNomor(): void
    {
        $this->awal_masuk = (string) NomorUrut::berikutnya('masuk', now()->year);
        $this->awal_keluar = (string) NomorUrut::berikutnya('keluar', now()->year);
    }

    /** Muat ulang penuh supaya logo di sidebar ikut berganti. */
    private function muatUlang(string $pesan)
    {
        session()->flash('notif', ['pesan' => $pesan]);

        return $this->redirectRoute('pengaturan', ['tab' => $this->tab]);
    }

    public function render()
    {
        return view('livewire.halaman-pengaturan', [
            'units' => $this->tab === 'unit' ? Unit::urut()->get() : [],
            'akun' => $this->tab === 'akun' ? User::orderByDesc('menunggu')->orderBy('nama')->get() : [],
            'riwayatBackup' => $this->tab === 'backup' ? CatatanBackup::latest('id')->limit(10)->get() : collect(),
            'libur' => $this->tab === 'libur' ? HariLibur::whereYear('tanggal', (int) $this->tahunLibur)->orderBy('tanggal')->get() : collect(),
            'daftarTahun' => $this->tab === 'libur' ? HariLibur::toBase()->selectRaw('distinct year(tanggal) t')->pluck('t')->merge([now()->year, now()->year + 1])->unique()->sort()->values() : [],
            'folder' => $this->isiFolder(),
            'indeks' => $this->tab === 'baca' ? ['terbaca' => PengindeksScan::jumlahTerbaca(), 'semua' => PengindeksScan::jumlahScan(), 'sisa' => PengindeksScan::sisa()] : [],
        ]);
    }
}
