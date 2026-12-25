<x-dasar :judul="$judul ?? 'SPORTA'" class="aplikasi">
    <a href="#isi" class="lewati" x-data @click.prevent="document.getElementById('isi').focus()">Langsung ke isi halaman</a>
    @persist('latar')<div class="latar-kaca" aria-hidden="true"></div>@endpersist
    @persist('sidebar')
        <div class="sidebar kecil" id="menu-samping" x-data="menuSamping" @pointerenter="intip($event)" @pointerleave="usai($event)" @focusin="fokus($event)" @focusout="lepas($event)" @ubah-menu.window="ubah()" @keydown.escape.window="batal()" @click.outside="lipat($event)">
            <span class="tonjolan" x-ref="tonjolan" aria-hidden="true"></span>
            <div class="kepala-menu">
                <x-logo class="size-11 shrink-0" />
                <div class="teks-menu">
                    <p class="text-xl font-semibold leading-tight tracking-tight">SPORTA</p>
                    <p class="text-xs leading-snug text-putih/85">Dinas Pemuda dan Olahraga Kota Medan</p>
                </div>
            </div>
            <nav aria-label="Menu utama" x-ref="nav" @scroll.passive="geser()" class="flex min-h-0 flex-1 flex-col overflow-y-auto overflow-x-hidden px-3 pb-4 pt-3">
                <x-menu rute="dashboard" tepat ikon="layout-dashboard">Dasbor</x-menu>
                <p class="label-menu"><span>Persuratan</span></p>
                <x-menu rute="surat-masuk" ikon="inbox">Surat Masuk<x-slot:lencana><livewire:lencana-menu /></x-slot:lencana></x-menu>
                <x-menu rute="surat-turun" ikon="arrow-down-to-line">Pengantaran Surat</x-menu>
                <x-menu rute="surat-keluar" ikon="send">Surat Keluar</x-menu>
                <x-menu rute="undangan" ikon="calendar-clock">Agenda Undangan</x-menu>
                <p class="label-menu"><span>Pelaporan</span></p>
                <x-menu rute="rekap" ikon="file-spreadsheet">Rekap & Excel</x-menu>
                <div class="mt-auto pt-6">
                    <p class="truncate px-4 pb-2 text-putih/85 md:hidden">Masuk sebagai <b>{{ auth()->user()->nama }}</b></p>
                    <x-menu :rute="auth()->user()->admin() ? 'pengaturan' : 'akun-saya'" ikon="settings">Pengaturan</x-menu>
                    <form method="post" action="{{ route('keluar') }}">
                        @csrf
                        <button class="menu w-full" title="Keluar"><x-lucide-log-out /> <span class="teks-menu">Keluar</span></button>
                    </form>
                </div>
            </nav>
        </div>
        <div class="tirai" aria-hidden="true"></div>
    @endpersist

    <main class="area" wire:scroll>
        <header class="kepala-kaca sticky top-0 z-20 flex items-center gap-3 px-4 pb-3 pt-4 md:gap-5 md:px-5 md:pb-4 md:pt-5 xl:px-6">
            {{-- Hanya di HP: menunya laci yang tersembunyi. Di layar lain menu melebar saat diarahkan mouse. --}}
            <button type="button" class="tombol-menu md:hidden" x-data @click.stop="$dispatch('ubah-menu')" aria-controls="menu-samping" aria-expanded="false" aria-label="Buka menu" title="Buka menu"><x-lucide-panel-left /></button>
            <div class="judul-halaman min-w-0 flex-1">
                <h1 tabindex="-1" class="leading-tight md:truncate text-lg md:text-2xl font-semibold tracking-tight">{{ $judul ?? '' }}</h1>
                <p class="md:truncate text-xs text-redup md:text-sm">{{ $keterangan ?? '' }}</p>
            </div>
            {{-- Daftar Surat Masuk sudah punya kolom pencarian sendiri --}}
            @unless (request()->routeIs('surat-masuk'))
            <form action="{{ route('surat-masuk') }}" class="relative w-52 shrink max-md:hidden xl:w-72" role="search"
                x-data @submit.prevent="Livewire.navigate('{{ route('surat-masuk') }}?cari=' + encodeURIComponent($refs.cari.value))">
                <x-lucide-search class="pointer-events-none absolute left-4 top-1/2 size-4 -translate-y-1/2 text-redup" />
                <input x-ref="cari" name="cari" type="search" class="isian pl-11" placeholder="Cari surat masuk" aria-label="Cari surat masuk">
            </form>
            @endunless
            <p class="flex items-center gap-2 whitespace-nowrap text-redup max-[1279px]:hidden">
                <x-lucide-calendar-days class="size-4" /> {{ now()->format('d/m/Y') }}
            </p>
            @unless (request()->routeIs('surat-masuk'))
            <a href="{{ route('surat-masuk') }}" wire:navigate class="tombol-menu md:hidden" aria-label="Cari surat masuk"><x-lucide-search /></a>
            @endunless
            <livewire:lonceng />
            @if (request()->routeIs('dashboard'))
            <button type="button" class="tombol tombol-utama max-sm:hidden" x-data @click="$dispatch('buka-form-surat')"><x-lucide-plus /> Surat Masuk</button>
            @endif
            <div class="flex items-center gap-3 border-l border-garis pl-5 max-md:hidden">
                <span class="grid size-10 place-items-center rounded-full bg-hijau-tua font-medium text-putih" aria-hidden="true">{{ mb_strtoupper(mb_substr(auth()->user()->nama, 0, 1)) }}</span>
                <div class="max-w-36 leading-tight max-lg:hidden">
                    <p class="truncate font-medium">{{ auth()->user()->nama }}</p>
                    <p class="text-xs text-redup">{{ auth()->user()->namaRole() }}</p>
                </div>
            </div>
        </header>
        <div id="isi" tabindex="-1" class="isi px-4 pb-10 pt-4 md:px-5 xl:px-6">{{ $slot }}</div>
    </main>

    <x-notifikasi />

    <div x-data="penjagaSesi({{ config('sporta.menit_tidak_aktif') }})">
        <form x-ref="keluar" method="post" action="{{ route('keluar') }}" hidden>@csrf<input type="hidden" name="otomatis" value="1"></form>
        <div x-show="sisa !== null" x-cloak class="fixed inset-0 z-60 grid place-items-center bg-tinta/55 p-4" role="alertdialog" aria-modal="true" aria-labelledby="judul-sesi" aria-describedby="ket-sesi" x-trap="sisa !== null" @keydown.escape.stop="lanjut()">
            <div class="kartu kaca-tebal w-full max-w-md p-7 text-center">
                <x-lucide-timer class="mx-auto mb-3 size-10 text-hijau-tombol" />
                <h2 id="judul-sesi" class="text-lg font-medium">Anda masih di sini?</h2>
                <p id="ket-sesi" class="mt-1 text-redup">Anda akan keluar otomatis dalam <b class="text-tinta" x-text="sisa"></b> detik. Isian yang belum disimpan akan hilang.</p>
                <button type="button" class="tombol tombol-utama mt-5" @click="lanjut()">Tetap Masuk</button>
            </div>
        </div>
    </div>
</x-dasar>
