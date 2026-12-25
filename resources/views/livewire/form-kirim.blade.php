<div>
<x-modal label="Surat Keluar" :judul="$terima ? 'Catat penerima' : 'Tandai sudah dikirim'">
    @if ($surat)<p class="mb-5 rounded-xl bg-latar px-4 py-3"><b>{{ $surat->nomor_urut }}. {{ $surat->tampil('tujuan') }}</b><br><span class="line-clamp-2">{{ $surat->tampil('perihal') }}</span></p>@endif
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-x-5 gap-y-4">
        @if ($terima)
            <x-isian nama="penerima" label="Nama penerima" wajib wire:model="penerima" autocomplete="off" maxlength="150" autofocus />
            <x-isian nama="tanggal_diterima" label="Tanggal diterima" wajib><x-tanggal model="tanggal_diterima" /></x-isian>
            <x-unggah class="sm:col-span-2" label="Pindaian tanda terima" :file="$scan" />
        @else
            <x-isian jenis="select" nama="cara_kirim" label="Cara pengiriman" wajib wire:model="cara_kirim" autofocus>@foreach (\App\Models\SuratKeluar::CARA_KIRIM as $x)<option>{{ $x }}</option>@endforeach</x-isian>
            <x-isian nama="dikirim_pada" label="Tanggal pengiriman" wajib><x-tanggal model="dikirim_pada" /></x-isian>
        @endif
    </div>
    <x-slot:aksi><x-tombol-simpan>{{ $terima ? 'Simpan Penerima' : 'Tandai Dikirim' }}</x-tombol-simpan></x-slot:aksi>
</x-modal>
</div>
