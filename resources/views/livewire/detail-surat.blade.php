<div>
    <a href="{{ route('surat-masuk') }}" wire:navigate class="kembali"><x-lucide-arrow-left class="size-4" /> Kembali ke daftar surat masuk</a>
    <div class="grid grid-cols-1 items-start gap-5 lg:grid-cols-[minmax(0,1fr)_minmax(0,1.15fr)]">
        {{-- Di layar sempit pembungkus ini lepas (contents), supaya garis waktu dan kotak Admin turun ke paling bawah. --}}
        <div class="contents lg:block lg:space-y-5">
            <x-pratinjau-scan :surat="$surat" :url="route('scan.masuk', [$surat->id, 'surat'])" :boleh="$boleh" />

            <section class="kartu muncul order-1 p-6" style="--i: 4">
                <h2 class="text-base font-medium">Garis waktu</h2>
                <ol class="mt-4">
                    @foreach ($surat->riwayat->reverse() as $r)
                        <li class="relative border-l-2 border-garis pb-5 pl-5 last:border-transparent last:pb-0">
                            <span class="absolute -left-[7px] top-1 size-3 rounded-full {{ $loop->first ? 'bg-emas' : 'bg-hijau-logo' }}"></span>
                            <p class="font-medium">{{ ['dicatat' => 'Dicatat', 'naik' => 'Diajukan', 'hasil' => 'Disposisi dicatat', 'diantar' => 'Diantar', 'diterima' => 'Diterima Bidang', 'scan' => 'Pindaian surat', 'batal' => 'Langkah dibatalkan', 'koreksi_hasil' => 'Hasil dikoreksi', 'koreksi_data' => 'Data dikoreksi', 'impor' => 'Diimpor', 'tindak' => 'Tindak lanjut selesai', 'buka_tindak' => 'Tindak lanjut dibuka kembali', 'acara' => 'Jadwal acara', 'arsip' => 'Lokasi arsip', 'hapus' => 'Surat dihapus', 'pulih' => 'Surat dipulihkan'][$r->aksi] ?? $r->aksi }}</p>
                            @if ($r->keterangan && $boleh)<p>{{ teks_riwayat($r->keterangan) }}</p>@endif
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
                        <button type="button" class="tombol tombol-bahaya-garis tombol-kecil" @click="$dispatch('buka-konfirmasi', { aksi: 'hapus', id: [{{ $surat->id }}] })"><x-lucide-trash-2 /> Hapus Surat</button>
                    </div>
                    <p class="mt-2 text-redup">Setiap koreksi wajib disertai alasan. Data lama tetap tersimpan.</p>
                    <div class="mt-4 flex flex-wrap gap-2">
                        <button type="button" class="tombol tombol-batal tombol-kecil" @click="$dispatch('buka-form-surat', { koreksi: {{ $surat->id }} })"><x-lucide-pencil /> Koreksi Data</button>
                        @if ($surat->hasil)<button type="button" class="tombol tombol-batal tombol-kecil" @click="$dispatch('buka-form-hasil', { id: {{ $surat->id }}, koreksi: true })"><x-lucide-pencil /> Koreksi Hasil</button>@endif
                        @if ($surat->status->value !== 'dicatat')<button type="button" class="tombol tombol-batal tombol-kecil" @click="$dispatch('buka-konfirmasi', { aksi: 'batal', id: [{{ $surat->id }}] })"><x-lucide-undo-2 /> Batalkan Langkah Terakhir</button>@endif
                        @if ($surat->ditindak_pada)<button type="button" class="tombol tombol-batal tombol-kecil" @click="$dispatch('buka-konfirmasi', { aksi: 'buka_tindak', id: [{{ $surat->id }}] })"><x-lucide-undo-2 /> Buka Kembali Tindak Lanjut</button>@endif
                    </div>
                </section>
            @endcan
        </div>

        <div class="space-y-5">
            <section class="kartu muncul p-6" style="--i: 1">
                <div class="flex flex-wrap items-center gap-2"><x-badge-status :surat="$surat" /><x-badge-sifat :sifat="$surat->sifat" />@if ($surat->menungguTandaTerima())<span class="badge bg-kuning-lembut text-kuning-teks">Menunggu tanda terima</span>@endif @if ($surat->impor)<span class="badge bg-abu-lembut text-abu-teks">Dari Excel lama</span>@endif</div>
                <h2 class="mt-3 text-lg font-medium leading-snug" style="overflow-wrap: anywhere">{{ $surat->tampil('perihal') }}</h2>
                {{-- Perjalanan kertasnya --}}
                @php($p = $surat->status->progres() / 25)
                <ol class="mt-6 grid grid-cols-4 text-center">
                    @foreach (['Umum', 'Pimpinan', $surat->unit?->singkat ?? ($surat->hasil ? 'Arsip' : 'Tujuan'), 'Selesai'] as $i => $henti)
                        <li class="relative" @if ($i + 1 === $p) aria-current="step" @endif>
                            @if ($i)<span class="absolute right-1/2 top-3 h-1 w-full -translate-y-1/2 origin-left {{ $i < $p ? "tumbuh" : "" }} {{ $i < $p ? 'bg-hijau-logo' : 'bg-garis' }}"></span>@endif
                            <span class="relative z-1 mx-auto grid size-6 place-items-center rounded-full border-4 border-putih {{ $i + 1 === $p && $p < 4 ? 'bg-emas text-tinta' : ($i < $p ? 'bg-hijau-logo text-putih' : 'bg-garis') }}">@if ($i + 1 < $p || $p === 4)<x-lucide-check class="size-3" stroke-width="4" />@endif</span>
                            <span class="mt-2 block font-medium {{ $i < $p ? '' : 'text-redup' }}">{{ $henti }}<span class="sr-only">, {{ $i + 1 < $p || $p === 4 ? 'sudah dilewati' : ($i + 1 === $p ? 'posisi sekarang' : 'belum') }}</span></span>
                        </li>
                    @endforeach
                </ol>
                @unless ($surat->status->selesai())<div class="mt-6 flex flex-wrap gap-2"><x-aksi-surat :s="$surat" :kecil="false" /></div>@endunless
            </section>

            @if ($surat->hasil)
                <section class="muncul kartu-hijau p-6" style="--i: 2">
                    <h2 class="text-base font-medium text-hijau-teks">Hasil disposisi</h2>
                    <p class="mt-1 text-base font-medium">{{ $surat->hasil === 'acc' ? 'Disetujui untuk '.($surat->unit?->nama ?? 'Arsip Umum') : 'Tidak disetujui, diarsipkan' }}</p>
                    <dl class="mt-3 grid grid-cols-[112px_minmax(0,1fr)] gap-x-4 sm:grid-cols-[130px_minmax(0,1fr)] gap-y-2">
                        <dt class="text-hijau-teks">Tanggal keputusan</dt><dd>{{ tgl($surat->tanggal_keputusan) }}</dd>
                        @if ($surat->instruksi)<dt class="text-hijau-teks">Instruksi</dt><dd>{{ implode('; ', $surat->instruksi) }}</dd>@endif
                        @if ($surat->catatan_disposisi && $boleh)<dt class="text-hijau-teks">Catatan</dt><dd class="whitespace-pre-line">{{ $surat->catatan_disposisi }}</dd>@endif
                        @if ($surat->tenggat)<dt class="text-hijau-teks">Tenggat</dt><dd class="font-medium">{{ tgl($surat->tenggat) }}</dd>@endif
                        @if ($surat->alasan_tolak && $boleh)<dt class="text-hijau-teks">Alasan</dt><dd class="whitespace-pre-line">{{ $surat->alasan_tolak }}</dd>@endif
                        @if ($surat->diantar_pada)<dt class="text-hijau-teks">Diantar</dt><dd>{{ tgl_jam($surat->diantar_pada) }}</dd>@endif
                        @if ($surat->penerima)<dt class="text-hijau-teks">Penerima</dt><dd><b>{{ $surat->penerima }}</b>{{ $surat->tanggal_diterima ? ', '.tgl($surat->tanggal_diterima) : '' }}</dd>@endif
                    </dl>
                    @if ($boleh && ($surat->scan_disposisi || $surat->scan_tanda_terima))
                        <p class="mt-4 flex flex-wrap gap-4">
                            @if ($surat->scan_disposisi)<a class="tautan" target="_blank" href="{{ route('scan.masuk', [$surat->id, 'disposisi']) }}">Pindaian lembar disposisi</a>@endif
                            @if ($surat->scan_tanda_terima)<a class="tautan" target="_blank" href="{{ route('scan.masuk', [$surat->id, 'tanda-terima']) }}">Pindaian tanda terima</a>@endif
                        </p>
                    @endif
                    @if ($boleh)<p class="mt-4"><a href="{{ route('cetak.disposisi', $surat) }}" target="_blank" class="tautan">Cetak ulang lembar disposisi</a></p>@endif
                </section>
            @endif

            @if ($surat->perlu_tindak || $surat->balasan->isNotEmpty() || $surat->status->selesai())
                <section class="kartu muncul p-6" style="--i: 2">
                    <div class="flex flex-wrap items-center gap-2"><h2 class="mr-auto text-base font-medium">Tindak lanjut</h2>
                        @if ($surat->tindakTerbuka())<span class="badge bg-kuning-lembut text-kuning-teks">Menunggu</span>@if ($surat->tenggat)<x-badge-tenggat :tanggal="$surat->tenggat" />@endif
                        @elseif ($surat->perlu_tindak)<span class="badge bg-hijau-muda text-hijau-teks">Selesai</span>@endif
                    </div>
                    @if ($surat->ditindak_pada)<p class="mt-2 whitespace-pre-line">{{ tgl($surat->ditindak_pada) }}: {{ $surat->tampil('tindak_catatan') }}</p>@endif
                    @foreach ($surat->balasan as $b)<p class="mt-2">Dibalas dengan <a href="{{ route('surat-keluar.detail', $b) }}" wire:navigate class="tautan">{{ $b->nomor_surat }}</a>, {{ tgl($b->tanggal_surat) }}</p>@endforeach
                    <div class="mt-4 flex flex-wrap gap-2">
                        @if ($surat->tindakTerbuka())<button type="button" class="tombol {{ $surat->status->selesai() ? 'tombol-utama' : 'tombol-kedua' }} tombol-kecil" @click="$dispatch('buka-form-tindak', { id: {{ $surat->id }} })"><x-lucide-list-checks /> Catat Selesai</button>@endif
                        <a href="{{ route('surat-keluar', ['balas' => $surat->id]) }}" wire:navigate class="tombol tombol-kedua tombol-kecil"><x-lucide-reply /> Buat Balasan</a>
                    </div>
                </section>
            @endif

            @if ($boleh)
                <section class="kartu muncul p-6" style="--i: 3">
                    <div class="flex items-center justify-between gap-3">
                        <h2 class="text-base font-medium">Jadwal acara</h2>
                        <button type="button" class="tombol tombol-batal tombol-kecil" @click="$dispatch('buka-form-acara', { id: {{ $surat->id }} })"><x-lucide-calendar-clock /> {{ $surat->acara_tanggal ? 'Ubah' : 'Isi Jadwal' }}</button>
                    </div>
                    @if ($surat->acara_tanggal)
                        <dl class="mt-3 grid grid-cols-[112px_minmax(0,1fr)] gap-x-4 sm:grid-cols-[130px_minmax(0,1fr)] gap-y-3">
                            <dt class="text-redup">Waktu</dt><dd class="font-medium">{{ tgl($surat->acara_tanggal) }}{{ $surat->acara_jam ? " pukul $surat->acara_jam" : '' }}</dd>
                            <dt class="text-redup">Tempat</dt><dd>{{ $surat->acara_tempat ?: '-' }}</dd>
                            <dt class="text-redup">Dihadiri oleh</dt><dd>{{ $surat->acara_petugas ?: 'Belum ditentukan' }}</dd>
                        </dl>
                    @else<p class="mt-2 text-redup">Isi jika surat ini berupa undangan</p>@endif
                </section>
            @endif

            <section class="kartu muncul p-6" style="--i: 3">
                <h2 class="text-base font-medium">Data surat</h2>
                <dl class="mt-3 grid grid-cols-[112px_minmax(0,1fr)] gap-x-4 sm:grid-cols-[130px_minmax(0,1fr)] gap-y-3">
                    <dt class="text-redup">Pengirim</dt><dd class="font-medium">{{ $surat->tampil('pengirim') }}</dd>
                    <dt class="text-redup">Nomor surat</dt><dd class="nomor">{{ $surat->tampil('nomor_surat') ?: '-' }}</dd>
                    <dt class="text-redup">Tanggal surat</dt><dd>{{ tgl($surat->tanggal_surat) }}</dd>
                    <dt class="text-redup">Tanggal masuk</dt><dd>{{ tgl($surat->tanggal_masuk) }}</dd>
                    <dt class="text-redup">Catatan</dt><dd class="whitespace-pre-line">{{ $surat->tampil('catatan') ?: '-' }}</dd>
                    <dt class="text-redup">Lampiran</dt><dd>{{ $surat->lampiran ?: '-' }}</dd>
                    <dt class="text-redup">Tembusan</dt><dd class="whitespace-pre-line">{{ $surat->tampil('tembusan') ?: '-' }}</dd>
                    <dt class="text-redup">Dicatat oleh</dt><dd>{{ $surat->petugas->nama }}</dd>
                </dl>
                @if ($boleh && ! $surat->hasil && $surat->status->value !== 'dicatat')<p class="mt-4"><a href="{{ route('cetak.disposisi', $surat) }}" target="_blank" class="tautan">Cetak ulang lembar disposisi</a></p>@endif
            </section>

            <x-kartu-arsip :surat="$surat" />
        </div>
    </div>
    <livewire:form-surat-masuk />
    <x-form-surat />
</div>
