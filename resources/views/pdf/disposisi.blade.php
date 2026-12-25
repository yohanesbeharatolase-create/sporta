{{-- Bentuknya mengikuti lembar disposisi yang dipakai dinas. Indeks, tanggal penyelesaian, penerusan, dan instruksi ditulis tangan. --}}
@php
    $kota = trim(str_ireplace('PEMERINTAH', '', $p['kop_pemerintah']));
    $nomor = trim($surat->nomor_surat, " -\t");
    // Nomor panjang dipecah di garis miring, bukan di tengah kata, supaya hurufnya tetap besar.
    $baris = [''];
    foreach (preg_split('~(?<=/)~', $nomor) as $x) {
        $akhir = count($baris) - 1;
        mb_strlen($baris[$akhir].$x) > 14 && $baris[$akhir] !== '' ? $baris[] = $x : $baris[$akhir] .= $x;
    }
    $hurufNomor = count($baris) > 3 ? min($huruf, 7) : min($huruf, count($baris) > 1 ? 11 : 12);
@endphp
<!DOCTYPE html><html lang="id"><head><meta charset="utf-8"><title>Lembar Disposisi</title>@include('pdf.gaya')
<style>
    @page { margin: 16mm 14mm 10mm; }
    .judul { text-align: center; font-weight: bold; font-size: 20pt; line-height: 1.15; text-transform: uppercase; }
    .judul2 { text-align: center; font-weight: bold; font-size: 17pt; margin-top: 2.5mm; }
    .naskah { text-align: center; font-size: 14pt; margin: 1mm 0 1.5mm; }
    .ganda { border-top: 1pt solid #1F1A17; border-bottom: 1pt solid #1F1A17; height: 1.4mm; }
    .lembar { table-layout: fixed; }
    .lembar td { border-bottom: 1pt solid #1F1A17; border-left: 1pt solid #1F1A17; padding: 1.2mm 1.5mm; overflow-wrap: anywhere; }
    .lembar td.awal { border-left: 0; padding-left: 0; }
    .lembar tr.akhir td { border-bottom: 0; }
    .nama { font-size: 12pt; white-space: nowrap; }
    .nilai { font-size: {{ $huruf }}pt; margin-top: 3mm; }
</style></head><body>
<div class="judul">{{ $p['kop_dinas'] }}@if ($kota)<br>{{ $kota }}@endif</div>
<div class="judul2">LEMBAR DISPOSISI</div>
<div class="naskah">NASKAH: ..............................</div>
<div class="ganda"></div>
<table class="lembar">
    <tr>
        <td class="awal" style="width:40%; height:24mm"><div class="nama">INDEKS</div></td>
        <td class="tengah" style="width:18%"><div class="nama">KODE</div><div class="nilai" style="font-size:{{ $hurufNomor }}pt">@foreach ($baris as $x){{ $x }}@if (! $loop->last)<br>@endif @endforeach</div></td>
        <td class="tengah" style="width:18%"><div class="nama">NO. URUT</div><div class="nilai" style="font-size:16pt"><b>{{ $surat->nomor_urut }}</b></div></td>
        <td class="tengah" style="width:24%"><div class="nama" style="font-size:11pt">TGL. PENYELESAIAN</div></td>
    </tr>
    <tr><td class="awal tengah" colspan="4" style="height:36mm; padding:4mm 6mm"><div style="font-size:{{ $huruf + 1 }}pt">{{ $surat->perihal }}</div></td></tr>
    <tr>
        <td class="awal" style="height:29mm"><div class="nama">ASAL SURAT</div><div class="nilai">{{ $surat->pengirim }}</div></td>
        <td class="tengah"><div class="nama">TANGGAL</div><div class="nilai">{{ tgl($surat->tanggal_surat) }}</div></td>
        <td class="tengah"><div class="nama">NOMOR</div><div class="nilai" style="font-size:{{ $hurufNomor }}pt">@foreach ($baris as $x){{ $x }}@if (! $loop->last)<br>@endif @endforeach</div></td>
        <td class="tengah" style="padding:0"><div class="nama" style="padding:1.2mm 0; border-bottom:1pt solid #1F1A17">LAMPIRAN</div><div class="nama" style="padding-top:1mm">Terima Tgl.</div><div class="nilai">{{ tgl($surat->tanggal_masuk) }}</div></td>
    </tr>
</table>
<table class="lembar">
    <tr class="akhir">
        <td class="awal" style="width:50%; height:{{ $ruang }}mm"><div class="nama">DIAJUKAN / DITERUSKAN</div><div style="font-size:12pt; margin-top:2mm">YTH. BAPAK KADISPORA</div></td>
        <td style="padding-left:4mm"><div class="nama">INSTRUKSI / INFORMASI</div></td>
    </tr>
</table>
</body></html>
