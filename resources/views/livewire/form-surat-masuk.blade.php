@php($pratinjau = $bacaId && ! $koreksi)
<div>
<x-modal :label="$koreksi ? 'Koreksi oleh Admin' : 'Surat Masuk'" :judul="$koreksi ? 'Koreksi data surat' : 'Catat surat baru'" :lebar="$pratinjau ? 'max-w-3xl xl:max-w-[1360px]' : 'max-w-3xl'">
    <div x-data="bacaScan" @baca-siap.window="siap($event.detail)" @input="disentuh($event)" @change="disentuh($event)" class="{{ $pratinjau ? 'xl:grid xl:grid-cols-[minmax(0,1fr)_minmax(0,34rem)] xl:gap-7' : '' }}">
        <div class="grid grid-cols-1 sm:grid-cols-3 content-start gap-x-5 gap-y-4">
            @unless ($koreksi)
                <div class="sm:col-span-3">
                    <x-unggah :file="$scan" bantuan="PDF, JPG, atau PNG, paling besar 20 MB, boleh ditambahkan kemudian" />
                    <div aria-live="polite">
                        <div x-show="keadaan === 'baca'" x-cloak class="mt-3 flex items-center gap-3 rounded-xl bg-hijau-muda px-4 py-2 text-hijau-teks">
                            <x-lucide-loader-circle class="putar size-5 shrink-0" />
                            <p class="flex-1"><strong>Membaca surat...</strong> Anda tetap dapat mengisi formulir.</p>
                            <button type="button" class="tombol tombol-batal tombol-kecil" @click="lewati()">Lewati</button>
                        </div>
                        <div x-show="['selesai', 'gagal', 'lewat'].includes(keadaan)" x-cloak class="mt-3 flex items-center gap-3 rounded-xl px-4 py-2" :class="keadaan === 'gagal' ? 'bg-kuning-lembut text-kuning-teks' : 'bg-latar'">
                            <p class="flex-1">
                                <span x-show="keadaan === 'selesai' && jumlah">Surat selesai dibaca. Cocokkan isian berwarna dengan suratnya. Isian kuning kurang jelas terbaca.</span>
                                <span x-show="keadaan === 'selesai' && ! jumlah">Surat terbaca, tetapi datanya tidak ditemukan. Silakan isi secara manual.</span>
                                <span x-show="keadaan === 'gagal'"><span x-text="pesan"></span> Silakan isi secara manual. Pindaian tetap tersimpan.</span>
                                <span x-show="keadaan === 'lewat'">Pembacaan dilewati. Silakan isi secara manual.</span>
                            </p>
                            <button type="button" class="tombol tombol-batal tombol-kecil" wire:click="bacaUlang" wire:loading.attr="disabled" wire:target="bacaUlang"><x-lucide-refresh-cw /> Baca ulang</button>
                        </div>
                    </div>
                </div>
            @endunless
            <div><span class="label">Nomor urut</span><output aria-label="Nomor urut" class="isian block border-garis bg-latar text-base font-medium" title="Nomor pasti ditetapkan saat surat disimpan">{{ $nomorUrut }}&nbsp;</output></div>
            <x-isian nama="pengirim" label="Pengirim" wajib dari-scan class="sm:col-span-2" wire:model.blur="pengirim" list="saran-pengirim" autocomplete="off" maxlength="200" autofocus />
            <x-isian nama="tanggal_surat" label="Tanggal surat" wajib dari-scan><x-tanggal model="tanggal_surat" /></x-isian>
            <x-isian nama="nomor_surat" label="Nomor surat" dari-scan wire:model.blur="nomor_surat" placeholder="Boleh kosong" autocomplete="off" maxlength="150" />
            <x-isian nama="tanggal_masuk" label="Tanggal masuk surat" wajib><x-tanggal model="tanggal_masuk" live /></x-isian>
            <datalist id="saran-pengirim">@foreach ($saran as $x)<option value="{{ $x }}"></option>@endforeach</datalist>
            @if ($kembar)
                <p class="sm:col-span-3 flex gap-2 rounded-xl bg-kuning-lembut px-4 py-3 font-medium text-kuning-teks" role="alert"><x-lucide-triangle-alert class="size-5 shrink-0" /><span>{{ $kembar }} Simpan hanya jika suratnya memang berbeda.</span></p>
            @endif
            <x-isian jenis="textarea" nama="perihal" label="Perihal" wajib dari-scan class="sm:col-span-3" wire:model="perihal" rows="2" maxlength="1000" />
            <x-isian jenis="select" nama="sifat" label="Sifat" dari-scan wire:model="sifat">@foreach (\App\Enums\Sifat::cases() as $x)<option value="{{ $x->value }}">{{ $x->label() }}</option>@endforeach</x-isian>
            <x-isian nama="catatan" label="Catatan" class="sm:col-span-2" wire:model="catatan" maxlength="1000" />
            <x-isian nama="lampiran" label="Lampiran" wire:model="lampiran" maxlength="100" autocomplete="off" placeholder="Contoh: 2 lembar" />
            <x-isian nama="tembusan" label="Tembusan" class="sm:col-span-2" wire:model="tembusan" maxlength="1000" autocomplete="off" />
            <div class="sm:col-span-3" x-data="{ undangan: $wire.entangle('undangan') }">
                <label class="flex w-max cursor-pointer items-center gap-2 font-medium"><input type="checkbox" x-model="undangan" class="centang"> Surat undangan</label>
                <div x-show="undangan" x-cloak class="mt-3 grid grid-cols-1 sm:grid-cols-3 gap-x-5 gap-y-4">
                    <x-isian nama="acara_tanggal" label="Tanggal acara" wajib><x-tanggal model="acara_tanggal" /></x-isian>
                    <x-isian nama="acara_jam" label="Jam" type="time" wire:model="acara_jam" />
                    <x-isian nama="acara_tempat" label="Tempat" wire:model="acara_tempat" maxlength="200" autocomplete="off" />
                </div>
            </div>
            @if ($koreksi)
                <x-isian nama="alasan" label="Alasan koreksi" wajib class="sm:col-span-3" wire:model="alasan" maxlength="1000" />
            @endif
        </div>
        @if ($pratinjau)
            @php($alamat = route('baca-scan.pratinjau', $bacaId, false))
            <aside class="mt-4 xl:mt-0" aria-label="Pratinjau pindaian" wire:key="pratinjau-{{ $bacaId }}">
                <div class="mb-2 flex justify-between"><span class="hidden font-medium xl:inline">Pratinjau surat</span><a href="{{ $alamat }}" target="_blank" class="tautan">Buka pindaian di tab baru</a></div>
                <div tabindex="0" role="region" aria-label="Pratinjau pindaian, dapat digulir" class="hidden h-[min(72vh,46rem)] overflow-auto rounded-xl border border-garis bg-abu-lembut xl:block">
                    @if ($gambar)<img src="{{ $alamat }}" alt="Pindaian surat yang dipilih" class="w-full">
                    @else<iframe src="{{ $alamat }}#toolbar=0&navpanes=0&view=FitH" title="Pindaian surat yang dipilih" class="size-full"></iframe>@endif
                </div>
            </aside>
        @endif
    </div>
    <x-slot:aksi><x-tombol-simpan>{{ $kembar && ! $koreksi ? 'Tetap Simpan' : 'Simpan' }}</x-tombol-simpan></x-slot:aksi>
</x-modal>
</div>
