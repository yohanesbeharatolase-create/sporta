<div>
    <x-pil label="Bagian pengaturan" :pilihan="\App\Livewire\HalamanPengaturan::TAB" :aktif="$tab" model="tab" class="mb-5 [&_button]:px-2.5" />

    @if ($tab === 'saya')
        <div wire:key="saya"><x-akun-saya /></div>
    @elseif ($tab === 'terhapus')
        <livewire:surat-terhapus key="terhapus" />
    @elseif ($tab === 'log')
        <livewire:halaman-log key="log" />
    @elseif ($tab === 'kop')
        <form wire:submit="simpanKop" class="kartu muncul p-5 sm:p-7" x-data="{ buka: true }" novalidate wire:key="kop">
            <h2 class="text-base font-medium">Kop surat untuk semua cetakan</h2>
            <x-ket-wajib class="mt-1" />
            <div class="mt-4 grid grid-cols-1 sm:grid-cols-2 gap-x-5 gap-y-4">
                <x-isian nama="isi.kop_pemerintah" label="Nama pemerintah" wajib wire:model="isi.kop_pemerintah" />
                <x-isian nama="isi.kop_dinas" label="Nama dinas" wajib wire:model="isi.kop_dinas" />
                <x-isian nama="isi.kop_alamat" label="Alamat" class="sm:col-span-2" wire:model="isi.kop_alamat" placeholder="Belum diisi" />
                <x-isian nama="isi.kop_telepon" label="Telepon" wire:model="isi.kop_telepon" placeholder="Belum diisi" />
                <x-isian nama="isi.kop_email" label="Surel" type="email" wire:model="isi.kop_email" placeholder="Belum diisi" />
            </div>
            <h2 class="mt-8 text-base font-medium">Logo dan foto latar halaman masuk</h2>
            <div class="mt-4 grid grid-cols-1 gap-5 md:grid-cols-2 xl:grid-cols-3">
                <div>
                    <x-unggah nama="logo" label="Logo Pemko Medan" terima=".png,.jpg,.jpeg" bantuan="PNG atau JPG, digunakan di halaman masuk, menu samping, dan kop surat" :file="$logo" />
                    <div class="mt-3 flex items-center gap-4"><x-logo class="size-16 rounded-xl border border-garis bg-putih p-1" />@if (\App\Models\Pengaturan::ambil('logo'))<button type="button" wire:click="hapusAset('logo')" wire:confirm="Hapus logo unggahan?" class="tombol tombol-bahaya-garis tombol-kecil">Hapus Logo Unggahan</button>@else<span class="text-redup">{{ \App\Services\Aset::logo() ? 'Dari berkas logo-medan di folder SPORTA' : 'Ikon sementara' }}</span>@endif</div>
                </div>
                <div>
                    <x-unggah nama="logo_dispora" label="Logo Dispora" terima=".png,.jpg,.jpeg" bantuan="PNG atau JPG, digunakan di halaman masuk" :file="$logo_dispora" />
                    <div class="mt-3 flex items-center gap-4">@if ($url = \App\Services\Aset::url('logo-dispora'))<img src="{{ $url }}" alt="Logo Dispora saat ini" class="size-16 rounded-xl border border-garis bg-putih object-contain p-1">@endif @if (\App\Models\Pengaturan::ambil('logo_dispora'))<button type="button" wire:click="hapusAset('logo_dispora')" wire:confirm="Hapus logo unggahan?" class="tombol tombol-bahaya-garis tombol-kecil">Hapus Logo Unggahan</button>@else<span class="text-redup">{{ $url ? 'Dari berkas logo-dispora di folder SPORTA' : 'Belum ada logo. Tempatnya disembunyikan di halaman masuk.' }}</span>@endif</div>
                </div>
                <div x-data="{ fokus: $wire.entangle('isi.fokus_foto') }">
                    <x-unggah nama="foto" label="Foto gedung" terima=".png,.jpg,.jpeg" bantuan="JPG atau PNG, berkas aslinya tidak diubah" :file="$foto" />
                    @if ($url = \App\Services\Aset::url('foto'))
                        <img src="{{ $url }}" alt="Foto latar halaman masuk saat ini" class="mt-3 aspect-video w-full rounded-xl object-cover" :style="`object-position: ${fokus}% 50%`">
                        <label class="mt-3 block"><span class="label">Bagian foto yang diutamakan (kiri ke kanan)</span><input type="range" min="0" max="100" x-model="fokus" class="w-full accent-hijau-tombol"></label>
                        @if (\App\Models\Pengaturan::ambil('foto_login'))<button type="button" wire:click="hapusAset('foto_login')" wire:confirm="Hapus foto unggahan?" class="tombol tombol-bahaya-garis tombol-kecil mt-3">Hapus Foto Unggahan</button>@endif
                    @else<p class="mt-3 text-redup">Belum ada foto. Halaman masuk menggunakan gambar lapangan bawaan.</p>@endif
                </div>
            </div>
            <div class="mt-7 flex justify-end"><x-tombol-simpan sasaran="simpanKop">Simpan</x-tombol-simpan></div>
        </form>
    @elseif ($tab === 'pejabat')
        <form wire:submit="simpanPejabat" class="kartu muncul p-5 sm:p-7" novalidate wire:key="pejabat">
            <h2 class="text-base font-medium">Kepala Dinas</h2>
            <p class="text-redup">Diisi otomatis sebagai penandatangan saat surat keluar dicatat</p>
            <x-isian nama="isi.kepala_nama" label="Nama Kepala Dinas" class="mt-5" wire:model="isi.kepala_nama" />
            <div class="mt-7 flex justify-end"><x-tombol-simpan sasaran="simpanPejabat">Simpan</x-tombol-simpan></div>
        </form>
    @elseif ($tab === 'unit')
        <section class="kartu muncul overflow-hidden" wire:key="unit">
            <div class="flex flex-wrap items-center justify-between gap-3 px-6 py-5"><h2 class="text-base font-medium">Unit tujuan disposisi</h2><button type="button" class="tombol tombol-utama" wire:click="bukaForm('unit')"><x-lucide-plus /> Tambah Unit</button></div>
            <table aria-label="Unit" class="tabel tabel-kartu"><thead><tr><th scope="col">Nama Unit</th><th scope="col">Nama Singkat</th><th scope="col">Status</th><th scope="col">Aksi</th></tr></thead><tbody>
                @foreach ($units as $u)<tr wire:key="u{{ $u->id }}"><td class="k-judul font-medium">{{ $u->nama }}</td><td data-l="Nama singkat">{{ $u->singkat }}</td><td data-l="Keadaan"><span class="badge {{ $u->aktif ? 'bg-hijau-muda text-hijau-teks' : 'bg-abu-lembut text-abu-teks' }}">{{ $u->aktif ? 'Aktif' : 'Nonaktif' }}</span></td>
                    <td class="k-aksi lg:w-72"><div class="flex flex-wrap gap-2 lg:flex-nowrap"><button type="button" class="tombol tombol-batal tombol-kecil" wire:click="bukaForm('unit', {{ $u->id }})">Ubah<span class="sr-only"> {{ $u->nama }}</span></button><button type="button" class="tombol tombol-kecil {{ $u->aktif ? 'tombol-bahaya-garis' : 'tombol-kedua' }}" wire:click="ubahAktif('unit', {{ $u->id }})" @if ($u->aktif) wire:confirm="Nonaktifkan {{ $u->nama }}? Surat lama tidak berubah." @endif>{{ $u->aktif ? 'Nonaktifkan' : 'Aktifkan' }}<span class="sr-only"> {{ $u->nama }}</span></button></div></td></tr>@endforeach
            </tbody></table>
        </section>
    @elseif ($tab === 'akun')
        <section class="kartu muncul overflow-hidden" wire:key="akun">
            <div class="flex flex-wrap items-center justify-between gap-3 px-6 py-5"><h2 class="text-base font-medium">Akun petugas</h2><button type="button" class="tombol tombol-utama" wire:click="bukaForm('akun')"><x-lucide-user-plus /> Tambah Akun</button></div>
            <table aria-label="Akun petugas" class="tabel tabel-kartu"><thead><tr><th scope="col">Nama</th><th scope="col">Nama pengguna</th><th scope="col">Peran</th><th scope="col">Status</th><th scope="col">Aksi</th></tr></thead><tbody>
                @foreach ($akun as $u)<tr wire:key="a{{ $u->id }}"><td class="k-judul font-medium">{{ $u->nama }}</td><td data-l="Username">{{ $u->username }}</td><td data-l="Role">{{ $u->namaRole() }}</td><td data-l="Keadaan"><span class="badge {{ $u->aktif ? 'bg-hijau-muda text-hijau-teks' : ($u->menunggu ? 'bg-kuning-lembut text-kuning-teks' : 'bg-abu-lembut text-abu-teks') }}">{{ $u->aktif ? 'Aktif' : ($u->menunggu ? 'Menunggu' : 'Nonaktif') }}</span></td>
                    <td class="k-aksi lg:w-96"><div class="flex flex-wrap gap-2 lg:flex-nowrap"><button type="button" class="tombol tombol-batal tombol-kecil" wire:click="bukaForm('akun', {{ $u->id }})">Ubah<span class="sr-only"> {{ $u->nama }}</span></button>@if ($u->menunggu)<button type="button" class="tombol tombol-bahaya-garis tombol-kecil" wire:click="tolakAkun({{ $u->id }})" wire:confirm="Tolak pendaftaran {{ $u->nama }}? Akunnya dihapus.">Tolak<span class="sr-only"> {{ $u->nama }}</span></button>@else<button type="button" class="tombol tombol-batal tombol-kecil" wire:click="bukaForm('password', {{ $u->id }})">Atur Ulang Kata Sandi<span class="sr-only"> {{ $u->nama }}</span></button>@endif<button type="button" class="tombol tombol-kecil {{ $u->aktif ? 'tombol-bahaya-garis' : 'tombol-kedua' }}" wire:click="ubahAktif('akun', {{ $u->id }})" @if ($u->aktif) wire:confirm="Nonaktifkan akun {{ $u->nama }}?" @endif>{{ $u->aktif ? 'Nonaktifkan' : ($u->menunggu ? 'Setujui' : 'Aktifkan') }}<span class="sr-only"> {{ $u->nama }}</span></button></div></td></tr>@endforeach
            </tbody></table>
        </section>
    @elseif ($tab === 'nomor')
        <div class="grid grid-cols-1 sm:grid-cols-2 items-start gap-5" wire:key="nomor">
            <form wire:submit="simpanNomor" class="kartu muncul p-5 sm:p-7" novalidate>
                <h2 class="text-base font-medium">Nomor urut berikutnya {{ now()->year }}</h2>
                <p class="text-redup">Isi untuk melanjutkan nomor dari buku yang sedang digunakan. Tahun depan, nomor otomatis dimulai dari 1.</p>
                <x-ket-wajib class="mt-1" />
                <div class="mt-5 space-y-4"><x-isian nama="awal_masuk" label="Surat masuk" wajib type="number" min="1" wire:model="awal_masuk" /><x-isian nama="awal_keluar" label="Surat keluar" wajib type="number" min="1" wire:model="awal_keluar" /></div>
                <div class="mt-6 flex justify-end"><x-tombol-simpan sasaran="simpanNomor">Simpan Nomor</x-tombol-simpan></div>
            </form>
            <form wire:submit="simpanBatas" class="kartu muncul p-5 sm:p-7" style="--i: 1" novalidate>
                <h2 class="text-base font-medium">Batas "Perlu perhatian"</h2>
                <p class="text-redup">Surat ditandai jika tidak diproses melebihi jumlah hari kerja berikut (Senin sampai dengan Jumat, tidak termasuk hari libur)</p>
                <x-ket-wajib class="mt-1" />
                <div class="mt-5 space-y-4"><x-isian nama="isi.batas_kuning" label="Kuning, lebih dari (hari kerja)" wajib type="number" min="0" wire:model="isi.batas_kuning" /><x-isian nama="isi.batas_merah" label="Merah, lebih dari (hari kerja)" wajib type="number" min="1" wire:model="isi.batas_merah" /><x-isian nama="isi.batas_tenggat" label="Pengingat sebelum tenggat (hari)" wajib type="number" min="0" wire:model="isi.batas_tenggat" /></div>
                <div class="mt-6 flex justify-end"><x-tombol-simpan sasaran="simpanBatas">Simpan Batas</x-tombol-simpan></div>
            </form>
        </div>
    @elseif ($tab === 'libur')
        <section class="kartu muncul overflow-hidden" wire:key="libur">
            <div class="flex flex-wrap items-center justify-between gap-3 px-6 py-5">
                <div class="min-w-0"><h2 class="text-base font-medium">Hari libur dan cuti bersama</h2><p class="text-redup">Tidak dihitung sebagai hari kerja saat menandai surat yang tertahan. Sabtu dan Minggu tidak perlu dicatat.</p></div>
                <div class="flex items-center gap-3">
                    <select wire:model.live="tahunLibur" class="isian w-auto" aria-label="Tahun">@foreach ($daftarTahun as $t)<option value="{{ $t }}">{{ $t }}</option>@endforeach</select>
                    <button type="button" class="tombol tombol-utama" wire:click="bukaForm('libur')"><x-lucide-plus /> Tambah Hari Libur</button>
                </div>
            </div>
            @if ($libur->isEmpty())<x-kosong judul="Belum ada hari libur {{ $tahunLibur }}" ikon="calendar-days">Isi dari daftar libur nasional dan cuti bersama yang diumumkan pemerintah</x-kosong>@else
                <table aria-label="Hari libur" class="tabel tabel-kartu"><thead><tr><th scope="col">Tanggal</th><th scope="col">Hari</th><th scope="col">Nama</th><th scope="col">Aksi</th></tr></thead><tbody>
                    @foreach ($libur as $l)<tr wire:key="l{{ $l->id }}"><td class="k-judul font-medium">{{ tgl($l->tanggal) }}</td><td data-l="Hari">{{ ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'][$l->tanggal->dayOfWeek] }}</td><td data-l="Nama">{{ $l->nama }}</td>
                        <td class="k-aksi"><button type="button" class="tombol tombol-kecil tombol-bahaya-garis" wire:click="hapusLibur({{ $l->id }})" wire:confirm="Hapus hari libur {{ $l->nama }}, {{ tgl($l->tanggal) }}?">Hapus<span class="sr-only"> {{ $l->nama }}, {{ tgl($l->tanggal) }}</span></button></td></tr>@endforeach
                </tbody></table>
            @endif
        </section>
    @elseif ($tab === 'baca')
        <form wire:submit="simpanBaca" class="kartu muncul p-5 sm:p-7" wire:key="baca" novalidate>
            <h2 class="text-base font-medium">Pembacaan pindaian</h2>
            <p class="mt-1 text-redup">Teks di dalam pindaian dapat dicari melalui Surat Masuk dan Surat Keluar. Saat pindaian dipilih di formulir Catat Surat Baru, SPORTA membaca suratnya, lalu mengisi pengirim, nomor, tanggal, perihal, dan sifat. Petugas tetap perlu memeriksanya dan menekan Simpan.</p>
            <label class="mt-5 flex cursor-pointer items-center gap-3 rounded-xl border border-garis px-4 py-3 font-medium hover:border-redup"><input type="checkbox" class="centang" value="1" @checked($isi['baca_scan'] === '1') wire:change="$set('isi.baca_scan', $event.target.checked ? '1' : '0')"> Baca pindaian untuk pengisian otomatis dan pencarian</label>
            <p class="mt-4 flex gap-2"><x-lucide-scan-text class="size-5 shrink-0 text-hijau-logo" /> <span>Isi {{ number_format($indeks['terbaca'], 0, ',', '.') }} dari {{ number_format($indeks['semua'], 0, ',', '.') }} pindaian sudah dapat dicari.@if ($indeks['sisa']) {{ number_format($indeks['sisa'], 0, ',', '.') }} masih menunggu dibaca di latar belakang.@endif</span></p>
            @if (\App\Services\Baca\PembacaScan::siap())
                <p class="mt-4 flex gap-2 text-hijau-teks"><x-lucide-circle-check class="size-5 shrink-0" /> Pembaca gambar sudah terpasang dan siap digunakan.</p>
            @else
                <p class="mt-4 flex gap-2 rounded-xl bg-kuning-lembut px-4 py-3 text-kuning-teks"><x-lucide-triangle-alert class="size-5 shrink-0" /> <span>Pembaca gambar belum terpasang sehingga hanya PDF berteks yang dapat dibaca. Cara memasangnya dijelaskan di PANDUAN.md.</span></p>
            @endif
            <p class="mt-2 text-redup">Pembacaan berjalan di komputer ini tanpa internet. Hasil sementara untuk isian dihapus setelah surat disimpan, paling lama 24 jam. Teks untuk pencarian disimpan di basis data dan ikut dicadangkan.</p>
            <div class="mt-6 flex justify-end"><x-tombol-simpan sasaran="simpanBaca">Simpan Pengaturan</x-tombol-simpan></div>
        </form>
    @elseif ($tab === 'backup')
        @php($berjalan = $riwayatBackup->contains('status', 'berjalan'))
        <div class="space-y-5" wire:key="backup" @if ($berjalan) wire:poll.2s @endif>
            <section class="kartu muncul p-5 sm:p-7">
                <div class="flex flex-wrap items-start justify-between gap-5 lg:flex-nowrap"><div><h2 class="text-base font-medium">Pencadangan</h2><p class="max-w-2xl text-redup">Basis data dan semua pindaian disalin ke satu berkas ZIP secara otomatis sekali sehari saat SPORTA digunakan. 30 cadangan terakhir disimpan. Sebaiknya pilih hard disk eksternal karena isinya mencakup pindaian surat Rahasia.</p></div>
                    <button type="button" class="tombol tombol-utama" wire:click="backupSekarang" wire:loading.attr="disabled" @disabled($berjalan)>@if ($berjalan)<x-lucide-loader-circle class="putar" /> Sedang Mencadangkan...@else<x-lucide-database-backup /> Cadangkan Sekarang @endif</button></div>
                <form wire:submit="simpanFolder" class="mt-5 flex flex-wrap items-start gap-3" novalidate>
                    <x-isian nama="isi.folder_backup" label="Folder cadangan" class="w-full flex-1 max-md:basis-full" wire:model="isi.folder_backup" />
                    <button type="button" class="tombol tombol-kedua md:mt-7" wire:click="lihatFolder"><x-lucide-folder-search /> Pilih Folder</button>
                    <x-tombol-simpan sasaran="simpanFolder" class="md:mt-7">Simpan Folder</x-tombol-simpan>
                </form>
                @if ($jelajah)
                    <div class="mt-4 rounded-2xl border border-garis bg-latar p-4">
                        <div class="mb-3 flex flex-wrap items-center gap-3"><p class="nomor min-w-0 flex-1 basis-full truncate sm:basis-0 font-medium">{{ $lokasi ?: 'Pilih drive' }}</p>
                            @if ($lokasi)<button type="button" class="tombol tombol-batal tombol-kecil" wire:click="lihatFolder(@js(strlen($lokasi) > 3 ? dirname($lokasi) : ''))"><x-lucide-corner-left-up /> Folder Induk</button><button type="button" class="tombol tombol-utama tombol-kecil" wire:click="pakaiFolder">Gunakan Folder Ini</button>@endif</div>
                        <div class="grid max-h-60 grid-cols-1 sm:grid-cols-3 gap-2 overflow-y-auto">@forelse ($folder as $f)<button type="button" wire:key="f{{ md5($f) }}" wire:click="lihatFolder(@js($f))" class="flex items-center gap-2 truncate rounded-lg px-3 py-2 text-left hover:bg-hijau-muda"><x-lucide-folder class="size-4 shrink-0 text-hijau-logo" /><span class="truncate">{{ strlen($f) > 3 ? basename($f) : $f }}</span></button>@empty<p class="sm:col-span-3 py-3 text-redup">Tidak ada subfolder</p>@endforelse</div>
                    </div>
                @endif
            </section>
            <section class="kartu muncul overflow-hidden" style="--i: 1">
                <h2 class="px-6 py-5 text-base font-medium">Riwayat pencadangan</h2>
                @if ($riwayatBackup->isEmpty())<x-kosong judul="Belum pernah dicadangkan" ikon="database-backup">Tekan Cadangkan Sekarang untuk membuat cadangan pertama</x-kosong>@else
                    <table aria-label="Riwayat pencadangan" class="tabel tabel-kartu"><thead><tr><th scope="col">Waktu</th><th scope="col">Hasil</th><th scope="col">Ukuran</th><th scope="col">Berkas</th></tr></thead><tbody>@foreach ($riwayatBackup as $b)<tr wire:key="b{{ $b->id }}"><td class="k-nomor whitespace-nowrap">{{ tgl_jam($b->mulai) }}<span class="block text-redup">{{ $b->otomatis ? 'Otomatis' : 'Manual' }}</span></td><td class="k-status"><span class="badge {{ ['berhasil' => 'bg-hijau-muda text-hijau-teks', 'gagal' => 'bg-merah-lembut text-merah-teks', 'berjalan' => 'bg-biru-lembut text-biru-teks'][$b->status] }}">{{ ucfirst($b->status) }}</span></td><td data-l="Ukuran" class="whitespace-nowrap">{{ $b->ukuran ? ukuran_berkas($b->ukuran) : '-' }}</td><td data-l="File" class="nomor">{{ $b->berkas ?? $b->pesan }}</td></tr>@endforeach</tbody></table>
                @endif
            </section>
        </div>
    @endif

    <x-modal label="Pengaturan" :judul="['unit' => $id ? 'Ubah unit' : 'Tambah unit', 'akun' => $id ? 'Ubah akun' : 'Tambah akun', 'password' => 'Atur ulang kata sandi '.$nama, 'libur' => 'Tambah hari libur'][$jenis] ?? ''" simpan="simpanForm" lebar="max-w-xl">
        <div class="space-y-4" wire:key="modal-{{ $jenis }}-{{ $id }}">
            @if ($jenis === 'unit')
                <x-isian nama="nama" label="Nama unit" wajib wire:model="nama" autofocus /><x-isian nama="singkat" label="Nama singkat" wajib wire:model="singkat" bantuan="Digunakan di daftar dan Excel" />
            @elseif ($jenis === 'libur')
                <x-isian nama="nama" label="Nama hari libur" wajib wire:model="nama" maxlength="100" autocomplete="off" autofocus />
                <x-isian nama="tanggal" label="Tanggal" wajib><x-tanggal model="tanggal" /></x-isian>
                <x-isian nama="sampai" label="Sampai tanggal" bantuan="Kosongkan jika hanya satu hari"><x-tanggal model="sampai" /></x-isian>
            @elseif ($jenis === 'akun')
                <x-isian nama="nama" label="Nama lengkap" wajib wire:model="nama" autofocus /><x-isian nama="username" label="Nama pengguna" wajib wire:model="username" autocomplete="off" />
                <x-isian jenis="select" nama="role" label="Peran" wajib wire:model="role"><option value="umum">Umum: semua pekerjaan surat</option><option value="admin">Admin: semua fitur</option></x-isian>
            @endif
            @if ($jenis === 'password' || ($jenis === 'akun' && ! $id))
                <x-isian nama="password" label="Kata sandi baru" wajib type="password" wire:model="password" autocomplete="new-password" bantuan="Minimal 8 karakter" :autofocus="$jenis === 'password'" /><x-isian nama="password_confirmation" label="Ulangi kata sandi" wajib type="password" wire:model="password_confirmation" autocomplete="new-password" />
            @endif
        </div>
        <x-slot:aksi><x-tombol-simpan sasaran="simpanForm">Simpan</x-tombol-simpan></x-slot:aksi>
    </x-modal>
</div>
