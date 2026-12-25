@props(['pilihan', 'aktif', 'model', 'label'])
{{-- Pilihan bergaya pil; latar hijaunya bergeser ke pilihan yang aktif. --}}
<div {{ $attributes->merge(['class' => 'pil']) }} role="group" aria-label="{{ $label }}" x-data="pil">
    <span class="pil-latar" x-ref="latar" wire:ignore aria-hidden="true"></span>
    @foreach ($pilihan as $k => $l)<button type="button" aria-pressed="{{ (string) $aktif === (string) $k ? 'true' : 'false' }}" wire:click="$set('{{ $model }}', '{{ $k }}')">{{ $l }}</button>@endforeach
</div>
