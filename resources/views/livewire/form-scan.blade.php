<div>
<x-modal label="Pindaian surat" :judul="$surat ? 'Surat nomor urut '.$surat->nomor_urut.'/'.$surat->tahun : 'Unggah pindaian'" lebar="max-w-xl">
    @if ($surat)<p class="mb-5 line-clamp-2">{{ $surat->tampil('perihal') }}</p>@endif
    <x-unggah :file="$scan" />
    <x-slot:aksi><x-tombol-simpan>Simpan Pindaian</x-tombol-simpan></x-slot:aksi>
</x-modal>
</div>
