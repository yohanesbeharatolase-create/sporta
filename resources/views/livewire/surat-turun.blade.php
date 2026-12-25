<div>
    @if ($kelompok->isEmpty())
        <div class="kartu muncul"><x-kosong judul="Tidak ada surat yang harus diantar" ikon="circle-check">Surat tampil di sini setelah disposisinya untuk satu unit dicatat<x-slot:aksi><a href="{{ route('surat-masuk', ['status' => 'naik']) }}" wire:navigate class="tombol tombol-kedua">Lihat Surat yang Menunggu Disposisi</a></x-slot:aksi></x-kosong></div>
    @endif
    @foreach ($kelompok as $unitId => $daftar)
        @php($id = $daftar->pluck('id')->map(fn ($x) => (string) $x)->all())
        @php($terpilih = array_values(array_intersect($pilih, $id)))
        @php($belum = $daftar->whereNull('diantar_pada'))
        @php($cetak = $terpilih ?: $belum->pluck('id')->all())
        @php($siap = $daftar->whereNotNull('diantar_pada')->whereIn('id', $terpilih)->pluck('id')->all())
        <section class="kartu muncul mb-5 overflow-hidden" style="--i: {{ $loop->index }}" wire:key="u{{ $unitId }}">
            <div class="flex flex-wrap items-center gap-3 px-6 py-5">
                <div class="min-w-0 flex-1 max-sm:basis-full">
                    <h2 class="text-base font-medium">{{ $daftar->first()->unit->nama }}</h2>
                    <p class="text-redup">{{ $belum->count() }} belum diantar, {{ $daftar->count() - $belum->count() }} menunggu tanda terima</p>
                </div>
                @if ($cetak)<button type="button" class="tombol tombol-kedua tombol-kecil" wire:click="cetakTandaTerima(@js(array_map('intval', $cetak)))" wire:loading.attr="disabled"><x-lucide-printer /> Cetak Tanda Terima ({{ count($cetak) }})</button>@endif
                @if (count($siap))<button type="button" class="tombol tombol-utama tombol-kecil" @click="$dispatch('buka-form-penerima', { id: @js($siap) })"><x-lucide-signature /> Catat Penerima ({{ count($siap) }})</button>@endif
            </div>
            <div class="bungkus-tabel">
                <table aria-label="Surat untuk {{ $daftar->first()->unit->nama }}" class="tabel tabel-kartu lg:min-w-[860px]">
                    <thead><tr><th scope="col" class="w-12"><span class="sr-only">Pilih</span></th><th scope="col">No. Urut</th><th scope="col">Pengirim</th><th scope="col">Nomor Surat</th><th scope="col" class="w-[30%]">Perihal</th><th scope="col">Pengantaran</th><th scope="col" class="lengket">Aksi</th></tr></thead>
                    <tbody>
                        @foreach ($daftar as $s)
                            <tr wire:key="r{{ $s->id }}" @class(['nyala' => in_array($s->id, $sorot)])>
                                <td class="k-pilih"><input type="checkbox" class="centang" wire:model.live="pilih" value="{{ $s->id }}" aria-label="Pilih surat {{ $s->nomor_urut }}"></td>
                                <td class="k-nomor"><x-nomor-urut :surat="$s" rute="scan.masuk" :param="[$s->id, 'surat']" /></td>
                                <td data-l="Pengirim">{{ $s->tampil('pengirim') }}</td>
                                <td data-l="Nomor surat" class="nomor">{{ $s->tampil('nomor_surat') ?: '-' }}</td>
                                <td class="k-judul"><a href="{{ route('surat-masuk.detail', $s) }}" wire:navigate class="line-clamp-2 font-medium hover:text-hijau-tombol">{{ $s->tampil('perihal') }}</a>@if ($s->tenggat)<span class="mt-1 block text-merah-teks">Tenggat {{ tgl($s->tenggat) }}</span>@endif</td>
                                <td class="k-status">@if ($s->diantar_pada)<span class="badge bg-kuning-lembut text-kuning-teks">Menunggu tanda terima</span><span class="mt-2 block text-redup">Diantar {{ tgl_jam($s->diantar_pada) }}</span>@else<span class="badge bg-abu-lembut text-abu-teks">Belum diantar</span>@endif</td>
                                <td class="lengket k-aksi"><div class="deret-aksi lg:w-max lg:min-w-40">
                                    @if ($s->diantar_pada)<x-aksi-surat :s="$s" />@else
                                        <button type="button" class="tombol tombol-kedua tombol-kecil" wire:click="cetakTandaTerima([{{ $s->id }}])" wire:loading.attr="disabled"><x-lucide-printer /> Cetak Tanda Terima<span class="sr-only"> surat nomor urut {{ $s->nomor_urut }}</span></button>
                                        <button type="button" class="tombol tombol-teks tombol-kecil" wire:click="tandaiDiantar([{{ $s->id }}])" wire:loading.attr="disabled"><x-lucide-check /> Tandai Diantar<span class="sr-only"> surat nomor urut {{ $s->nomor_urut }}</span></button>@endif
                                </div></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endforeach
    <x-form-surat />
</div>
