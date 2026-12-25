<div>
    <x-jumlah :data="$daftar">@if ($pilih){{ count($pilih) }} surat dipilih @endif</x-jumlah>
    <div class="kartu muncul mb-5 p-5">
        <div class="flex flex-wrap gap-3">
            <div class="relative flex-1 max-sm:basis-full">
                <x-lucide-search class="pointer-events-none absolute left-4 top-1/2 size-4 -translate-y-1/2 text-redup" />
                <input type="search" wire:model.live.debounce.350ms="cari" class="isian pl-11" placeholder="Pengirim, nomor surat, perihal, penerima, isi pindaian" aria-label="Cari di daftar">
            </div>
            @if ($adaSaringan)<button type="button" wire:click="bersihkan" class="tombol tombol-batal"><x-lucide-rotate-ccw /> Hapus Filter</button>@endif
            <a href="{{ route('surat-masuk.unggah') }}" wire:navigate class="tombol tombol-kedua max-sm:flex-1"><x-lucide-folder-up /> Unggah Folder</a>
            <button type="button" class="tombol tombol-utama max-sm:flex-1" @click="$dispatch('buka-form-surat')"><x-lucide-plus /> Surat Masuk</button>
        </div>
        <div class="mt-3 saringan sm:grid-cols-3 xl:grid-cols-[1fr_1fr_1fr_auto_auto]">
            <select wire:model.live="status" class="isian max-sm:col-span-2" aria-label="Status">
                <option value="">Semua status</option>
                @foreach (['dicatat' => 'Dicatat', 'naik' => 'Diajukan', 'turun' => 'Didisposisikan', 'belum_diantar' => 'Belum diantar', 'menunggu' => 'Menunggu tanda terima', 'diterima' => 'Diterima Bidang', 'arsip' => 'Diarsipkan', 'selesai' => 'Selesai (semua)', 'selesai_bulan_ini' => 'Selesai bulan ini', 'tindak' => 'Menunggu tindak lanjut', 'tenggat_lewat' => 'Melewati tenggat', 'simpan_habis' => 'Masa simpan habis'] as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach
            </select>
            <x-pilih-unit wire:model.live="unit" :units="$units" />
            <select wire:model.live="sifat" class="isian" aria-label="Sifat">
                <option value="">Semua sifat</option>
                @foreach (\App\Enums\Sifat::cases() as $x)<option value="{{ $x->value }}">{{ $x->label() }}</option>@endforeach
            </select>
            <x-saring-tanggal />
        </div>
    </div>

    @if ($pilih)
        <div class="atas-gelap muncul mb-4 flex flex-wrap items-center gap-3 rounded-2xl bg-hijau-tua/90 px-5 py-3 text-putih">
            <p class="flex-1 font-medium">{{ count($pilih) }} surat dipilih</p>
            @if ($bisaNaik)<button type="button" class="tombol tombol-kecil bg-emas text-tinta" @click="$dispatch('buka-konfirmasi', { aksi: 'naikkan', id: $wire.pilih.map(Number) })"><x-lucide-arrow-up-to-line /> Ajukan</button>
            @elseif ($bisaCetak)<button type="button" class="tombol tombol-kecil bg-emas text-tinta" wire:click="cetakTandaTerima($wire.pilih)"><x-lucide-printer /> Cetak Tanda Terima</button>
            @else<p class="text-putih/85">Pilih surat dengan status yang sama: Dicatat untuk diajukan, atau Didisposisikan untuk dicetak tanda terimanya</p>@endif
            <button type="button" class="tombol tombol-kecil border-putih/40 text-putih hover:bg-putih/10" wire:click="$set('pilih', [])">Batalkan Pilihan</button>
        </div>
    @endif

    <div class="kartu muncul overflow-hidden" style="--i: 1">
        <x-kerangka-tabel wire:loading.delay wire:target="cari,status,unit,sifat,dari,sampai,bersihkan,nextPage,previousPage" />
        <div wire:loading.delay.remove wire:target="cari,status,unit,sifat,dari,sampai,bersihkan,nextPage,previousPage">
            @if ($daftar->isEmpty())
                @if ($adaSaringan)
                    <x-kosong judul="Tidak ada surat yang cocok" ikon="search-x">Coba kata lain atau hapus filter</x-kosong>
                @else
                    <x-kosong judul="Belum ada surat masuk">Mulai dengan mencatat surat yang baru diterima<x-slot:aksi><button type="button" class="tombol tombol-utama" @click="$dispatch('buka-form-surat')"><x-lucide-plus /> Catat Surat Pertama</button></x-slot:aksi></x-kosong>
                @endif
            @else
                <div class="bungkus-tabel">
                    <table aria-label="Daftar surat masuk" class="tabel tabel-padat tabel-kartu lg:min-w-[1080px]">
                        <colgroup><col style="width:92px"><col style="width:12%"><col style="width:92px"><col style="width:11%"><col><col style="width:92px"><col style="width:92px"><col style="width:94px"><col style="width:122px"><col style="width:172px"></colgroup>
                        <thead><tr>
                            <th scope="col">No. Urut</th><th scope="col">Pengirim</th><th scope="col">Tgl. Surat</th><th scope="col">Nomor Surat</th><th scope="col">Perihal</th><th scope="col">Tgl. Masuk</th><th scope="col">Disposisi</th><th scope="col">Penerima</th><th scope="col">Status</th><th scope="col" class="lengket">Aksi</th>
                        </tr></thead>
                        <tbody>
                            @foreach ($daftar as $s)
                                <tr wire:key="s{{ $s->id }}" @class(['nyala' => in_array($s->id, $sorot)])>
                                    <td class="k-nomor"><div class="flex gap-2"><span class="w-4.5 shrink-0 pt-0.5">@if (in_array($s->status->value, ['dicatat', 'turun']))<input type="checkbox" class="centang" wire:model.live="pilih" value="{{ $s->id }}" aria-label="Pilih surat {{ $s->nomor_urut }}">@endif</span><span><x-nomor-urut :surat="$s" rute="scan.masuk" :param="[$s->id, 'surat']" /></span></div></td>
                                    <td data-l="Pengirim">{{ $s->tampil('pengirim') }}</td>
                                    <td data-l="Tgl. surat" class="whitespace-nowrap">{{ tgl($s->tanggal_surat) }}</td>
                                    <td data-l="Nomor surat" class="nomor">{{ $s->tampil('nomor_surat') ?: '-' }}</td>
                                    <td class="k-judul"><a href="{{ route('surat-masuk.detail', $s) }}" wire:navigate class="line-clamp-3 font-medium hover:text-hijau-tombol" title="Buka detail">{{ $s->tampil('perihal') }}</a>@if ($s->sifat->value !== 'biasa')<span class="mt-2 block"><x-badge-sifat :sifat="$s->sifat" /></span>@endif @if ($s->tenggat && $s->tindakTerbuka())<span class="mt-2 flex flex-wrap items-center gap-2 text-redup">Tenggat {{ tgl($s->tenggat) }} <x-badge-tenggat :tanggal="$s->tenggat" /></span>@endif <x-cuplikan :teks="$cuplikan[$s->id] ?? null" /></td>
                                    <td data-l="Tgl. masuk" class="whitespace-nowrap">{{ tgl($s->tanggal_masuk) }}</td>
                                    <td data-l="Disposisi" @class(['k-kosong' => ! $s->disposisi()])>{{ $s->disposisi() ?: '-' }}</td>
                                    <td data-l="Penerima" @class(['k-kosong' => ! $s->penerima && ! $s->menungguTandaTerima()])>@if ($s->penerima){{ $s->penerima }}@elseif ($s->menungguTandaTerima())<span class="text-kuning-teks">Menunggu tanda terima</span>@else - @endif</td>
                                    <td class="k-status"><x-badge-status :surat="$s" /><span class="mt-2 block"><x-jejak :status="$s->status" /></span></td>
                                    <td class="lengket k-aksi"><div class="deret-aksi"><x-aksi-surat :s="$s" /></div></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <x-halaman :data="$daftar" />
            @endif
        </div>
    </div>

    <livewire:form-surat-masuk />
    <x-form-surat />
</div>
