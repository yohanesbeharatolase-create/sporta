<div>
<x-modal label="Akun saya" judul="Ganti kata sandi" lebar="max-w-xl">
    <div class="space-y-4">
        <x-isian nama="password_lama" label="Kata sandi saat ini" wajib type="password" wire:model="password_lama" autocomplete="current-password" autofocus />
        <x-isian nama="password_baru" label="Kata sandi baru" wajib type="password" wire:model="password_baru" autocomplete="new-password" bantuan="Minimal 8 karakter" />
        <x-isian nama="password_baru_confirmation" label="Ulangi kata sandi baru" wajib type="password" wire:model="password_baru_confirmation" autocomplete="new-password" />
    </div>
    <x-slot:aksi><x-tombol-simpan>Ganti Kata Sandi</x-tombol-simpan></x-slot:aksi>
</x-modal>
</div>
