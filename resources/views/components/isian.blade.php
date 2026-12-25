@props(['nama', 'label', 'wajib' => false, 'bantuan' => null, 'dariScan' => false, 'jenis' => 'input'])
{{-- jenis: input, textarea, atau select (isi slot menjadi pilihannya). Isian lain, misalnya x-tanggal, ditulis di dalam slot. --}}
@php($id = id_isian($nama))
@php($sifat = $attributes->except('class')->merge([
    'id' => $id, 'class' => 'isian', 'aria-required' => $wajib ? 'true' : null,
    'aria-invalid' => $errors->has($nama) ? 'true' : null, 'aria-describedby' => uraian_isian($id, $bantuan, $errors->has($nama)),
]))
<div {{ $attributes->only('class') }} @if ($dariScan) data-isian="{{ $nama }}" :data-tanda="tanda.{{ $nama }}" @endif>
    <label for="{{ $id }}" class="label">{{ $label }} @if ($wajib)<x-wajib />@endif</label>
    @if ($jenis === 'textarea')
        <textarea {{ $sifat }}></textarea>
    @elseif ($jenis === 'select')
        <select {{ $sifat }}>{{ $slot }}</select>
    @elseif ($slot->isEmpty())
        <input {{ $sifat->merge(['type' => 'text']) }}>
    @else
        {{ $slot }}
    @endif
    @if ($bantuan)<p id="{{ $id }}-bantuan" class="mt-2 text-redup">{{ $bantuan }}</p>@endif
    @if ($dariScan)
        <button type="button" x-show="tanda.{{ $nama }}" x-cloak @click="periksa('{{ $nama }}')" class="tanda-scan" title="Klik jika sudah sesuai dengan surat">
            <x-lucide-circle-check x-show="tanda.{{ $nama }} === 'hijau'" /><x-lucide-circle-help x-show="tanda.{{ $nama }} === 'kuning'" />
            <span x-text="tanda.{{ $nama }} === 'kuning' ? 'Kurang jelas, mohon periksa' : 'Dari pindaian, mohon periksa'">Dari pindaian, mohon periksa</span><span class="sr-only">: {{ $label }}</span>
        </button>
        <div x-show="saran.{{ $nama }}" x-cloak class="saran-scan">
            <p class="min-w-0 flex-1 break-words">Dalam pindaian: <strong x-text="tulis('{{ $nama }}')"></strong></p>
            <button type="button" class="tombol tombol-kedua tombol-kecil" @click="pakai('{{ $nama }}')" aria-label="Gunakan {{ strtolower($label) }} dari pindaian">Gunakan</button>
        </div>
    @endif
    @error($nama)<p id="{{ $id }}-galat" class="galat" role="alert">{{ $message }}</p>@enderror
</div>
