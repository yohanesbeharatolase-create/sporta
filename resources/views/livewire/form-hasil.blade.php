<div>
<x-modal :label="$koreksi ? 'Koreksi oleh Admin' : 'Catat Hasil'" :judul="$surat ? 'Surat nomor urut '.$surat->nomor_urut.'/'.$surat->tahun : 'Catat hasil'" lebar="max-w-3xl">
    @if ($surat)<p class="mb-5 rounded-xl bg-latar px-4 py-3"><b>{{ $surat->tampil('pengirim') }}</b><br><span class="line-clamp-2">{{ $surat->tampil('perihal') }}</span></p>@endif
    <div x-data="{ hasil: $wire.entangle('hasil') }" class="grid grid-cols-1 sm:grid-cols-2 gap-x-5 gap-y-5">
        <fieldset role="radiogroup" aria-required="true" @error('hasil') aria-invalid="true" aria-describedby="hasil-galat" @enderror>
            <legend class="label">Hasil <x-wajib /></legend>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <label class="flex cursor-pointer items-center gap-2 rounded-xl border px-4 py-2 font-medium transition-colors duration-150" :class="hasil === 'acc' ? 'border-hijau-logo bg-hijau-muda text-hijau-teks' : 'border-garis-isian'"><input type="radio" x-model="hasil" value="acc" class="centang" autofocus> Disetujui</label>
                <label class="flex cursor-pointer items-center gap-2 rounded-xl border px-4 py-2 font-medium transition-colors duration-150" :class="hasil === 'tidak_acc' ? 'border-merah bg-merah-muda text-merah-teks' : 'border-garis-isian'"><input type="radio" x-model="hasil" value="tidak_acc" class="centang"> Tidak Disetujui</label>
            </div>
            @error('hasil')<p id="hasil-galat" class="galat" role="alert">{{ $message }}</p>@enderror
        </fieldset>
        <x-isian nama="tanggal_keputusan" label="Tanggal keputusan" wajib><x-tanggal model="tanggal_keputusan" /></x-isian>

        <div x-show="hasil === 'acc'" class="sm:col-span-2 grid grid-cols-1 sm:grid-cols-2 gap-x-5 gap-y-5">
            <x-isian jenis="select" nama="tujuan" label="Disposisi untuk" wajib wire:model="tujuan">
                    <option value="">Pilih satu tujuan</option>
                    @foreach ($units as $u)<option value="{{ $u->id }}">{{ $u->nama }} ({{ $u->singkat }})</option>@endforeach
                    <option value="arsip">Arsip Umum (surat selesai)</option>
                </x-isian>
            <x-isian nama="tenggat" label="Tenggat"><x-tanggal model="tenggat" /></x-isian>
            <fieldset class="sm:col-span-2">
                <legend class="label">Instruksi</legend>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-x-5 gap-y-3">
                    @foreach (\App\Models\SuratMasuk::INSTRUKSI as $x)<label class="flex cursor-pointer items-center gap-2"><input type="checkbox" wire:model="instruksi" value="{{ $x }}" class="centang"> {{ $x }}</label>@endforeach
                </div>
            </fieldset>
            <p class="sm:col-span-2 text-redup">Surat yang memiliki tenggat, atau instruksi selain "{{ \App\Models\SuratMasuk::TANPA_TINDAK }}", dipantau sampai dibalas atau tindak lanjutnya dicatat</p>
            <x-isian jenis="textarea" nama="catatan_disposisi" label="Catatan" class="sm:col-span-2" wire:model="catatan_disposisi" rows="2" maxlength="1000" />
        </div>
        <div x-show="hasil === 'tidak_acc'" x-cloak class="sm:col-span-2">
            <x-isian jenis="textarea" nama="alasan_tolak" label="Alasan tidak disetujui" wire:model="alasan_tolak" rows="2" maxlength="1000" />
            <p class="mt-2 text-redup">Surat akan langsung diarsipkan dan tidak diteruskan ke unit mana pun</p>
        </div>
        @if ($koreksi)
            <x-isian nama="alasan" label="Alasan koreksi" wajib class="sm:col-span-2" wire:model="alasan" maxlength="1000" bantuan="Jika tujuannya berubah, catatan pengantaran dan penerima yang lama tidak berlaku lagi" />
        @endif
        <x-unggah class="sm:col-span-2" label="Pindaian lembar disposisi" :file="$scan" />
    </div>
    <x-slot:aksi><x-tombol-simpan>{{ $koreksi ? 'Simpan Koreksi' : 'Simpan Hasil' }}</x-tombol-simpan></x-slot:aksi>
</x-modal>
</div>
