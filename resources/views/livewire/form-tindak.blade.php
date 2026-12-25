<div>
<x-modal label="Tindak Lanjut" judul="Catat tindak lanjut selesai">
    @if ($surat)<p class="mb-5 rounded-xl bg-latar px-4 py-3"><b>{{ $surat->nomor_urut }}. {{ $surat->tampil('pengirim') }}</b><br><span class="line-clamp-2">{{ $surat->tampil('perihal') }}</span></p>@endif
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-x-5 gap-y-4">
        <x-isian jenis="textarea" nama="tindak_catatan" label="Uraian tindak lanjut" wajib class="sm:col-span-2" wire:model="tindak_catatan" rows="3" maxlength="1000" autofocus />
        <x-isian nama="ditindak_pada" label="Tanggal selesai" wajib><x-tanggal model="ditindak_pada" /></x-isian>
    </div>
    <p class="mt-4 text-redup">Jika sudah dibalas dengan surat, gunakan <b>Buat Balasan</b> pada detail surat. Tindak lanjutnya selesai secara otomatis.</p>
    <x-slot:aksi><x-tombol-simpan>Simpan</x-tombol-simpan></x-slot:aksi>
</x-modal>
</div>
