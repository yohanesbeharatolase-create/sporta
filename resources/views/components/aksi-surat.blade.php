@props(['s', 'kecil' => true])
{{-- Hanya langkah berikutnya yang sah --}}
@php($k = $kecil ? 'tombol-kecil lg:w-full' : '')
@php($kedua = $kecil ? 'tombol-teks' : 'tombol-kedua')
@php($utama = $kecil ? 'tombol-kedua' : 'tombol-utama')
{{-- Di tabel tombolnya berulang di setiap baris, jadi pembaca layar perlu tahu suratnya. --}}
@php($untuk = $kecil ? new \Illuminate\Support\HtmlString('<span class="sr-only"> surat nomor urut '.(int) $s->nomor_urut.'</span>') : '')
@switch($s->status->value)
    @case('dicatat')
        @if ($s->terlihat())<a href="{{ route('cetak.disposisi', $s) }}" target="_blank" class="tombol {{ $kedua }} {{ $k }} lg:order-1"><x-lucide-printer /> Cetak {{ $kecil ? '' : 'Lembar ' }}Disposisi{{ $untuk }}</a>@endif
        <button type="button" class="tombol {{ $utama }} {{ $k }}" @click="$dispatch('buka-konfirmasi', { aksi: 'naikkan', id: [{{ $s->id }}] })"><x-lucide-arrow-up-to-line /> Ajukan{{ $untuk }}</button>
        @break
    @case('naik')
        <button type="button" class="tombol {{ $utama }} {{ $k }}" @click="$dispatch('buka-form-hasil', { id: {{ $s->id }} })"><x-lucide-clipboard-check /> Catat Hasil{{ $untuk }}</button>
        @break
    @case('turun')
        @if ($s->diantar_pada)
            <button type="button" class="tombol {{ $utama }} {{ $k }}" @click="$dispatch('buka-form-penerima', { id: [{{ $s->id }}] })"><x-lucide-signature /> Catat Penerima{{ $untuk }}</button>
            @unless ($kecil)<button type="button" class="tombol tombol-kedua" wire:click="cetakTandaTerima([{{ $s->id }}])"><x-lucide-printer /> Cetak Ulang Tanda Terima</button>@endunless
        @else
            <button type="button" class="tombol {{ $utama }} {{ $k }}" wire:click="cetakTandaTerima([{{ $s->id }}])" wire:loading.attr="disabled"><x-lucide-printer /> Cetak Tanda Terima{{ $untuk }}</button>
            @unless ($kecil)<button type="button" class="tombol tombol-kedua" wire:click="tandaiDiantar([{{ $s->id }}])" wire:loading.attr="disabled"><x-lucide-check /> Tandai Diantar</button>@endunless
        @endif
        @break
    @default
        @if ($s->tindakTerbuka() && $kecil)<button type="button" class="tombol tombol-kedua {{ $k }}" @click="$dispatch('buka-form-tindak', { id: {{ $s->id }} })"><x-lucide-list-checks /> Tindak Lanjut{{ $untuk }}</button>@endif
        <a href="{{ route('surat-masuk.detail', $s) }}" wire:navigate @class(['tombol tombol-batal', $k, 'hidden' => ! $kecil])><x-lucide-eye /> Lihat Detail{{ $untuk }}</a>
@endswitch
