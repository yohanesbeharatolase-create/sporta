@props(['teks' => null])
{{-- Menjelaskan mengapa surat muncul bila kata yang dicari hanya ada di dalam scannya. --}}
@if ($teks)<span class="mt-2 flex gap-1.5 text-sm font-normal text-redup"><x-lucide-scan-text class="mt-0.5 size-4 shrink-0" /><span class="min-w-0" style="overflow-wrap: anywhere">Dalam pindaian: {{ $teks }}</span></span>@endif
