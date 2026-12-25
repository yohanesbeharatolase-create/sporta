@props(['status'])
@php($n = $status->progres() / 25)
<span class="jejak" role="img" aria-label="Kemajuan {{ $status->progres() }}%">
    @for ($i = 1; $i <= 4; $i++)<i class="{{ $n === 4 || $i < $n ? 'lewat' : ($i === $n ? 'kini' : '') }}"></i>@endfor
</span>
