<div>
    <x-jumlah :data="$daftar" />
    <div class="kartu muncul mb-5 p-5">
        <div class="flex flex-wrap gap-3">
        <div class="relative min-w-64 flex-1 max-sm:basis-full">
            <x-lucide-search class="pointer-events-none absolute left-4 top-1/2 size-4 -translate-y-1/2 text-redup" />
            <input type="search" wire:model.live.debounce.350ms="cari" class="isian pl-11" placeholder="Nomor surat, tujuan, perihal, penandatangan, isi pindaian" aria-label="Cari surat keluar">
        </div>
        @if ($saringan)<button type="button" wire:click="bersihkan" class="tombol tombol-batal"><x-lucide-rotate-ccw /> Hapus Filter</button>@endif
        <button type="button" class="tombol tombol-kedua max-sm:flex-1" @click="$dispatch('buka-form-pesan')"><x-lucide-bookmark /> Pesan Nomor</button>
        <button type="button" class="tombol tombol-utama max-sm:flex-1" @click="$dispatch('buka-form-keluar')"><x-lucide-plus /> Surat Keluar</button>
        </div>
        <div class="mt-3 saringan sm:grid-cols-2 lg:grid-cols-[1fr_1fr_auto_auto]">
        <select wire:model.live="keadaan" class="isian" aria-label="Pengiriman"><option value="">Semua pengiriman</option>@foreach (\App\Models\SuratKeluar::KEADAAN + ['simpan_habis' => 'Masa simpan habis'] as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select>
        <select wire:model.live="unit" class="isian" aria-label="Unit pembuat"><option value="">Semua unit pembuat</option>@foreach ($units as $u)<option value="{{ $u->id }}">{{ $u->nama }}</option>@endforeach</select>
        <x-saring-tanggal />
        </div>
    </div>
    @if ($pesanan->isNotEmpty())
        <section class="kartu muncul mb-5 p-5">
            <h2 class="text-base font-medium">Nomor dipesan, belum ada suratnya</h2>
            <ul class="mt-2 max-h-72 divide-y divide-garis/70 overflow-y-auto">
                @foreach ($pesanan as $p)
                    <li wire:key="p{{ $p->id }}" class="flex flex-wrap items-center gap-x-5 gap-y-2 py-3">
                        <div class="min-w-0 flex-1 basis-64" style="overflow-wrap: anywhere">
                            <p><b class="nomor">{{ $p->nomor_surat }}</b><span class="text-redup">, nomor urut {{ $p->nomor_urut }}/{{ $p->tahun }}</span></p>
                            <p>{{ $p->keperluan }}</p>
                            <p class="text-sm text-redup">Dipesan {{ $p->petugas->nama }}, {{ tgl($p->created_at) }}</p>
                        </div>
                        <button type="button" class="tombol tombol-kedua tombol-kecil" @click="$dispatch('buka-form-keluar', { pesanan: {{ $p->id }} })"><x-lucide-pencil /> Lengkapi<span class="sr-only"> nomor {{ $p->nomor_surat }}</span></button>
                        @can('admin')<button type="button" class="tombol tombol-teks tombol-kecil" @click="$dispatch('buka-konfirmasi', { aksi: 'batal_pesan', id: [{{ $p->id }}] })">Batalkan<span class="sr-only"> nomor {{ $p->nomor_surat }}</span></button>@endcan
                    </li>
                @endforeach
            </ul>
        </section>
    @endif
    <div class="kartu muncul overflow-hidden" style="--i: 1">
        <x-kerangka-tabel wire:loading.delay wire:target="cari,keadaan,unit,dari,sampai,bersihkan,nextPage,previousPage" />
        <div wire:loading.delay.remove wire:target="cari,keadaan,unit,dari,sampai,bersihkan,nextPage,previousPage">
            @if ($daftar->isEmpty())
                @if ($saringan)
                    <x-kosong judul="Tidak ada surat yang cocok" ikon="search-x">Coba kata lain atau hapus filter</x-kosong>
                @else
                    <x-kosong judul="Belum ada surat keluar" ikon="send">Nomor suratnya disarankan otomatis saat dicatat<x-slot:aksi><button type="button" class="tombol tombol-utama" @click="$dispatch('buka-form-keluar')"><x-lucide-plus /> Catat Surat Keluar</button></x-slot:aksi></x-kosong>
                @endif
            @else
                <div class="bungkus-tabel">
                    <table aria-label="Daftar surat keluar" class="tabel tabel-kartu lg:min-w-[860px]">
                        <thead><tr><th scope="col">No. Urut</th><th scope="col" class="w-[15%]">Nomor Surat</th><th scope="col">Tgl. Surat</th><th scope="col">Tujuan</th><th scope="col" class="w-[28%]">Perihal</th><th scope="col">Pengiriman</th><th scope="col" class="lengket">Aksi</th></tr></thead>
                        <tbody>
                            @foreach ($daftar as $s)
                                <tr wire:key="k{{ $s->id }}" @class(['nyala' => in_array($s->id, $sorot)])>
                                    <td class="k-nomor"><x-nomor-urut :surat="$s" rute="scan.keluar" :param="$s->id" /></td>
                                    <td data-l="Nomor surat" class="nomor">{{ $s->nomor_surat }}</td>
                                    <td data-l="Tgl. surat" class="whitespace-nowrap">{{ tgl($s->tanggal_surat) }}</td>
                                    <td data-l="Tujuan" class="font-medium">{{ $s->tampil('tujuan') }}@if ($s->unit)<span class="mt-1 block font-normal text-redup">Dari {{ $s->unit->singkat }}</span>@endif</td>
                                    <td class="k-judul"><a href="{{ route('surat-keluar.detail', $s) }}" wire:navigate class="line-clamp-3 font-medium hover:text-hijau-tombol" title="Buka detail">{{ $s->tampil('perihal') }}</a>@if ($s->sifat->value !== 'biasa')<span class="mt-2 block"><x-badge-sifat :sifat="$s->sifat" /></span>@endif <x-cuplikan :teks="$cuplikan[$s->id] ?? null" /></td>
                                    <td class="k-status"><x-badge-kirim :surat="$s" />@if ($s->tanggal_diterima)<span class="mt-1 block text-redup">{{ $s->tampil('penerima') }}, {{ tgl($s->tanggal_diterima) }}</span>@endif</td>
                                    <td class="lengket k-aksi"><div class="deret-aksi lg:w-max lg:min-w-40">
                                        @if (! $s->tanggal_diterima)<button type="button" class="tombol tombol-kedua tombol-kecil" @click="$dispatch('buka-form-kirim', { id: {{ $s->id }} })">@if ($s->dikirim_pada)<x-lucide-signature /> Catat Penerima @else<x-lucide-truck /> Tandai Dikirim @endif<span class="sr-only"> surat nomor urut {{ $s->nomor_urut }}</span></button>@endif
                                        @if (! $s->tanggal_diterima && $s->terlihat())<a href="{{ route('cetak.tanda-terima-keluar', $s) }}" target="_blank" class="tombol tombol-teks tombol-kecil"><x-lucide-printer /> Cetak Tanda Terima<span class="sr-only"> surat nomor urut {{ $s->nomor_urut }}</span></a>@endif
                                        @if (! $s->scan_surat)<button type="button" class="tombol tombol-teks tombol-kecil" @click="$dispatch('buka-form-scan', { id: {{ $s->id }}, keluar: true })"><x-lucide-cloud-upload /> Unggah Pindaian<span class="sr-only"> surat nomor urut {{ $s->nomor_urut }}</span></button>@endif
                                        @if ($s->tanggal_diterima)<a href="{{ route('surat-keluar.detail', $s) }}" wire:navigate class="tombol tombol-batal tombol-kecil"><x-lucide-eye /> Lihat Detail<span class="sr-only"> surat nomor urut {{ $s->nomor_urut }}</span></a>@endif
                                    </div></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <x-halaman :data="$daftar" />
            @endif
        </div>
    </div>
    <x-form-surat-keluar />
</div>
