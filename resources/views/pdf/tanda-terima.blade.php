<!DOCTYPE html><html lang="id"><head><meta charset="utf-8"><title>Tanda Terima</title>@include('pdf.gaya')<style>.kisi td { font-size: 9pt; height: 15mm; } .kisi th { font-size: 8.5pt; }</style></head><body>
@foreach ($perUnit as $daftar)
    <div @unless ($loop->last) style="page-break-after: always" @endunless>
        @include('pdf.kop')
        <h1>TANDA TERIMA SURAT</h1>
        <p style="margin:0 0 3mm">Kepada: <b>{{ $daftar->first()->unit->nama }}</b><br>Tanggal cetak: {{ now()->format('d/m/Y') }}, jumlah {{ $daftar->count() }} surat</p>
        <table class="kisi">
            <thead><tr><th style="width:8%">Nomor Urut</th><th style="width:17%">Pengirim</th><th style="width:17%">Nomor Surat</th><th style="width:24%">Perihal</th><th style="width:13%">Nama Penerima</th><th style="width:10%">Tanggal</th><th style="width:11%">Tanda Tangan</th></tr></thead>
            <tbody>@foreach ($daftar as $s)<tr><td class="tengah"><b>{{ $s->nomor_urut }}</b></td><td>{{ $s->tampil('pengirim') }}</td><td>{{ $s->tampil('nomor_surat') ?: '-' }}</td><td>{{ \Illuminate\Support\Str::limit($s->tampil('perihal'), 220) }}</td><td></td><td></td><td></td></tr>@endforeach</tbody>
        </table>
        <p style="font-size:9pt; margin-top:3mm">Setelah ditandatangani, mohon kembalikan lembar ini ke Bagian Umum.</p>
    </div>
@endforeach
</body></html>
