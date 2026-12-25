<div>
    <x-pil label="Waktu acara" :pilihan="['' => 'Mendatang', 'lewat' => 'Sudah berlalu']" :aktif="$waktu" model="waktu" class="mb-5" />
    <div class="kartu muncul overflow-hidden">
        @if ($daftar->isEmpty())
            <x-kosong :judul="$lewat ? 'Belum ada acara yang berlalu' : 'Belum ada acara mendatang'" ikon="calendar-check">Centang "Surat undangan" saat mencatat surat masuk, lalu isi jadwalnya</x-kosong>
        @else
            <div class="bungkus-tabel">
                <table aria-label="Agenda undangan" class="tabel tabel-kartu lg:min-w-[860px]">
                    <thead><tr><th scope="col">Tanggal</th><th scope="col">Jam</th><th scope="col" class="w-[32%]">Acara</th><th scope="col">Tempat</th><th scope="col">Disposisi</th><th scope="col">Dihadiri oleh</th><th scope="col" class="lengket">Aksi</th></tr></thead>
                    <tbody>
                        @foreach ($daftar as $s)
                            <tr wire:key="a{{ $s->id }}" @class(['nyala' => in_array($s->id, $sorot)])>
                                <td class="k-nomor whitespace-nowrap font-medium">{{ tgl($s->acara_tanggal) }}@unless ($lewat)<span class="mt-1 block font-normal text-redup">{{ \App\Services\HariKerja::sisa($s->acara_tanggal) }}</span>@endunless</td>
                                <td class="k-status whitespace-nowrap">{{ $s->acara_jam ?: '-' }}</td>
                                <td class="k-judul"><a href="{{ route('surat-masuk.detail', $s) }}" wire:navigate class="line-clamp-2 font-medium hover:text-hijau-tombol">{{ $s->tampil('perihal') }}</a><span class="block text-redup">{{ $s->nomor_urut }}. {{ $s->tampil('pengirim') }}</span></td>
                                <td data-l="Tempat">{{ $s->tampil('acara_tempat') ?: '-' }}</td>
                                <td data-l="Disposisi" @class(['k-kosong' => ! $s->disposisi()])>{{ $s->disposisi() ?: '-' }}</td>
                                <td data-l="Yang hadir"><div class="min-w-0">@if ($s->tampil('acara_petugas')){{ $s->tampil('acara_petugas') }}@else<span class="text-kuning-teks">Belum ditentukan</span>@endif @isset($bentrok[$s->id])<br><span class="badge mt-1 bg-kuning-lembut text-kuning-teks">Bentrok dengan no. {{ implode(', ', $bentrok[$s->id]) }}</span>@endisset</div></td>
                                <td class="lengket k-aksi">@if ($s->terlihat())<button type="button" class="tombol tombol-kedua tombol-kecil" @click="$dispatch('buka-form-acara', { id: {{ $s->id }} })"><x-lucide-pencil /> Ubah<span class="sr-only"> jadwal surat nomor urut {{ $s->nomor_urut }}</span></button>@endif</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <x-halaman :data="$daftar" />
        @endif
    </div>
    <livewire:form-acara />
</div>
