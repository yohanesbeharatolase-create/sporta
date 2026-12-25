<table class="kop"><tr>
    <td style="width:22mm"><img src="{{ $logo }}" style="{{ $ukuranLogo }}"></td>
    <td class="tengah">
        <div style="font-size:13pt">{{ $p['kop_pemerintah'] }}</div>
        <div style="font-size:16pt; font-weight:bold">{{ $p['kop_dinas'] }}</div>
        @if ($p['kop_alamat'])<div style="font-size:9pt">{{ $p['kop_alamat'] }}</div>@endif
        @if ($p['kop_telepon'] || $p['kop_email'])<div style="font-size:9pt">{{ implode('   ', array_filter([$p['kop_telepon'] ? 'Telepon: '.$p['kop_telepon'] : '', $p['kop_email'] ? 'Surel: '.$p['kop_email'] : ''])) }}</div>@endif
    </td>
    <td style="width:22mm"></td>
</tr></table>
<div class="garis-kop"></div>
