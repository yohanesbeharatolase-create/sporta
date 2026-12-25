@props(['surat', 'url', 'boleh', 'keluar' => false])
<section class="kartu muncul overflow-hidden" aria-label="Pratinjau pindaian">
    @if (! $boleh)
        <x-kosong judul="Surat Rahasia" ikon="lock">Isi dan pindaian surat ini hanya dapat dibuka oleh Admin dan {{ $surat->petugas->nama }} yang mencatatnya</x-kosong>
    @elseif (\App\Services\Berkas::ada($surat->scan_surat))
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-garis px-5 py-3">
            <h2 class="text-base font-medium">Pindaian surat</h2>
            <span class="flex gap-2">
                @can('admin')<button type="button" class="tombol tombol-batal tombol-kecil" @click="$dispatch('buka-form-scan', { id: {{ $surat->id }}, keluar: {{ $keluar ? 'true' : 'false' }} })">Ganti Pindaian</button>@endcan
                <a href="{{ $url }}" target="_blank" class="tombol tombol-kedua tombol-kecil"><x-lucide-external-link /> Buka Penuh</a>
            </span>
        </div>
        @if (str_ends_with($surat->scan_surat, '.pdf'))
            <iframe src="{{ $url }}#navpanes=0&view=FitH" title="Pratinjau pindaian surat" class="h-[64dvh] min-h-105 w-full bg-abu-lembut max-lg:h-[60dvh] max-lg:min-h-0 max-md:hidden" wire:ignore></iframe>
        @else
            <div tabindex="0" role="region" aria-label="Gambar pindaian, dapat digulir" class="max-h-[64dvh] overflow-auto max-lg:max-h-[60dvh] bg-abu-lembut p-4"><img src="{{ $url }}" alt="Pindaian surat nomor urut {{ $surat->nomor_urut }}" class="mx-auto shadow"></div>
        @endif
    @else
        <x-kosong judul="Belum ada pindaian" ikon="scan-line">Pindaian dapat ditambahkan kapan saja<x-slot:aksi><button type="button" class="tombol tombol-kedua" @click="$dispatch('buka-form-scan', { id: {{ $surat->id }}, keluar: {{ $keluar ? 'true' : 'false' }} })"><x-lucide-cloud-upload /> Unggah Pindaian</button></x-slot:aksi></x-kosong>
    @endif
</section>
