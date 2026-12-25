<div>
    <section class="kartu muncul p-6">
        <div class="flex flex-wrap items-end gap-4">
            <div class="max-sm:w-full"><label for="{{ id_isian('dari') }}" class="label">Tanggal masuk dari</label><x-tanggal model="dari" live class="min-w-36" /></div>
            <div class="max-sm:w-full"><label for="{{ id_isian('sampai') }}" class="label">Sampai<span class="sr-only"> tanggal</span></label><x-tanggal model="sampai" live class="min-w-36" /></div>
            <label class="flex-1 max-sm:basis-full sm:min-w-64"><span class="label">Unit</span><x-pilih-unit wire:model.live="unit" :units="$units" /></label>
        </div>
        <div class="mt-4 flex flex-wrap gap-2">
            @foreach (['bulan' => 'Bulan ini', 'lalu' => 'Bulan lalu', 'tahun' => 'Tahun ini', 'semua' => 'Semua'] as $k => $l)<button type="button" wire:click="periode('{{ $k }}')" class="tombol tombol-batal tombol-kecil">{{ $l }}</button>@endforeach
        </div>
    </section>

    <div class="mt-5 grid grid-cols-1 gap-5 lg:grid-cols-3">
        <section class="kartu muncul flex flex-col p-6" style="--i: 1">
            <x-lucide-file-spreadsheet class="size-8 text-hijau-logo" stroke-width="1.6" />
            <h2 class="mt-3 text-base font-medium">Hanya Excel</h2>
            <p class="mt-1 flex-1 text-redup">Klik Nomor Urut di Excel untuk membuka pindaian melalui SPORTA di komputer ini</p>
            <a @if ($jumlah) href="{{ route('ekspor.excel', $param) }}" @else role="link" aria-disabled="true" @endif class="tombol tombol-utama mt-5 {{ $jumlah ? '' : 'pointer-events-none opacity-55' }}"><x-lucide-download /> Unduh Excel</a>
        </section>
        <section class="kartu muncul flex flex-col p-6" style="--i: 2">
            <x-lucide-folder-archive class="size-8 text-hijau-logo" stroke-width="1.6" />
            <h2 class="mt-3 text-base font-medium">Excel dan Pindaian (ZIP)</h2>
            <p class="mt-1 flex-1 text-redup">Untuk komputer lain. <b class="text-tinta">Ekstrak berkas ZIP terlebih dahulu</b>, lalu buka Excel dari folder hasil ekstraksi.</p>
            @if ($jumlahRahasia)
                @can('admin')<label class="mt-3 flex cursor-pointer items-start gap-2 rounded-xl bg-ungu-lembut px-4 py-3 text-ungu-teks"><input type="checkbox" wire:model.live="rahasia" class="centang mt-0.5"> Saya setuju menyertakan {{ $jumlahRahasia }} pindaian surat Rahasia</label>
                @else<p class="mt-3 rounded-xl bg-ungu-lembut px-4 py-3 text-ungu-teks">{{ $jumlahRahasia }} pindaian surat Rahasia tidak disertakan</p>@endcan
            @endif
            <a @if ($jumlah) href="{{ route('ekspor.zip', $param + ($rahasia ? ['rahasia' => 1] : [])) }}" @else role="link" aria-disabled="true" @endif class="tombol tombol-kedua mt-5 {{ $jumlah ? '' : 'pointer-events-none opacity-55' }}"><x-lucide-download /> Unduh ZIP</a>
        </section>
        <section class="kartu muncul flex flex-col p-6" style="--i: 3">
            <x-lucide-book-open-text class="size-8 text-hijau-logo" stroke-width="1.6" />
            <h2 class="mt-3 text-base font-medium">Buku Agenda</h2>
            <p class="mt-1 flex-1 text-redup">PDF A4 mendatar dengan delapan kolom yang sama sebagai pengganti buku tulis</p>
            <a @if ($jumlah) href="{{ route('cetak.agenda', $param) }}" target="_blank" @else role="link" aria-disabled="true" @endif class="tombol tombol-kedua mt-5 {{ $jumlah ? '' : 'pointer-events-none opacity-55' }}"><x-lucide-printer /> Cetak Buku Agenda</a>
        </section>
    </div>

    <section class="kartu muncul mt-5 overflow-hidden" style="--i: 4">
        <div class="flex flex-wrap items-center justify-between gap-3 px-6 py-5">
            <h2 class="text-base font-medium">{{ number_format($jumlah, 0, ',', '.') }} surat masuk pada periode ini</h2>
            @if ($tanpaScan)<p class="text-merah-teks">{{ $tanpaScan }} surat belum ada pindaian</p>@endif
        </div>
        @if ($jumlah)
            <div class="bungkus-tabel"><table aria-label="Contoh isi rekap" class="tabel tabel-kartu lg:min-w-[860px]">
                <thead><tr>@foreach (\App\Services\Ekspor::KOLOM_MASUK as $k)<th scope="col">{{ $k }}</th>@endforeach</tr></thead>
                <tbody>@foreach ($contoh as $s)<tr wire:key="c{{ $s->id }}"><td data-l="Nomor urut" class="font-medium">{{ $s->nomor_urut }}</td><td class="k-judul">{{ $s->tampil('pengirim') }}</td><td data-l="Tanggal surat">{{ tgl($s->tanggal_surat) }}</td><td data-l="Nomor surat" class="nomor"><span class="lg:inline-block lg:min-w-36">{{ $s->tampil('nomor_surat') ?: '-' }}</span></td><td data-l="Perihal"><span class="line-clamp-2">{{ $s->tampil('perihal') }}</span></td><td data-l="Tanggal masuk">{{ tgl($s->tanggal_masuk) }}</td><td data-l="Disposisi">{{ $s->disposisi() ?: '-' }}</td><td data-l="Penerima">{{ $s->penerima ?: '-' }}</td></tr>@endforeach</tbody>
            </table></div>
            @if ($jumlah > 8)<p class="border-t border-garis px-6 py-3 text-redup">Menampilkan 8 baris pertama. Unduhan memuat semua baris.</p>@endif
        @else
            <x-kosong judul="Tidak ada surat masuk pada periode ini" ikon="search-x">Ubah tanggal atau unitnya<x-slot:aksi><button type="button" wire:click="periode('semua')" class="tombol tombol-kedua">Tampilkan Semua</button></x-slot:aksi></x-kosong>
        @endif
    </section>

    <div class="mt-5 grid {{ auth()->user()->admin() ? 'grid-cols-1 lg:grid-cols-2' : 'grid-cols-1' }} gap-5">
        <section class="kartu muncul flex flex-wrap items-center gap-3 p-6" style="--i: 5">
            <div class="w-full"><h2 class="text-base font-medium">Surat keluar</h2><p class="text-redup">{{ $jumlahKeluar }} surat keluar sesuai filter ini</p>
                @if ($jumlahKeluar)<ul class="mt-2 flex flex-wrap gap-x-4 gap-y-1">@foreach ($units as $u)@if ($n = $keluarPerUnit[$u->id] ?? 0)<li>{{ $u->singkat }} <b>{{ $n }}</b></li>@endif @endforeach @if ($n = $keluarPerUnit[''] ?? 0)<li class="text-redup">Tanpa unit <b>{{ $n }}</b></li>@endif</ul>@endif</div>
            <a href="{{ route('cetak.agenda-keluar', $param) }}" target="_blank" class="tombol tombol-kedua"><x-lucide-printer /> Cetak Agenda</a>
            <a href="{{ route('ekspor.keluar', $param) }}" class="tombol tombol-kedua"><x-lucide-download /> Unduh Excel</a>
        </section>
        @can('admin')
            <section class="kartu muncul flex flex-wrap items-center gap-5 p-6 sm:flex-nowrap" style="--i: 6">
                <div class="flex-1"><h2 class="text-base font-medium">Buku Excel lama</h2><p class="text-redup">Masukkan catatan lama. Isinya diperiksa terlebih dahulu sebelum disimpan.</p></div>
                <a href="{{ route('impor') }}" wire:navigate class="tombol tombol-kedua"><x-lucide-upload /> Impor Excel</a>
            </section>
        @endcan
    </div>
</div>
