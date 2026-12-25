{{-- Isi x-data harus tetap: bila berubah, Alpine memulai ulang dan antrean unggahnya hilang. --}}
<div data-menunggu="{{ json_encode($menunggu) }}" x-data="unggahFolder({{ config('sporta.maks_folder') }}, {{ config('sporta.maks_halaman_gabung') }})">
    <a href="{{ route('surat-masuk') }}" wire:navigate class="kembali"><x-lucide-arrow-left class="size-4" /> Kembali ke daftar surat masuk</a>

    <section class="kartu muncul p-5 sm:p-6" wire:ignore>
        <fieldset :disabled="bekerja">
            <legend class="font-medium">Isi folder</legend>
            <div class="mt-3 grid gap-3 sm:grid-cols-2">
                <label class="flex cursor-pointer gap-3 rounded-xl border px-4 py-3" :class="satu ? 'border-garis' : 'border-hijau-logo bg-hijau-muda'"><input type="radio" name="isi-folder" class="mt-0.5 size-4.5 shrink-0 accent-hijau-tombol" :checked="!satu" @change="satu = false"><span><b>Banyak surat</b><span class="block text-redup">Setiap berkas menjadi satu surat</span></span></label>
                <label class="flex cursor-pointer gap-3 rounded-xl border px-4 py-3" :class="satu ? 'border-hijau-logo bg-hijau-muda' : 'border-garis'"><input type="radio" name="isi-folder" class="mt-0.5 size-4.5 shrink-0 accent-hijau-tombol" :checked="satu" @change="satu = true"><span><b>1 surat</b><span class="block text-redup">Gambar setiap halaman digabung menjadi satu PDF sesuai urutan nama berkas</span></span></label>
            </div>
            <div class="mt-4 flex flex-wrap items-center gap-3">
                <button type="button" class="tombol tombol-utama max-sm:flex-1" @click="$refs.folder.click()"><x-lucide-folder-up /> Pilih Folder</button>
                <button type="button" class="tombol tombol-kedua max-sm:flex-1" @click="$refs.file.click()"><x-lucide-files /> Pilih Berkas</button>
                <p class="text-redup">PDF, JPG, atau PNG, paling besar 20 MB per berkas dan {{ config('sporta.maks_folder') }} surat sekaligus. Jendela Pilih Folder di Windows memang tidak menampilkan isi folder. Pilih folder, lalu tekan Upload.</p>
            </div>
            <input type="file" x-ref="folder" webkitdirectory multiple hidden aria-label="Pilih folder" @change="pilih($event)">
            <input type="file" x-ref="file" multiple hidden accept=".pdf,.jpg,.jpeg,.png" aria-label="Pilih berkas" @change="pilih($event)">
        </fieldset>
        <div x-show="bekerja" x-cloak class="mt-5" role="status">
            <p class="flex items-center gap-2 font-medium"><x-lucide-loader-circle class="putar size-4" /> <span x-text="`Mengunggah dan membaca: ${selesai} dari ${total} selesai`"></span></p>
            <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-garis"><div class="h-full origin-left bg-hijau-logo transition-transform" :style="`transform: scaleX(${total ? selesai / total : 0})`"></div></div>
            <p class="mt-2 text-redup">Surat yang sudah tampil di bawah dapat langsung diperiksa. Jangan berpindah halaman sebelum semuanya selesai.</p>
        </div>
        <ul x-show="galat.length" x-cloak class="mt-4 max-h-48 space-y-1 overflow-y-auto rounded-xl bg-merah-muda px-4 py-3 text-merah-teks" role="alert"><template x-for="(g, i) in galat" :key="i"><li x-text="g" style="overflow-wrap: anywhere"></li></template></ul>
    </section>

    @if ($baris)
        <section class="kartu muncul mt-5 flex flex-wrap items-end gap-3 p-5" aria-label="Simpan sekaligus">
            <div class="max-sm:w-full"><label for="{{ id_isian('tanggal_masuk') }}" class="label">Tanggal masuk semua surat</label><x-tanggal model="tanggal_masuk" class="min-w-40" aria-required="true" /></div>
            <p class="min-w-64 flex-1 pb-2.5 max-sm:basis-full"><b>{{ count($baris) }} surat</b> menunggu diperiksa. Cocokkan dengan pindaiannya, centang, lalu simpan.</p>
            <button type="button" class="tombol tombol-batal max-sm:flex-1" wire:click="centangLengkap"><x-lucide-list-checks /> Centang yang Lengkap</button>
            <button type="button" class="tombol tombol-utama max-sm:flex-1" wire:click="simpan" wire:loading.attr="disabled" wire:target="simpan"><x-lucide-loader-circle class="putar" wire:loading wire:target="simpan" /> Simpan {{ $dipilih }} Surat</button>
            @error('tanggal_masuk')<p id="{{ id_isian('tanggal_masuk') }}-galat" class="galat w-full" role="alert">{{ $message }}</p>@enderror
        </section>

        <datalist id="saran-pengirim-folder">@foreach ($saran as $x)<option value="{{ $x }}"></option>@endforeach</datalist>
        <div class="mt-5 grid grid-cols-1 items-start gap-5 lg:grid-cols-[minmax(0,1fr)_minmax(0,1fr)]">
            <div class="space-y-4">
                @foreach ($baris as $id => $b)
                    <section class="kartu p-5" wire:key="b{{ $id }}" :class="lihat === '{{ $id }}' && 'outline-2 outline-hijau-logo'" @focusin="lihat = '{{ $id }}'" aria-label="{{ $b['nama'] }}">
                        <div class="flex flex-wrap items-center gap-x-3 gap-y-2">
                            <label class="flex min-w-0 flex-1 cursor-pointer items-center gap-3 font-medium"><input type="checkbox" class="centang" wire:model.live="baris.{{ $id }}.pilih" aria-label="Simpan {{ $b['nama'] }}"><span style="overflow-wrap: anywhere">{{ $loop->iteration }}. {{ $b['nama'] }}</span></label>
                            <button type="button" class="tombol tombol-teks tombol-kecil max-lg:hidden" @click="lihat = '{{ $id }}'"><x-lucide-eye /> Lihat Pindaian<span class="sr-only"> {{ $b['nama'] }}</span></button>
                            <a href="{{ route('baca-scan.pratinjau', $id, false) }}" target="_blank" class="tombol tombol-teks tombol-kecil lg:hidden"><x-lucide-external-link /> Lihat Pindaian<span class="sr-only"> {{ $b['nama'] }}</span></a>
                            <button type="button" class="tombol tombol-teks tombol-kecil" wire:click="buang('{{ $id }}')" wire:confirm="Buang {{ $b['nama'] }} dari daftar? Berkas di folder Anda tidak terhapus."><x-lucide-x /> Buang<span class="sr-only"> {{ $b['nama'] }}</span></button>
                        </div>
                        @if ($b['pesan'])<p class="mt-3 rounded-xl bg-kuning-lembut px-4 py-2 text-kuning-teks">{{ $b['pesan'] }}</p>
                        @elseif ($b['ragu'])<p class="mt-3 text-kuning-teks">Isian kuning kurang jelas terbaca. Cocokkan dengan pindaiannya, lalu centang secara manual.</p>@endif
                        @if ($b['kembar'])<p class="mt-3 flex gap-2 rounded-xl bg-kuning-lembut px-4 py-2 text-kuning-teks" role="alert"><x-lucide-triangle-alert class="size-5 shrink-0" /><span>{{ $b['kembar'] }} Centang hanya jika suratnya memang berbeda.</span></p>@endif
                        <div class="mt-4 grid grid-cols-1 gap-x-4 gap-y-3 sm:grid-cols-2">
                            @foreach (['pengirim' => 'Pengirim', 'tanggal_surat' => 'Tanggal surat', 'nomor_surat' => 'Nomor surat', 'sifat' => 'Sifat', 'perihal' => 'Perihal'] as $k => $l)
                                @php($m = "baris.$id.$k")
                                @php($wajib = in_array($k, ['pengirim', 'tanggal_surat', 'perihal']))
                                <div @if (in_array($k, $b['ragu'])) data-tanda="kuning" @endif @class(['sm:col-span-2' => $k === 'perihal'])>
                                    <label for="{{ id_isian($m) }}" class="label">{{ $l }} @if ($wajib)<x-wajib />@endif</label>
                                    @if ($k === 'tanggal_surat')<x-tanggal :model="$m" live aria-required="true" />
                                    @elseif ($k === 'sifat')<select id="{{ id_isian($m) }}" @if ($wajib) aria-required="true" @endif class="isian" wire:model.live="{{ $m }}">@foreach ($sifat as $x)<option value="{{ $x->value }}">{{ $x->label() }}</option>@endforeach</select>
                                    @elseif ($k === 'perihal')<textarea id="{{ id_isian($m) }}" @if ($wajib) aria-required="true" @endif class="isian" rows="2" maxlength="1000" wire:model.blur="{{ $m }}" @error($m) aria-invalid="true" aria-describedby="{{ id_isian($m) }}-galat" @enderror></textarea>
                                    @else<input type="text" id="{{ id_isian($m) }}" @if ($wajib) aria-required="true" @endif class="isian" wire:model.blur="{{ $m }}" autocomplete="off" maxlength="{{ $k === 'pengirim' ? 200 : 150 }}" @if ($k === 'pengirim') list="saran-pengirim-folder" @else placeholder="Boleh kosong" @endif @error($m) aria-invalid="true" aria-describedby="{{ id_isian($m) }}-galat" @enderror>@endif
                                    @error($m)<p id="{{ id_isian($m) }}-galat" class="galat" role="alert">{{ $message }}</p>@enderror
                                </div>
                            @endforeach
                        </div>
                    </section>
                @endforeach
            </div>
            <aside class="kartu overflow-hidden max-lg:hidden lg:sticky lg:top-24" aria-label="Pratinjau pindaian">
                <h2 class="border-b border-garis px-5 py-3 font-medium">Pindaian surat</h2>
                @foreach ($baris as $id => $b)
                    <template x-if="lihat === '{{ $id }}'" wire:key="p{{ $id }}">
                        @if ($b['gambar'])<div tabindex="0" role="region" aria-label="Gambar pindaian, dapat digulir" class="h-[calc(100dvh-190px)] overflow-auto bg-abu-lembut p-4"><img src="{{ route('baca-scan.pratinjau', $id, false) }}" alt="Pindaian {{ $b['nama'] }}" class="mx-auto shadow"></div>
                        @else<iframe src="{{ route('baca-scan.pratinjau', $id, false) }}#toolbar=0&navpanes=0&view=FitH" title="Pindaian {{ $b['nama'] }}" class="h-[calc(100dvh-190px)] w-full bg-abu-lembut"></iframe>@endif
                    </template>
                @endforeach
                <p x-show="! lihat || ! $wire.baris[lihat]" class="px-5 py-14 text-center text-redup">Pilih salah satu surat untuk melihat pindaiannya</p>
            </aside>
        </div>
    @endif
</div>
