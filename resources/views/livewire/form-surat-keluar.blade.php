<div>
<x-modal :label="$koreksi ? 'Koreksi oleh Admin' : 'Surat Keluar'" :judul="$koreksi ? 'Koreksi surat keluar' : ($pesanan ? 'Lengkapi surat dengan nomor pesanan' : 'Catat surat keluar')" lebar="max-w-3xl">
    <div class="grid grid-cols-1 sm:grid-cols-6 gap-x-5 gap-y-4">
        @unless ($koreksi || $pesanan)<x-isian nama="kode" label="Kode" class="sm:col-span-1" wire:model.live.debounce.400ms="kode" maxlength="30" autocomplete="off" />@endunless
        <div class="{{ $koreksi || $pesanan ? 'sm:col-span-4' : 'sm:col-span-3' }}">
            <x-isian nama="nomor_surat" label="Nomor surat" wajib wire:model="nomor_surat" maxlength="150" autocomplete="off" :readonly="(bool) $pesanan" :bantuan="$koreksi ? null : ($pesanan ? 'Nomor sudah dipesan sehingga tidak dapat diubah di sini' : 'Diisi otomatis dan boleh diubah')" />
            @if (! $koreksi && ! $pesanan && $nomor_surat !== $saran && $saran)<button type="button" wire:click="sarankan(true)" class="tautan mt-1">Gunakan saran: {{ $saran }}</button>@endif
        </div>
        <x-isian nama="tanggal_surat" label="Tanggal surat" wajib class="sm:col-span-2"><x-tanggal model="tanggal_surat" live /></x-isian>
        <x-isian nama="tujuan" label="Tujuan" wajib class="sm:col-span-4" wire:model="tujuan" list="saran-tujuan" maxlength="200" autocomplete="off" autofocus />
        <x-isian jenis="select" nama="sifat" label="Sifat" class="sm:col-span-2" wire:model="sifat">@foreach (\App\Enums\Sifat::cases() as $x)<option value="{{ $x->value }}">{{ $x->label() }}</option>@endforeach</x-isian>
        <datalist id="saran-tujuan">@foreach ($daftarTujuan as $x)<option value="{{ $x }}"></option>@endforeach</datalist>
        <x-isian jenis="textarea" nama="perihal" label="Perihal" wajib class="sm:col-span-6" wire:model="perihal" rows="2" maxlength="1000" />
        <x-isian jenis="select" nama="unit_id" label="Unit pembuat" class="sm:col-span-3" wire:model="unit_id"><option value="">Belum dipilih</option>@foreach ($units as $u)<option value="{{ $u->id }}">{{ $u->nama }}</option>@endforeach</x-isian>
        <x-isian nama="penandatangan" label="Penandatangan" class="sm:col-span-3" wire:model="penandatangan" maxlength="150" autocomplete="off" />
        <div class="sm:col-span-3">
            <x-isian nama="membalas" label="Membalas surat masuk nomor urut" wire:model.live.debounce.400ms="membalas" maxlength="20" autocomplete="off" placeholder="Contoh: 12/{{ now()->year }}" />
            @if ($asal)<p class="mt-2 line-clamp-2 text-hijau-teks">{{ $asal->tampil('pengirim') }}, {{ $asal->tampil('perihal') }}</p>
            @elseif (trim($membalas) !== '')<p class="mt-2 text-merah-teks">Surat masuk ini tidak ditemukan</p>@endif
        </div>
        <x-isian nama="lampiran" label="Lampiran" class="sm:col-span-3" wire:model="lampiran" maxlength="100" autocomplete="off" placeholder="Contoh: 2 lembar" />
        <x-isian jenis="textarea" nama="tembusan" label="Tembusan" class="sm:col-span-6" wire:model="tembusan" rows="2" maxlength="1000" placeholder="Satu nama per baris" />
        @if ($koreksi)<x-isian nama="alasan" label="Alasan koreksi" wajib class="sm:col-span-6" wire:model="alasan" maxlength="1000" />
        @else<x-unggah class="sm:col-span-6" :file="$scan" bantuan="PDF, JPG, atau PNG, paling besar 20 MB, boleh ditambahkan kemudian" />@endif
    </div>
    <x-slot:aksi><x-tombol-simpan>{{ $koreksi ? 'Simpan Koreksi' : 'Simpan' }}</x-tombol-simpan></x-slot:aksi>
</x-modal>
</div>
