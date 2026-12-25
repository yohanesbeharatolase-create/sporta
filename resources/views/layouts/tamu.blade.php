@php($foto = \App\Services\Aset::url('foto'))
<x-dasar :judul="$judul ?? 'Masuk'">
    <div class="latar-login" aria-hidden="true">
        @if ($foto)
            <img src="{{ $foto }}" alt="" class="foto" style="object-position: {{ (int) \App\Models\Pengaturan::ambil('fokus_foto') }}% 50%">
            <div class="nuansa"></div><div class="gradasi"></div><div class="bawah"></div>
        @else
            <div class="tanpa-foto"></div>
            {{-- Garis lipatan amplop sebagai pola --}}
            <svg class="absolute inset-0 size-full text-putih" preserveAspectRatio="xMidYMid slice">
                <defs><pattern id="lipatan" width="320" height="64" patternUnits="userSpaceOnUse"><path d="M0 8 160 56 320 8" fill="none" stroke="currentColor" stroke-opacity=".09" stroke-width="1.5"/></pattern></defs>
                <rect width="100%" height="100%" fill="url(#lipatan)"/>
            </svg>
        @endif
        <div class="tepi"></div>
    </div>
    <div class="relative flex min-h-screen items-center justify-center gap-10 p-6 min-[900px]:justify-between min-[900px]:px-[5vw] min-[900px]:py-10">
        <div class="self-end pb-[3vh] text-putih max-[899px]:hidden">
            <span class="mb-6 block h-1 w-20 rounded-full bg-emas"></span>
            <p class="max-w-[9ch] text-[clamp(3rem,5.6vw,6.5rem)] font-semibold leading-[0.98] tracking-tight">Medan untuk Semua</p>
        </div>
        <main class="muncul w-full max-w-[420px] shrink-0 rounded-3xl bg-putih/93 p-6 sm:p-9 shadow-2xl shadow-tinta/40 backdrop-blur-xl">
            {{ $slot }}
        </main>
    </div>
    <x-notifikasi />
</x-dasar>
