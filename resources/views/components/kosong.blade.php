@props(['judul', 'ikon' => 'mail-open'])
<div class="flex flex-col items-center px-6 py-14 text-center">
    <x-dynamic-component :component="'lucide-'.$ikon" class="mb-4 size-11 text-hijau-logo" stroke-width="1.5" />
    <p class="text-base font-medium">{{ $judul }}</p>
    <div class="mt-1 max-w-md text-redup">{{ $slot }}</div>
    @isset($aksi)<div class="mt-5">{{ $aksi }}</div>@endisset
</div>
