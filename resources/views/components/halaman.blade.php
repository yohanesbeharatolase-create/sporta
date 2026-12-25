@props(['data', 'apa' => 'surat'])
@if ($data->total() > 0)
    <div class="flex flex-wrap items-center justify-between gap-x-4 gap-y-3 border-t border-garis px-5 py-4">
        <p class="text-redup">@if ($data->hasPages()){{ $data->firstItem() }}-{{ $data->lastItem() }} dari @endif{{ number_format($data->total(), 0, ',', '.') }} {{ $apa }}</p>
        @if ($data->hasPages())
            <nav class="flex flex-wrap items-center gap-3" aria-label="Halaman daftar">
                <button type="button" class="tombol tombol-batal tombol-kecil" wire:click="previousPage('{{ $data->getPageName() }}')" @disabled($data->onFirstPage())><x-lucide-chevron-left /> Sebelumnya</button>
                <span class="text-redup max-sm:hidden">Halaman {{ $data->currentPage() }} dari {{ $data->lastPage() }}</span>
                <button type="button" class="tombol tombol-batal tombol-kecil" wire:click="nextPage('{{ $data->getPageName() }}')" @disabled(! $data->hasMorePages())>Berikutnya <x-lucide-chevron-right /></button>
            </nav>
        @endif
    </div>
@endif
