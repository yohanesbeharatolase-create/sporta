@props(['rute', 'ikon', 'tepat' => false])
<a href="{{ route($rute) }}" wire:navigate @if ($tepat) wire:current.exact="aktif" @else wire:current="aktif" @endif class="menu" title="{{ trim(strip_tags($slot)) }}">
    <x-dynamic-component :component="'lucide-'.$ikon" /> <span class="teks-menu">{{ $slot }}</span>{{ $lencana ?? '' }}
</a>
