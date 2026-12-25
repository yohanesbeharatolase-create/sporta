<div>
    <h2 class="sr-only">Log aktivitas</h2>
    <x-jumlah :data="$daftar" apa="kegiatan" />
    <div class="kartu muncul mb-5 p-5">
        <div class="saringan sm:grid-cols-2 xl:grid-cols-[1fr_1fr_auto_auto_auto]">
            <select wire:model.live="petugas" class="isian" aria-label="Petugas"><option value="">Semua petugas</option>@foreach ($akun as $u)<option value="{{ $u->id }}">{{ $u->nama }}</option>@endforeach</select>
            <select wire:model.live="jenis" class="isian" aria-label="Jenis kegiatan"><option value="">Semua kegiatan</option>@foreach (\App\Models\LogAktivitas::JENIS as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select>
            <x-saring-tanggal />
            @if ($saringan)<button type="button" wire:click="bersihkan" class="tombol tombol-batal max-sm:col-span-2"><x-lucide-rotate-ccw /> Hapus Filter</button>@endif
        </div>
    </div>
    <div class="kartu muncul overflow-hidden" style="--i: 1">
        <x-kerangka-tabel wire:loading.delay wire:target="petugas,jenis,dari,sampai,bersihkan,nextPage,previousPage" />
        <div wire:loading.delay.remove wire:target="petugas,jenis,dari,sampai,bersihkan,nextPage,previousPage">
            @if ($daftar->isEmpty())
                <x-kosong judul="Tidak ada kegiatan yang cocok" ikon="search-x">Ubah petugas, jenis kegiatan, atau tanggalnya</x-kosong>
            @else
                <div class="bungkus-tabel">
                    <table aria-label="Log aktivitas" class="tabel tabel-kartu lg:min-w-[860px]">
                        <thead><tr><th scope="col">Waktu</th><th scope="col" class="w-[16%]">Petugas</th><th scope="col" class="w-[20%]">Kegiatan</th><th scope="col" class="w-[52%]">Keterangan</th></tr></thead>
                        <tbody>
                            @foreach ($daftar as $r)
                                <tr wire:key="{{ $r->jenis }}{{ $r->id }}">
                                    <td class="k-nomor whitespace-nowrap">{{ tgl_jam($r->created_at) }}</td>
                                    <td data-l="Petugas" class="font-medium">{{ $r->petugas ?? '-' }}</td>
                                    <td class="k-judul font-medium">{{ \App\Models\LogAktivitas::AKSI[$r->aksi] ?? $r->aksi }}<span class="block text-sm font-normal text-redup">{{ \App\Models\LogAktivitas::JENIS[$r->jenis] }}</span></td>
                                    <td style="overflow-wrap: anywhere">
                                        @if ($r->surat_id)
                                            <a wire:navigate class="tautan" href="{{ $r->deleted_at ? route('pengaturan', ['tab' => 'terhapus', 'surat' => $r->jenis, 'cari' => $r->nomor_urut]) : route("surat-$r->jenis.detail", $r->surat_id) }}">Nomor urut {{ $r->nomor_urut }}/{{ $r->tahun }}</a>, {{ $r->pihak }}
                                        @endif
                                        @if ($r->keterangan)<span class="block">{{ teks_riwayat($r->keterangan) }}</span>@endif
                                        @if ($r->alasan)<span class="block text-merah-teks">Alasan: {{ $r->alasan }}</span>@endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <x-halaman :data="$daftar" apa="kegiatan" />
            @endif
        </div>
    </div>
</div>
