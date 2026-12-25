<div>
    <a href="{{ route('surat-keluar') }}" wire:navigate class="kembali"><x-lucide-arrow-left class="size-4" /> Kembali ke daftar surat keluar</a>
    <div class="grid grid-cols-1 items-start gap-5 lg:grid-cols-[minmax(0,1fr)_minmax(0,1.15fr)]">
        {{-- Di layar sempit pembungkus ini lepas (contents), supaya garis waktu dan kotak Admin turun ke paling bawah. --}}
        <div class="contents lg:block lg:space-y-5">
            <x-pratinjau-scan :surat="$surat" :url="route('scan.keluar', $surat->id)" :boleh="$boleh" keluar />

            <section class="kartu muncul order-1 p-6" style="--i: 4">
                <h2 class="text-base font-medium">Garis waktu</h2>
                <ol class="mt-4">
                    @foreach ($surat->riwayat->reverse() as $r)
                        <li class="relative border-l-2 border-garis pb-5 pl-5 last:border-transparent last:pb-0">
                            <span class="absolute -left-[7px] top-1 size-3 rounded-full {{ $loop->first ? 'bg-emas' : 'bg-hijau-logo' }}"></span>
                            <p class="font-medium">{{ ['dicatat' => 'Dicatat', 'scan' => 'Pindaian surat', 'dikirim' => 'Dikirim', 'diterima' => 'Diterima', 'arsip' => 'Lokasi arsip', 'koreksi' => 'Data dikoreksi', 'batal' => 'Langkah dibatalkan', 'hapus' => 'Surat dihapus', 'pulih' => 'Surat dipulihkan'][$r->aksi] ?? $r->aksi }}</p>
                            @if ($r->keterangan && $boleh)<p>{{ $r->keterangan }}</p>@endif
                            @if ($r->alasan && $boleh)<p class="text-merah-teks">Alasan: {{ $r->alasan }}</p>@endif
                            <p class="text-redup">{{ $r->petugas->nama }}, {{ tgl_jam($r->created_at) }}</p>
                        </li>
                    @endforeach
                </ol>
            </section>

            @can('admin')
                <section class="kartu muncul order-2 p-6" style="--i: 5">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <h2 class="text-base font-medium">Khusus Admin</h2>
                        <button type="button" class="tombol tombol-bahaya-garis tombol-kecil" @click="$dispatch('buka-konfirmasi', { aksi: 'hapus_keluar', id: [{{ $surat->id }}] })"><x-lucide-trash-2 /> Hapus Surat</button>
                    </div>
                    <p class="mt-2 text-redup">Setiap koreksi wajib disertai alasan. Data lama tetap tersimpan.</p>
                    <div class="mt-4 flex flex-wrap gap-2">
                        <button type="button" class="tombol tombol-batal tombol-kecil" @click="$dispatch('buka-form-keluar', { koreksi: {{ $surat->id }} })"><x-lucide-pencil /> Koreksi Data</button>
                        @if ($surat->dikirim_pada)<button type="button" class="tombol tombol-batal tombol-kecil" @click="$dispatch('buka-konfirmasi', { aksi: 'batal_kirim', id: [{{ $surat->id }}] })"><x-lucide-undo-2 /> Batalkan Langkah Terakhir</button>@endif
                    </div>
                </section>
            @endcan
        </div>

        <div class="space-y-5">
            <section class="kartu muncul p-6" style="--i: 1">
                <div class="flex flex-wrap items-center gap-2"><x-badge-kirim :surat="$surat" /><x-badge-sifat :sifat="$surat->sifat" /></div>
                <h2 class="mt-3 text-lg font-medium leading-snug" style="overflow-wrap: anywhere">{{ $surat->tampil('perihal') }}</h2>
                @if ($surat->dikirim_pada)
                    <dl class="mt-4 grid grid-cols-[112px_minmax(0,1fr)] gap-x-4 sm:grid-cols-[130px_minmax(0,1fr)] gap-y-2">
                        <dt class="text-redup">Dikirim</dt><dd>{{ tgl($surat->dikirim_pada) }}, {{ $surat->cara_kirim }}</dd>
                        @if ($surat->tanggal_diterima)<dt class="text-redup">Penerima</dt><dd><b>{{ $surat->tampil('penerima') }}</b>, {{ tgl($surat->tanggal_diterima) }}</dd>@endif
                    </dl>
                    @if ($boleh && $surat->scan_tanda_terima)<p class="mt-3"><a class="tautan" target="_blank" href="{{ route('scan.keluar', [$surat->id, 'tanda-terima']) }}">Pindaian tanda terima</a></p>@endif
                @endif
                <div class="mt-5 flex flex-wrap gap-2">
                    @if (! $surat->tanggal_diterima)<button type="button" class="tombol tombol-utama" @click="$dispatch('buka-form-kirim', { id: {{ $surat->id }} })">@if ($surat->dikirim_pada)<x-lucide-signature /> Catat Penerima @else<x-lucide-truck /> Tandai Dikirim @endif</button>@endif
                    @if ($boleh)<a href="{{ route('cetak.tanda-terima-keluar', $surat) }}" target="_blank" class="tombol tombol-kedua"><x-lucide-printer /> Cetak Tanda Terima</a>@endif
                </div>
            </section>

            <section class="kartu muncul p-6" style="--i: 2">
                <h2 class="text-base font-medium">Data surat</h2>
                <dl class="mt-3 grid grid-cols-[112px_minmax(0,1fr)] gap-x-4 sm:grid-cols-[130px_minmax(0,1fr)] gap-y-3">
                    <dt class="text-redup">Nomor surat</dt><dd class="nomor">{{ $surat->nomor_surat }}</dd>
                    <dt class="text-redup">Tanggal surat</dt><dd>{{ tgl($surat->tanggal_surat) }}</dd>
                    <dt class="text-redup">Tujuan</dt><dd class="font-medium">{{ $surat->tampil('tujuan') }}</dd>
                    <dt class="text-redup">Unit pembuat</dt><dd>{{ $surat->unit?->nama ?? '-' }}</dd>
                    <dt class="text-redup">Penandatangan</dt><dd>{{ $surat->penandatangan ?: '-' }}</dd>
                    <dt class="text-redup">Lampiran</dt><dd>{{ $surat->lampiran ?: '-' }}</dd>
                    <dt class="text-redup">Tembusan</dt><dd class="whitespace-pre-line">{{ $surat->tampil('tembusan') ?: '-' }}</dd>
                    <dt class="text-redup">Membalas</dt><dd>@if ($surat->membalas)<a href="{{ route('surat-masuk.detail', $surat->membalas) }}" wire:navigate class="tautan">Surat masuk {{ $surat->membalas->nomor_urut }}/{{ $surat->membalas->tahun }}</a>, {{ $surat->membalas->tampil('pengirim') }}@else - @endif</dd>
                    <dt class="text-redup">Dicatat oleh</dt><dd>{{ $surat->petugas->nama }}</dd>
                </dl>
            </section>

            <x-kartu-arsip :surat="$surat" keluar />
        </div>
    </div>
    <x-form-surat-keluar />
</div>
