@props(['sifat'])
@php($kelas = ['biasa' => 'bg-abu-lembut text-abu-teks', 'penting' => 'bg-kuning-lembut text-kuning-teks', 'segera' => 'bg-merah-lembut text-merah-teks', 'rahasia' => 'bg-ungu-lembut text-ungu-teks'][$sifat->value])
<span class="badge {{ $kelas }}">{{ $sifat->label() }}</span>
