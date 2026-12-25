<div>
<x-modal label="Catat Penerima" :judul="$daftar->count() > 1 ? $daftar->count().' surat dengan penerima yang sama' : 'Tanda terima telah kembali'">
    <ul class="mb-5 max-h-44 space-y-2 overflow-y-auto rounded-xl bg-latar px-4 py-3">
        @foreach ($daftar as $s)<li class="truncate"><b>{{ $s->nomor_urut }}.</b> {{ $s->tampil('pengirim') }}, {{ $s->tampil('perihal') }}</li>@endforeach
    </ul>
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-x-5 gap-y-4">
        <x-isian nama="penerima" label="Nama penerima" wajib wire:model="penerima" list="saran-penerima" autocomplete="off" maxlength="150" autofocus />
        <x-isian nama="tanggal_diterima" label="Tanggal diterima" wajib><x-tanggal model="tanggal_diterima" /></x-isian>
        <datalist id="saran-penerima">@foreach ($saran as $x)<option value="{{ $x }}"></option>@endforeach</datalist>
        <x-unggah class="sm:col-span-2" label="Pindaian tanda terima" :file="$scan" />
    </div>
    <x-slot:aksi><x-tombol-simpan>Simpan Penerima</x-tombol-simpan></x-slot:aksi>
</x-modal>
</div>
