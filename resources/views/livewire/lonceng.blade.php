<div class="relative" x-data="lonceng" @pointerenter="masuk($event)" @pointerleave="pergi($event)" @keydown.escape.window="tutup()" @click.outside="tutup()" @focusout="$event.relatedTarget && ! $el.contains($event.relatedTarget) && tutup()">
    <button type="button" @click="klik()" aria-expanded="false" :aria-expanded="buka" aria-controls="isi-lonceng" class="relative grid size-10 place-items-center rounded-[10px] border border-garis bg-putih text-redup transition-colors duration-150 hover:text-hijau-tombol" aria-label="Perlu perhatian: {{ $jumlah }} surat{{ $pendaftar ? ", $pendaftar akun baru" : '' }}">
        <x-lucide-bell class="lonceng-ikon size-5" />
        @if ($jumlah + $pendaftar)<span class="absolute -right-1.5 -top-1.5 min-w-5 rounded-full bg-merah px-1 text-center text-xs font-medium leading-5 text-putih">{{ $jumlah + $pendaftar > 99 ? '99+' : $jumlah + $pendaftar }}</span>@endif
    </button>
    <div id="isi-lonceng" role="region" aria-label="Perlu perhatian" x-show="buka" x-cloak x-transition:enter="gerak-masuk" x-transition:enter-start="scale-95 -translate-y-1 opacity-0" x-transition:leave="gerak-keluar" x-transition:leave-end="scale-95 -translate-y-1 opacity-0" class="kartu kaca-tebal absolute right-0 top-13 max-h-[75vh] w-96 origin-top-right max-sm:fixed max-sm:inset-x-3 max-sm:top-18 max-sm:w-auto overflow-y-auto shadow-xl shadow-tinta/15">
        @if ($pendaftar)
            <a href="{{ route('pengaturan', ['tab' => 'akun']) }}" wire:navigate class="flex items-center gap-3 border-b border-garis px-5 py-3 hover:bg-latar"><span class="flex-1"><b class="block">{{ $pendaftar }} akun menunggu persetujuan</b><span class="block text-redup">Setujui atau tolak di Akun Petugas</span></span><x-lucide-chevron-right class="size-4 text-redup" /></a>
        @endif
        @if ($tenggat->isNotEmpty())
            <h2 class="border-b border-garis px-5 py-3 font-medium">Tenggat</h2>
            @foreach ($tenggat as $s)
                <a href="{{ route('surat-masuk.detail', $s) }}" wire:navigate class="flex items-center gap-3 border-b border-garis/70 px-5 py-3 hover:bg-latar">
                    <span class="min-w-0 flex-1"><b class="block truncate">{{ $s->nomor_urut }}. {{ $s->tampil('pengirim') }}</b><span class="block truncate text-redup">{{ $s->tampil('perihal') }}</span></span>
                    <x-badge-tenggat :tanggal="$s->tenggat" />
                </a>
            @endforeach
        @endif
        <h2 class="border-b border-garis px-5 py-3 font-medium">Surat tertahan</h2>
        @forelse ($daftar as $s)
            @php($hari = \App\Services\HariKerja::lewat($s->langkah_terakhir_pada))
            <a href="{{ route('surat-masuk.detail', $s) }}" wire:navigate class="flex items-center gap-3 border-b border-garis/70 px-5 py-3 last:border-0 hover:bg-latar">
                <span class="min-w-0 flex-1"><b class="block truncate">{{ $s->nomor_urut }}. {{ $s->tampil('pengirim') }}</b><span class="block truncate text-redup">{{ $s->tampil('perihal') }}</span></span>
                <span class="badge {{ \App\Services\HariKerja::merah($hari) ? 'bg-merah-lembut text-merah-teks' : 'bg-kuning-lembut text-kuning-teks' }}">{{ $hari }} hari kerja</span>
            </a>
        @empty
            <p class="px-5 py-6 text-center text-redup">{{ $tenggat->isEmpty() ? 'Tidak ada surat yang tertahan.' : 'Tidak ada surat lain yang tertahan.' }}</p>
        @endforelse
    </div>
</div>
