@props(['kode', 'judul'])
<x-dasar :judul="$judul">
    <main class="grid min-h-screen place-items-center p-6">
        <div class="kartu max-w-md p-9 text-center">
            <p class="font-medium text-redup">Kode {{ $kode }}</p>
            <h1 class="mt-1 text-2xl font-semibold">{{ $judul }}</h1>
            <p class="mt-2 text-redup">{{ $slot }}</p>
            <a href="{{ url('/') }}" class="tombol tombol-utama mt-6">Kembali ke Dasbor</a>
        </div>
    </main>
</x-dasar>
