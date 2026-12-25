<div x-data="notifikasi(@js(session('notif')))" @notif.window="tambah($event.detail)" class="pointer-events-none fixed right-4 top-4 z-70 flex w-96 max-w-[calc(100vw-2rem)] sm:right-6 sm:top-6 flex-col gap-3" role="status" aria-live="polite">
    <template x-for="n in daftar" :key="n.id">
        <div x-show="n.tampil" x-transition:enter="gerak-masuk" x-transition:enter-start="translate-x-8 opacity-0" x-transition:leave="gerak-keluar" x-transition:leave-end="translate-x-8 opacity-0"
            class="pointer-events-auto flex items-start gap-3 kaca-tebal rounded-2xl border p-4 shadow-xl shadow-tinta/15"
            :class="n.jenis === 'bahaya' ? 'border-merah' : 'border-garis'">
            <span class="mt-0.5 shrink-0">
                <x-lucide-circle-check x-show="n.jenis === 'sukses'" class="size-5 text-hijau-logo" />
                <x-lucide-triangle-alert x-show="n.jenis === 'bahaya'" class="size-5 text-merah" />
                <x-lucide-info x-show="n.jenis === 'info'" class="size-5 text-biru-teks" />
            </span>
            <p class="flex-1 font-medium"><span x-show="n.jenis === 'bahaya'" class="sr-only">Gangguan: </span><span x-text="n.pesan"></span> <a x-show="n.url" :href="n.url" target="_blank" class="tautan">Buka hasil cetak</a></p>
            <button type="button" @click="buang(n.id)" aria-label="Tutup notifikasi" class="rounded-full p-1 text-redup hover:text-tinta"><x-lucide-x class="size-4" /></button>
        </div>
    </template>
</div>
