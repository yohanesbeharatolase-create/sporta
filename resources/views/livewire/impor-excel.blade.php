<div>
    <a href="{{ route('rekap') }}" wire:navigate class="kembali"><x-lucide-arrow-left class="size-4" /> Rekap & Excel</a>
    <section class="kartu muncul p-6">
        <h2 class="text-base font-medium">Pilih berkas Excel</h2>
        <p class="mt-1 max-w-3xl text-redup">Berkas harus berformat .xlsx dengan delapan kolom berurutan: {{ implode(', ', \App\Services\Ekspor::KOLOM_MASUK) }}. Nomor urut lama dipertahankan.</p>
        <form wire:submit="periksa" class="mt-5 grid grid-cols-1 sm:grid-cols-2 items-start gap-5" x-data="{ buka: true }" novalidate>
            <x-unggah nama="berkas" label="Berkas Excel" terima=".xlsx" bantuan="Hanya .xlsx, paling besar 30 MB" :file="$berkas" />
            <div>
                <x-isian nama="folder" label="Folder asal berkas Excel (opsional)" wire:model="folder" placeholder="C:\Surat\2025" bantuan="Isi jika tautan pindaian di Excel mengarah ke folder yang sama agar pindaiannya ikut disalin" />
            </div>
            <div class="sm:col-span-2 flex justify-end"><x-tombol-simpan sasaran="periksa">Periksa Isi Berkas</x-tombol-simpan></div>
        </form>
    </section>

    @if ($diperiksa && $jumlah)
        <section class="kartu muncul mt-5 p-6">
            <div class="flex flex-wrap items-center gap-4">
                <div class="flex-1">
                    <h2 class="text-base font-medium">{{ $jumlah }} surat ditemukan, {{ $salah->count() }} bermasalah</h2>
                    <p class="mt-1 text-redup">@foreach (\App\Enums\Status::cases() as $st)@if ($perStatus[$st->value] ?? 0){{ $st->label() }}: {{ $perStatus[$st->value] }}. @endif @endforeach {{ $tanpaScan }} surat akan ditandai "Belum ada pindaian".</p>
                </div>
                <button type="button" class="tombol tombol-utama" wire:click="simpan" wire:confirm="Simpan {{ $jumlah }} surat lama ke SPORTA?" wire:loading.attr="disabled" @disabled($salah->isNotEmpty())><x-lucide-loader-circle class="putar" wire:loading wire:target="simpan" /> Simpan {{ $jumlah }} Surat</button>
            </div>
            @if ($salah->isNotEmpty())
                <div class="mt-5 rounded-xl bg-merah-muda p-5 text-merah-teks" role="alert">
                    <p class="font-medium">Belum ada data yang disimpan. Perbaiki baris berikut di Excel, lalu unggah kembali.</p>
                    <ul class="mt-2 max-h-72 space-y-1 overflow-y-auto">@foreach ($salah->take(200) as $b)<li><b>Baris {{ $b['baris'] }}:</b> {{ implode('; ', $b['masalah']) }}</li>@endforeach</ul>
                    @if ($salah->count() > 200)<p class="mt-2">dan {{ $salah->count() - 200 }} baris lain</p>@endif
                </div>
            @endif
        </section>
        <section class="kartu muncul mt-5 overflow-hidden">
            <h2 class="px-6 py-5 text-base font-medium">Pratinjau {{ $contoh->count() }} baris pertama</h2>
            <div class="bungkus-tabel"><table aria-label="Pratinjau isi Excel" class="tabel tabel-kartu lg:min-w-[1100px]">
                <thead><tr><th scope="col">Baris</th>@foreach (\App\Services\Ekspor::KOLOM_MASUK as $k)<th scope="col">{{ $k }}</th>@endforeach<th scope="col">Status</th><th scope="col">Pindaian</th></tr></thead>
                <tbody>@foreach ($contoh as $b)<tr><td data-l="Baris" class="text-redup">{{ $b['baris'] }}</td><td data-l="Nomor urut" class="font-medium">{{ $b['data']['nomor_urut'] ?: '-' }}</td><td class="k-judul font-medium lg:font-normal">{{ $b['data']['pengirim'] }}</td><td data-l="Tanggal surat">{{ tgl($b['data']['tanggal_surat']) }}</td><td data-l="Nomor surat" class="nomor">{{ $b['data']['nomor_surat'] ?: '-' }}</td><td data-l="Perihal"><span class="line-clamp-2">{{ $b['data']['perihal'] }}</span></td><td data-l="Tanggal masuk">{{ tgl($b['data']['tanggal_masuk']) }}</td><td data-l="Disposisi">{{ $b['disposisi'] }}</td><td data-l="Penerima">{{ $b['data']['penerima'] }}</td><td data-l="Status">{{ $b['masalah'] ? 'Bermasalah' : \App\Enums\Status::from($b['data']['status'])->label() }}</td><td data-l="Scan">{{ $b['scan'] ? 'Ada' : 'Belum ada pindaian' }}</td></tr>@endforeach</tbody>
            </table></div>
        </section>
    @endif
</div>
