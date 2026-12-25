@props(['surat', 'rute', 'param'])
@if (\App\Services\Berkas::ada($surat->scan_surat))
    <a href="{{ route($rute, $param) }}" target="_blank" class="tautan inline-block min-w-6 text-base" title="Buka pindaian surat"><span class="sr-only">Buka pindaian surat nomor urut </span>{{ $surat->nomor_urut }}</a>
@else
    <span class="text-base font-medium">{{ $surat->nomor_urut }}</span>
    <span class="mt-1 block text-xs font-medium leading-tight text-merah-teks">Belum ada pindaian</span>
@endif
