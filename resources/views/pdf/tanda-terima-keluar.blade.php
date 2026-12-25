<!DOCTYPE html><html lang="id"><head><meta charset="utf-8"><title>Tanda Terima Surat Keluar</title>@include('pdf.gaya')<style>.kisi td { padding: 2mm; }</style></head><body>
@include('pdf.kop')
<h1>TANDA TERIMA SURAT KELUAR</h1>
<table class="kisi">
    @foreach (['Nomor urut' => $surat->nomor_urut.' / '.$surat->tahun, 'Nomor surat' => $surat->nomor_surat, 'Tanggal surat' => tgl($surat->tanggal_surat), 'Tujuan' => $surat->tujuan, 'Perihal' => $surat->perihal, 'Penandatangan' => $surat->penandatangan ?: '-'] as $l => $v)<tr><td style="width:22%">{{ $l }}</td><td style="width:78%"><b>{{ $v }}</b></td></tr>@endforeach
</table>
<table style="margin-top:12mm"><tr><td style="width:50%"></td><td class="tengah">Diterima tanggal: ........ / ........ / ................<br>Penerima,<div style="height:22mm"></div>(..............................................)<br>Nama jelas dan tanda tangan</td></tr></table>
</body></html>
