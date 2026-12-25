@props(['sasaran' => 'simpan', 'bahaya' => false])
<button type="submit" {{ $attributes->merge(['class' => 'tombol '.($bahaya ? 'tombol-bahaya' : 'tombol-utama')]) }} wire:loading.attr="disabled" wire:target="{{ $sasaran }}, scan, berkas, logo, foto">
    <x-lucide-loader-circle class="putar" wire:loading wire:target="{{ $sasaran }}" />
    <span wire:loading.remove wire:target="{{ $sasaran }}">{{ $slot }}</span>
    <span wire:loading wire:target="{{ $sasaran }}">Memproses...</span>
</button>
