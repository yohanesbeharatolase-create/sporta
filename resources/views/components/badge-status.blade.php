@props(['surat'])
@php($kelas = ['dicatat' => 'bg-abu-lembut text-abu-teks', 'naik' => 'bg-biru-lembut text-biru-teks', 'turun' => 'bg-kuning-lembut text-kuning-teks', 'diterima' => 'bg-hijau-muda text-hijau-teks', 'arsip' => 'bg-lila-lembut text-lila-teks'][$surat->status->value])
<span class="badge {{ $kelas }}">{{ $surat->status->label() }}</span>
