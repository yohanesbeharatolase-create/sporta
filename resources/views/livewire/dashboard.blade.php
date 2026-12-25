<div>
    @if ($peringatanBackup)
        <div class="mb-5 flex flex-wrap items-center gap-3 rounded-2xl border border-merah/40 bg-merah-muda px-5 py-4 text-merah-teks" role="alert">
            <x-lucide-triangle-alert class="size-5 shrink-0" />
            <p class="flex-1 font-medium">{{ $peringatanBackup }}</p>
            @can('admin')<a href="{{ route('pengaturan', ['tab' => 'backup']) }}" wire:navigate class="tombol tombol-bahaya-garis tombol-kecil">Buka Pencadangan</a>@else<span>Beri tahu Admin.</span>@endcan
        </div>
    @endif

    {{-- Di layar lebih lebar tombol ini ada di kepala halaman. --}}
    <button type="button" class="tombol tombol-utama mb-4 w-full sm:hidden" @click="$dispatch('buka-form-surat')"><x-lucide-plus /> Surat Masuk</button>

    <div class="grid grid-cols-2 gap-3 max-lg:*:last:col-span-2 lg:grid-cols-5 lg:gap-4">
        @foreach ($kartu as $i => [$label, $jumlah, $ikon, $url])
            <a href="{{ $url }}" wire:navigate class="kartu kartu-angka muncul group p-4 xl:p-5" style="--i: {{ $i }}">
                <span class="flex items-start justify-between">
                    <span class="text-4xl font-semibold tracking-tight tabular-nums" x-data="hitung({{ $jumlah }})" x-text="angka" wire:key="k{{ $i }}-{{ $jumlah }}">{{ $jumlah }}</span>
                    <span class="text-redup"><x-dynamic-component :component="'lucide-'.$ikon" class="size-5" /></span>
                </span>
                <span class="mt-3 block font-medium text-redup transition-colors duration-150 group-hover:text-hijau-tombol">{{ $label }}</span>
            </a>
        @endforeach
    </div>

    <div class="mt-5 grid grid-cols-1 gap-5 lg:grid-cols-2">
        <section class="kartu muncul overflow-hidden" style="--i: 5" aria-label="Tenggat">
            <div class="flex items-center justify-between gap-3 px-6 pb-3 pt-5"><h2 class="text-base font-medium">Tenggat{{ $jumlahTenggat ? " ($jumlahTenggat)" : '' }}</h2>@if ($jumlahTindak)<a href="{{ route('surat-masuk', ['status' => 'tindak']) }}" wire:navigate class="tautan">{{ $jumlahTindak }} menunggu tindak lanjut</a>@endif</div>
            @forelse ($tenggat as $s)
                <a wire:key="g{{ $s->id }}" href="{{ route('surat-masuk.detail', $s) }}" wire:navigate class="flex items-center gap-4 border-t border-garis/70 px-6 py-3 hover:bg-latar">
                    <span class="min-w-0 flex-1"><b class="block truncate">{{ $s->nomor_urut }}. {{ $s->tampil('pengirim') }}</b><span class="block truncate text-redup">{{ tgl($s->tenggat) }}{{ $s->unit ? ', '.$s->unit->singkat : '' }}</span></span>
                    <x-badge-tenggat :tanggal="$s->tenggat" />
                </a>
            @empty
                <p class="border-t border-garis/70 px-6 py-6 text-center text-redup">Tidak ada tenggat yang terlewat atau sudah dekat</p>
            @endforelse
        </section>
        <section class="kartu muncul overflow-hidden" style="--i: 5" aria-label="Undangan mendatang">
            <div class="flex items-center justify-between gap-3 px-6 pb-3 pt-5"><h2 class="text-base font-medium">Undangan mendatang</h2><a href="{{ route('undangan') }}" wire:navigate class="tautan">Lihat agenda</a></div>
            @forelse ($acara as $s)
                <a wire:key="c{{ $s->id }}" href="{{ route('surat-masuk.detail', $s) }}" wire:navigate class="flex items-center gap-4 border-t border-garis/70 px-6 py-3 hover:bg-latar">
                    <span class="min-w-0 flex-1"><b class="block truncate">{{ $s->tampil('perihal') }}</b><span class="block truncate text-redup">{{ tgl($s->acara_tanggal) }}{{ $s->acara_jam ? " pukul $s->acara_jam" : '' }}, {{ $s->tampil('acara_petugas') ?: 'belum ada yang ditugaskan' }}</span></span>
                    <span class="badge bg-hijau-muda text-hijau-teks">{{ \App\Services\HariKerja::sisa($s->acara_tanggal) }}</span>
                </a>
            @empty
                <p class="border-t border-garis/70 px-6 py-6 text-center text-redup">Belum ada acara mendatang</p>
            @endforelse
        </section>
    </div>

    <div class="mt-5 grid grid-cols-1 gap-5 lg:grid-cols-[minmax(0,1fr)_300px] min-[1600px]:grid-cols-[minmax(0,1fr)_380px]">
        <section class="kartu muncul overflow-hidden" style="--i: 5" aria-label="Ringkasan surat">
            <div class="flex flex-wrap items-center justify-between gap-3 px-6 pb-4 pt-5">
                <h2 class="text-base font-medium">Surat terbaru</h2>
                <x-pil label="Status surat" :pilihan="['' => 'Semua', 'dicatat' => 'Dicatat', 'naik' => 'Diajukan', 'turun' => 'Didisposisikan', 'selesai' => 'Selesai']" :aktif="$tab" model="tab" />
            </div>
            <x-kerangka-tabel wire:loading.delay wire:target="tab" />
            <div wire:loading.delay.remove wire:target="tab">
                @if ($terbaru->isEmpty())
                    <x-kosong judul="{{ $tab === '' ? 'Belum ada surat' : 'Tidak ada surat pada status ini' }}">{{ $tab === '' ? 'Surat yang dicatat akan tampil di sini.' : 'Pilih status lain untuk melihat suratnya.' }}
                        @if ($tab === '')<x-slot:aksi><button type="button" class="tombol tombol-utama" @click="$dispatch('buka-form-surat')"><x-lucide-plus /> Catat Surat Pertama</button></x-slot:aksi> @endif
                    </x-kosong>
                @else
                    <table aria-label="Surat terbaru" class="tabel">
                        <thead><tr><th scope="col">No.</th><th scope="col">Surat</th><th scope="col" class="max-[1279px]:hidden">Masuk</th><th scope="col" class="w-36 sm:w-44">Status</th></tr></thead>
                        <tbody>
                            @foreach ($terbaru as $s)
                                <tr wire:key="t{{ $s->id }}">
                                    <td class="font-medium">{{ $s->nomor_urut }}</td>
                                    <td class="w-full max-w-0"><a href="{{ route('surat-masuk.detail', $s) }}" wire:navigate class="block truncate font-medium hover:text-hijau-tombol">{{ $s->tampil('perihal') }}</a><span class="block truncate text-redup">{{ $s->tampil('pengirim') }}</span></td>
                                    <td class="whitespace-nowrap max-[1279px]:hidden">{{ tgl($s->tanggal_masuk) }}</td>
                                    <td><span class="mb-2 block"><x-badge-status :surat="$s" /></span><x-jejak :status="$s->status" /></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </div>
        </section>

        @php($total = array_sum(array_column($sifat, 'jumlah')))
        <section class="kartu muncul p-6" style="--i: 6">
            <h2 class="text-base font-medium">Sifat surat {{ $tahun }}</h2>
            @if ($total)
                <div class="relative mx-auto mt-5 size-48" wire:ignore wire:key="donat-{{ md5(json_encode($sifat)) }}" x-data="grafikDonat(@js($sifat))">
                    <canvas x-ref="kanvas" role="img" aria-label="Grafik sifat surat; angkanya ada pada daftar di bawahnya"></canvas>
                    <div class="pointer-events-none absolute inset-0 grid place-content-center text-center"><span class="text-3xl font-semibold tabular-nums">{{ number_format($total, 0, ',', '.') }}</span><span class="text-redup">surat masuk</span></div>
                </div>
            @else
                <p class="py-16 text-center text-redup">Belum ada surat tahun ini</p>
            @endif
            <ul class="mt-5 space-y-3">
                @foreach ($sifat as $x)
                    <li class="flex items-center gap-2"><span class="size-3 rounded-full" style="background: var(--color-grafik-{{ $x['kunci'] }})"></span>{{ $x['label'] }}<b class="ml-auto tabular-nums">{{ $x['jumlah'] }}</b></li>
                @endforeach
            </ul>
        </section>
    </div>

    <div class="mt-5 grid grid-cols-1 gap-5 lg:grid-cols-[minmax(0,1fr)_340px] min-[1600px]:grid-cols-[minmax(0,1fr)_420px]">
        <section class="kartu muncul flex min-w-0 flex-col overflow-hidden p-6" style="--i: 7">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 class="text-base font-medium">Surat masuk dan keluar {{ $tahun }}</h2>
                <p class="flex gap-4 text-redup"><span class="flex items-center gap-2"><i class="h-1 w-5 rounded-full bg-hijau-logo"></i>Masuk</span><span class="flex items-center gap-2"><i class="w-5 border-t-3 border-dashed border-emas-tua"></i>Keluar</span></p>
            </div>
            <div class="relative mt-5 min-h-80 flex-1" wire:ignore wire:key="garis-{{ md5(json_encode([$masuk, $keluar])) }}" x-data="grafikGaris(['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'], @js($masuk), @js($keluar))"><canvas x-ref="kanvas" class="absolute inset-0" role="img" aria-label="Grafik surat masuk dan keluar per bulan; angkanya ada pada tabel di bawahnya"></canvas></div>
            <details class="mt-4">
                <summary class="tautan w-max">Lihat angka</summary>
                <table aria-label="Surat masuk dan keluar per bulan" class="tabel mt-3">
                    <thead><tr><th scope="col">Bulan</th><th scope="col">Masuk</th><th scope="col">Keluar</th></tr></thead>
                    <tbody>@foreach (['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'] as $i => $bulan)<tr><th scope="row" class="bg-transparent!">{{ $bulan }}</th><td>{{ array_values($masuk)[$i] ?? 0 }}</td><td>{{ array_values($keluar)[$i] ?? 0 }}</td></tr>@endforeach</tbody>
                </table>
            </details>
        </section>
        <section class="kartu muncul overflow-hidden" style="--i: 8">
            <div class="flex items-center justify-between px-6 pb-3 pt-6"><h2 class="text-base font-medium">Perlu perhatian</h2>@if ($jumlahPerhatian)<span class="text-redup">{{ $jumlahPerhatian }} surat tertahan</span>@endif</div>
            @forelse ($perhatian as $s)
                @php($hari = \App\Services\HariKerja::lewat($s->langkah_terakhir_pada))
                <a wire:key="p{{ $s->id }}" href="{{ route('surat-masuk.detail', $s) }}" wire:navigate class="flex items-center gap-4 border-t border-garis/70 px-6 py-3 hover:bg-latar">
                    <span class="min-w-0 flex-1"><b class="block truncate">{{ $s->nomor_urut }}. {{ $s->tampil('pengirim') }}</b><span class="block truncate text-redup">{{ $s->menungguTandaTerima() ? 'Menunggu tanda terima' : $s->status->label() }}{{ $s->unit ? ', '.$s->unit->singkat : '' }}</span></span>
                    <span class="badge {{ \App\Services\HariKerja::merah($hari) ? 'bg-merah-lembut text-merah-teks' : 'bg-kuning-lembut text-kuning-teks' }}">{{ \App\Services\HariKerja::merah($hari) ? 'Terlambat' : 'Tertahan' }} {{ $hari }} hari</span>
                </a>
            @empty
                <x-kosong :judul="$tenggat->isEmpty() ? 'Tidak ada surat yang tertahan' : 'Tidak ada surat lain yang tertahan'" ikon="circle-check">{{ $tenggat->isEmpty() ? 'Tidak' : 'Di luar daftar Tenggat, tidak' }} ada surat yang belum diproses lebih dari {{ \App\Models\Pengaturan::ambil('batas_kuning') }} hari kerja.</x-kosong>
            @endforelse
        </section>
    </div>

    <section class="kartu muncul mt-5 p-6" style="--i: 9">
        <h2 class="text-base font-medium">Surat per unit {{ $tahun }}</h2>
        @php($maks = max(1, $unit->max('jumlah')))
        <div class="mt-4 grid grid-cols-1 gap-x-10 gap-y-4 sm:grid-cols-2">
            @foreach ($unit as $u)
                <a href="{{ route('surat-masuk', ['unit' => $u['id']]) }}" wire:navigate class="group block">
                    <span class="flex justify-between gap-4"><span class="truncate font-medium group-hover:text-hijau-tombol">{{ $u['nama'] }}</span><b class="tabular-nums">{{ $u['jumlah'] }}</b></span>
                    <span class="mt-2 block h-2 overflow-hidden rounded-full bg-abu-lembut"><span class="tumbuh block h-full origin-left rounded-full bg-hijau-logo" style="transform: scaleX({{ $u['jumlah'] / $maks }})"></span></span>
                </a>
            @endforeach
        </div>
    </section>

    <livewire:form-surat-masuk />
</div>
