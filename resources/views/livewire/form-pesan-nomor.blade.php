<div>
<x-modal label="Surat Keluar" judul="Pesan nomor surat">
    <p class="mb-5 text-redup">Nomor langsung terbit dan tidak akan dipakai oleh surat lain. Data suratnya dapat dilengkapi kemudian melalui tombol Lengkapi.</p>
    <div class="grid grid-cols-1 gap-x-5 gap-y-4 sm:grid-cols-6">
        <x-isian nama="kode" label="Kode" class="sm:col-span-2" wire:model.live.debounce.400ms="kode" maxlength="30" autocomplete="off" />
        <div class="sm:col-span-4">
            <x-isian nama="nomor_surat" label="Nomor surat" wajib wire:model="nomor_surat" maxlength="150" autocomplete="off" bantuan="Diisi otomatis dan boleh diubah" />
            @if ($nomor_surat !== $saran && $saran)<button type="button" wire:click="sarankan(true)" class="tautan mt-1">Gunakan saran: {{ $saran }}</button>@endif
        </div>
        <x-isian nama="tanggal_surat" label="Tanggal surat" wajib class="sm:col-span-2"><x-tanggal model="tanggal_surat" live /></x-isian>
        <x-isian nama="keperluan" label="Keperluan" wajib class="sm:col-span-4" wire:model="keperluan" maxlength="200" autocomplete="off" autofocus bantuan="Terlihat oleh semua petugas. Jangan menuliskan isi surat Rahasia." />
    </div>
    <x-slot:aksi><x-tombol-simpan>Pesan Nomor</x-tombol-simpan></x-slot:aksi>
</x-modal>
</div>
