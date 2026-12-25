<div>
    <div class="flex items-center gap-4">
        <x-logo class="size-14" />
        <div>
            <p class="font-medium text-hijau-tombol">SPORTA</p>
            <h1 class="text-xl font-semibold leading-tight tracking-tight">Buat Akun Admin Pertama</h1>
        </div>
    </div>
    <p class="mt-4 text-redup">Akun ini dapat mengatur semua hal di SPORTA. Simpan kata sandinya dengan aman.</p>
    <x-ket-wajib class="mt-2" />
    <form wire:submit="buat" class="mt-5 space-y-4" novalidate>
        <x-isian nama="nama" label="Nama lengkap" wajib wire:model="nama" autocomplete="name" autofocus />
        <x-isian nama="username" label="Nama pengguna" wajib wire:model="username" autocomplete="username" bantuan="Huruf dan angka tanpa spasi" />
        <x-isian nama="password" label="Kata sandi" wajib type="password" wire:model="password" autocomplete="new-password" bantuan="Minimal 8 karakter" />
        <x-isian nama="password_confirmation" label="Ulangi kata sandi" wajib type="password" wire:model="password_confirmation" autocomplete="new-password" />
        <x-tombol-simpan sasaran="buat" class="w-full py-3 text-base">Buat Akun</x-tombol-simpan>
    </form>
</div>
