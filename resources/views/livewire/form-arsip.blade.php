<div>
<x-modal label="Arsip" :judul="$surat ? 'Lokasi arsip surat '.($keluar ? 'keluar' : 'masuk').' nomor urut '.$surat->nomor_urut.'/'.$surat->tahun : 'Lokasi arsip'">
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-x-5 gap-y-4">
        <x-isian nama="arsip_lokasi" label="Lokasi dokumen kertas" wajib class="sm:col-span-2" wire:model="arsip_lokasi" list="saran-lokasi" maxlength="200" autocomplete="off" placeholder="Contoh: Lemari 2, rak 3, map Undangan" autofocus />
        <datalist id="saran-lokasi">@foreach ($saran as $x)<option value="{{ $x }}"></option>@endforeach</datalist>
        <x-isian nama="arsip_kode" label="Kode klasifikasi" wire:model="arsip_kode" maxlength="50" autocomplete="off" />
        <x-isian nama="arsip_sampai" label="Disimpan sampai"><x-tanggal model="arsip_sampai" /></x-isian>
    </div>
    <x-slot:aksi><x-tombol-simpan>Simpan Lokasi</x-tombol-simpan></x-slot:aksi>
</x-modal>
</div>
