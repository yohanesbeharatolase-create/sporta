@props(['label', 'judul', 'lebar' => 'max-w-2xl', 'simpan' => 'simpan', 'warnaLabel' => 'text-hijau-tombol'])
<div x-data="modal($wire.entangle('buka'))" x-show="buka" x-cloak
    @keydown.escape.window="if (buka) { tanya ? lanjutkan() : tutup() }"
    class="fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true" aria-label="{{ $judul }}">
    <div x-show="buka" x-transition:enter="gerak-masuk" x-transition:enter-start="opacity-0" x-transition:leave="gerak-keluar" x-transition:leave-end="opacity-0" class="fixed inset-0 bg-hijau-tua/35"></div>
    <div class="relative flex min-h-full items-end justify-center pt-10 sm:items-center sm:p-5">
        <form wire:submit="{{ $simpan }}" x-show="buka" x-trap.noscroll="buka" @input="kotor = true" @change="kotor = true"
            x-transition:enter="gerak-masuk" x-transition:enter-start="opacity-0 max-sm:translate-y-16 sm:translate-y-3 sm:scale-96"
            x-transition:leave="gerak-keluar" x-transition:leave-end="opacity-0 max-sm:translate-y-16 sm:translate-y-3 sm:scale-96"
            class="relative w-full {{ $lebar }} kaca-tebal rounded-t-2xl shadow-2xl sm:rounded-2xl shadow-tinta/30" novalidate>
            <div :inert="tanya" class="flex items-start justify-between gap-4 border-b border-garis px-5 pb-4 pt-5 sm:px-7 sm:pb-5 sm:pt-6">
                <div>
                    <p class="font-medium {{ $warnaLabel }}">{{ $label }}</p>
                    <h2 class="text-xl font-semibold tracking-tight">{{ $judul }}</h2>
                    @if (str_contains($slot, 'title="Wajib diisi"'))<x-ket-wajib class="mt-1" />@endif
                </div>
                <button type="button" @click="tutup()" class="rounded-lg p-2 text-redup hover:bg-abu-lembut hover:text-tinta" aria-label="Tutup"><x-lucide-x class="size-5" /></button>
            </div>
            <div :inert="tanya" class="px-5 py-5 sm:px-7 sm:py-6">
                @error('status')
                    <p class="mb-5 flex gap-2 rounded-xl bg-merah-muda px-4 py-3 font-medium text-merah-teks" role="alert"><x-lucide-triangle-alert class="size-5 shrink-0" /> {{ $message }}</p>
                @enderror
                {{ $slot }}
            </div>
            <div :inert="tanya" class="flex items-center justify-end gap-3 border-t border-garis px-5 py-4 max-sm:*:flex-1 sm:px-7 sm:py-5">
                <button type="button" class="tombol tombol-batal" @click="tutup()">Batal</button>
                {{ $aksi }}
            </div>
            <div x-show="tanya" x-cloak x-trap.noreturn="tanya" role="alertdialog" aria-label="Isian belum disimpan" aria-describedby="{{ id_isian('tanya') }}" x-transition:enter="gerak-masuk" x-transition:enter-start="opacity-0" class="absolute inset-0 z-10 grid place-items-center rounded-t-2xl sm:rounded-2xl bg-putih p-6 text-center">
                <div>
                    <p class="text-lg font-medium">Isian belum disimpan</p>
                    <p id="{{ id_isian('tanya') }}" class="mt-1 text-redup">Jika ditutup sekarang, isian ini akan hilang</p>
                    <div class="mt-5 flex flex-wrap justify-center gap-3">
                        <button type="button" x-ref="lanjutIsi" class="tombol tombol-utama" @click="lanjutkan()">Lanjut Mengisi</button>
                        <button type="button" class="tombol tombol-bahaya-garis" @click="buka = false">Buang Isian</button>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>
