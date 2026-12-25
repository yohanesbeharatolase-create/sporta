@props(['model', 'live' => false])
@aware(['wajib' => false, 'bantuan' => null])
{{-- Selalu hh/bb/tttt, apa pun bahasa browsernya. Kalender dibuka dengan mouse atau tombol panah bawah. --}}
@php($id = id_isian($model))
<div x-data="tanggal($wire.entangle('{{ $model }}'){{ $live ? '.live' : '' }})" {{ $attributes->only('class')->merge(['class' => 'relative']) }}>
    <input x-model="teks" @input="ketik($event)" @blur="selesai()" @keydown.down.prevent="kalender()" {{ $attributes->except('class')->merge([
        'type' => 'text', 'inputmode' => 'numeric', 'maxlength' => 10, 'placeholder' => 'hh/bb/tttt', 'autocomplete' => 'off', 'id' => $id, 'class' => 'isian pr-10 tabular-nums',
        'aria-required' => $wajib ? 'true' : null, 'aria-invalid' => $errors->has($model) ? 'true' : null, 'aria-describedby' => uraian_isian($id, $bantuan, $errors->has($model), "$id-format"),
    ]) }}>
    <span id="{{ $id }}-format" class="sr-only">Tulis hari, bulan, dan tahun, misalnya 05/01/2027. Tekan panah bawah untuk membuka kalender.</span>
    <button type="button" tabindex="-1" @click="kalender()" class="absolute inset-y-1 right-1 grid w-9 place-items-center rounded-lg text-redup hover:bg-hijau-muda hover:text-hijau-tombol" aria-label="Pilih dari kalender"><x-lucide-calendar-days class="size-4" /></button>
    <input type="date" x-ref="kalender" :value="nilai" @change.stop="pilih($event.target.value)" tabindex="-1" aria-hidden="true" class="pointer-events-none absolute bottom-0 right-2 h-0 w-8 opacity-0">
</div>
