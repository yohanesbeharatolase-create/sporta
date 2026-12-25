{{-- Dua isian tanggal pada baris filter: dari dan sampai --}}
@foreach (['dari' => 'Dari', 'sampai' => 's.d.'] as $m => $l)
    <div class="isian-tanggal"><label for="{{ id_isian($m) }}">{{ $l }}<span class="sr-only"> tanggal</span></label> <x-tanggal :model="$m" live class="flex-1 sm:w-38 sm:flex-none" /></div>
@endforeach
