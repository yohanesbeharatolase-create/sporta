<!DOCTYPE html><html lang="id"><head><meta charset="utf-8"><title>Buku Agenda</title>@include('pdf.gaya')<style>@page { margin: 12mm 12mm 14mm; } .kisi td { font-size: 8.5pt; padding: 1.2mm 1.6mm; }</style></head><body>
@include('pdf.kop')
<h1 style="margin-bottom:1mm">BUKU AGENDA SURAT KELUAR</h1>
<p class="tengah" style="margin:0 0 3mm">{{ $periode }}, {{ $daftar->count() }} surat</p>
<table class="kisi">
    <thead><tr>@foreach (['Nomor Urut' => '6%', 'Nomor Surat' => '16%', 'Tanggal Surat' => '8%', 'Tujuan' => '16%', 'Perihal' => '25%', 'Unit Pembuat' => '8%', 'Tanggal Kirim' => '8%', 'Penerima' => '13%'] as $k => $w)<th style="width:{{ $w }}">{{ $k }}</th>@endforeach</tr></thead>
    <tbody>@forelse ($daftar as $s)<tr><td class="tengah">{{ $s->nomor_urut }}</td><td>{{ $s->nomor_surat }}</td><td>{{ tgl($s->tanggal_surat) }}</td><td>{{ $s->tampil('tujuan') }}</td><td>{{ $s->tampil('perihal') }}</td><td>{{ $s->unit?->singkat }}</td><td>{{ tgl($s->dikirim_pada, '') }}</td><td>{{ $s->tampil('penerima') }}</td></tr>@empty<tr><td colspan="8" class="tengah">Tidak ada surat pada periode ini.</td></tr>@endforelse</tbody>
</table>
</body></html>
