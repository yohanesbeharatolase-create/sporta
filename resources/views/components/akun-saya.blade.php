@php($u = auth()->user())
<div>
    <section class="kartu muncul max-w-2xl p-5 sm:p-7">
        <h2 class="text-base font-medium">Akun saya</h2>
        <dl class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-3">
            <div class="min-w-0"><dt class="text-redup">Nama</dt><dd class="break-words font-medium">{{ $u->nama }}</dd></div>
            <div class="min-w-0"><dt class="text-redup">Nama pengguna</dt><dd class="break-words font-medium">{{ $u->username }}</dd></div>
            <div class="min-w-0"><dt class="text-redup">Peran</dt><dd class="font-medium">{{ $u->namaRole() }}</dd></div>
        </dl>
        <div class="mt-6 flex flex-wrap items-center justify-between gap-3 border-t border-garis pt-5">
            <div><h3 class="text-base font-medium">Kata sandi</h3><p class="text-redup">Untuk menggantinya, siapkan kata sandi saat ini</p></div>
            <button type="button" class="tombol tombol-kedua" x-data @click="$dispatch('buka-form-password')"><x-lucide-key-round /> Ganti Kata Sandi</button>
        </div>
    </section>
    {{-- Di luar kartu, karena kartu yang bergerak menahan posisi dialog. --}}
    <livewire:form-password key="form-password" />
</div>
