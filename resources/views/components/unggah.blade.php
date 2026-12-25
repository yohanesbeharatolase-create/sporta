@props(['nama' => 'scan', 'label' => 'Pindaian surat', 'file' => null, 'terima' => '.pdf,.jpg,.jpeg,.png', 'bantuan' => 'PDF, JPG, atau PNG, paling besar 20 MB'])
@php($id = id_isian($nama))
<div x-data="unggah" x-effect="buka === false && (nama = '', galat = '')" {{ $attributes }}
    x-on:livewire-upload-start="progres = 0" x-on:livewire-upload-progress="progres = $event.detail.progress"
    x-on:livewire-upload-finish="progres = null" x-on:livewire-upload-error="progres = null; nama = ''">
    <span class="label">{{ $label }}</span>
    <div class="relative flex items-center gap-4 rounded-2xl border-2 border-dashed px-5 py-4 transition-colors duration-150 has-focus-visible:border-hijau-tombol has-focus-visible:outline-3 has-focus-visible:outline-offset-2 has-focus-visible:outline-hijau-tombol"
        :class="seret ? 'border-hijau-logo bg-hijau-muda' : 'border-garis-isian bg-latar'" @dragover="seret = true" @dragleave="seret = false" @drop="seret = false">
        <x-lucide-cloud-upload class="size-8 shrink-0 text-hijau-logo" />
        <div class="min-w-0 flex-1">
            <p class="truncate font-medium" x-text="nama || 'Seret berkas ke sini atau klik untuk memilih'">Seret berkas ke sini atau klik untuk memilih</p>
            <p id="{{ $id }}-bantuan" class="text-redup" x-show="progres === null">{{ $bantuan }}</p>
            <div x-show="progres !== null" x-cloak role="progressbar" aria-label="Mengunggah {{ $label }}" aria-valuemin="0" aria-valuemax="100" :aria-valuenow="progres ?? 0" class="mt-2 h-1.5 overflow-hidden rounded-full bg-garis"><div class="h-full origin-left bg-hijau-logo transition-transform" :style="`transform: scaleX(${(progres ?? 0) / 100})`"></div></div>
        </div>
        @if ($file)<x-lucide-circle-check class="size-6 shrink-0 text-hijau-logo" /><span class="sr-only" role="status">Berkas siap disimpan</span>@endif
        <input type="file" id="{{ $id }}" @error($nama) aria-invalid="true" @enderror aria-describedby="{{ uraian_isian($id, $bantuan, $errors->has($nama)) }}" x-on:change.capture="pilih($event)" wire:model="{{ $nama }}" accept="{{ $terima }}" aria-label="{{ $label }}" class="absolute inset-0 size-full cursor-pointer opacity-0">
    </div>
    <p x-show="galat" x-cloak x-text="galat" class="galat" role="alert"></p>
    @error($nama)<p id="{{ $id }}-galat" class="galat" role="alert">{{ $message }}</p>@enderror
</div>
