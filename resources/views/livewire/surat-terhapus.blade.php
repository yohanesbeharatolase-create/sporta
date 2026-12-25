<div>
    <h2 class="sr-only">Surat terhapus</h2>
    <x-jumlah :data="$daftar" />
    <div class="mb-5 flex flex-wrap items-center gap-3">
        <x-pil label="Jenis surat" :pilihan="\App\Livewire\SuratTerhapus::TAB" :aktif="$tab" model="tab" />
        <div class="relative min-w-64 flex-1 max-sm:basis-full">
            <x-lucide-search class="pointer-events-none absolute left-4 top-1/2 size-4 -translate-y-1/2 text-redup" />
            <input type="search" wire:model.live.debounce.350ms="cari" class="isian pl-11" placeholder="Nomor, {{ $keluar ? 'tujuan' : 'pengirim' }}, perihal" aria-label="Cari surat terhapus">
        </div>
    </div>
    <div class="kartu muncul overflow-hidden">
        @if ($daftar->isEmpty())
            @if (trim($cari) !== '')
                <x-kosong judul="Tidak ada surat yang cocok" ikon="search-x">Coba kata lain</x-kosong>
            @else
                <x-kosong judul="Tidak ada surat {{ $keluar ? 'keluar' : 'masuk' }} yang terhapus" ikon="trash-2">Surat yang dihapus oleh Admin tampil di sini dan dapat dipulihkan</x-kosong>
            @endif
        @else
            <div class="bungkus-tabel">
                <table aria-label="Surat terhapus" class="tabel tabel-kartu lg:min-w-[860px]">
                    <thead><tr><th scope="col">No. Urut</th><th scope="col" class="w-[18%]">{{ $keluar ? 'Tujuan' : 'Pengirim' }}</th><th scope="col" class="w-[26%]">Perihal</th><th scope="col">{{ $keluar ? 'Pengiriman' : 'Status' }}</th><th scope="col">Dihapus</th><th scope="col" class="w-[20%]">Alasan</th><th scope="col" class="lengket">Aksi</th></tr></thead>
                    <tbody>
                        @foreach ($daftar as $s)
                            <tr wire:key="{{ $tab }}{{ $s->id }}">
                                <td class="k-nomor whitespace-nowrap text-base font-medium">{{ $s->nomor_urut }}/{{ $s->tahun }}</td>
                                <td data-l="{{ $keluar ? 'Tujuan' : 'Pengirim' }}" class="font-medium">{{ $keluar ? $s->tujuan : $s->pengirim }}</td>
                                <td class="k-judul"><span class="line-clamp-3 font-medium">{{ $s->perihal }}</span><span class="nomor mt-1 block text-sm text-redup">{{ $s->nomor_surat ?: 'Tanpa nomor surat' }}</span>@if ($s->sifat->value !== 'biasa')<span class="mt-2 block"><x-badge-sifat :sifat="$s->sifat" /></span>@endif</td>
                                <td class="k-status">@if ($keluar)<x-badge-kirim :surat="$s" />@else<x-badge-status :surat="$s" />@endif</td>
                                <td data-l="Dihapus" class="whitespace-nowrap"><span>{{ $s->penghapusan?->petugas->nama ?? '-' }}<span class="block text-redup">{{ tgl_jam($s->deleted_at) }}</span></span></td>
                                <td data-l="Alasan">{{ $s->penghapusan?->alasan ?? $s->alasan_hapus ?? '-' }}</td>
                                <td class="lengket k-aksi"><div class="deret-aksi"><button type="button" class="tombol tombol-kedua tombol-kecil" @click="$dispatch('buka-konfirmasi', { aksi: '{{ $keluar ? 'pulih_keluar' : 'pulih' }}', id: [{{ $s->id }}] })"><x-lucide-archive-restore /> Pulihkan<span class="sr-only"> surat nomor urut {{ $s->nomor_urut }}</span></button></div></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <x-halaman :data="$daftar" />
        @endif
    </div>
    <livewire:dialog-konfirmasi />
</div>
