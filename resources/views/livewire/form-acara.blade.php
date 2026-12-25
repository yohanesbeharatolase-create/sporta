<div>
<x-modal label="Undangan" judul="Jadwal dan kehadiran acara">
    @if ($surat)<p class="mb-5 rounded-xl bg-latar px-4 py-3"><b>{{ $surat->nomor_urut }}. {{ $surat->tampil('pengirim') }}</b><br><span class="line-clamp-2">{{ $surat->tampil('perihal') }}</span></p>@endif
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-x-5 gap-y-4">
        <x-isian nama="acara_tanggal" label="Tanggal acara" wajib><x-tanggal model="acara_tanggal" autofocus /></x-isian>
        <x-isian nama="acara_jam" label="Jam" type="time" wire:model="acara_jam" />
        <x-isian nama="acara_tempat" label="Tempat" class="sm:col-span-2" wire:model="acara_tempat" maxlength="200" autocomplete="off" />
        <x-isian nama="acara_petugas" label="Dihadiri atau diwakili oleh" class="sm:col-span-2" wire:model="acara_petugas" list="saran-petugas-acara" maxlength="200" autocomplete="off" />
        <datalist id="saran-petugas-acara">@foreach ($saran as $x)<option value="{{ $x }}"></option>@endforeach</datalist>
        @if ($bentrok)
            <div class="sm:col-span-2 flex gap-2 rounded-xl bg-kuning-lembut px-4 py-3 font-medium text-kuning-teks" role="alert"><x-lucide-triangle-alert class="size-5 shrink-0" /><div class="min-w-0 break-words">@foreach (explode("\n", $bentrok) as $b)<p>{{ $b }}</p>@endforeach<p>Ganti nama yang hadir, atau simpan jika jadwalnya memang tidak bentrok.</p></div></div>
        @endif
    </div>
    <x-slot:aksi><x-tombol-simpan>{{ $bentrok ? 'Tetap Simpan' : 'Simpan Jadwal' }}</x-tombol-simpan></x-slot:aksi>
</x-modal>
</div>
