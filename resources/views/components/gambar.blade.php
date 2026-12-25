@props(['nama'])
{{-- Gambar bergerak di beranda. Geraknya ada di beranda.css, mulai saat diberi kelas "hidup" oleh beranda.js. --}}
@php($tegak = in_array($nama, ['bendera', 'bola', 'podium', 'stadion', 'koin', 'papan', 'amplop', 'surat']))
<svg aria-hidden="true" focusable="false" viewBox="0 0 {{ $tegak ? '300 400' : '400 300' }}" preserveAspectRatio="xMidYMid slice" {{ $attributes->merge(['class' => "gambar g-$nama"]) }}>
@switch($nama)
    {{-- ---------- Kartu bidang ---------- --}}
    @case('bendera')
        <path fill="#a9d6ea" d="M0 0h300v400H0z"/><circle class="matahari" cx="222" cy="196" r="44" fill="#fdf6b8"/>
        <path class="awan" fill="#fff" fill-opacity=".85" d="M28 92c4-16 26-18 33-6 10-8 27-2 26 10 12 0 14 14 3 16H30c-15 0-15-18-2-20z"/>
        <path fill="#a9cbd0" d="M0 262c30-44 58-62 86-30 26-40 62-46 92-4 30-26 70-28 122 26v146H0z"/><path fill="#6fa98d" d="M0 300c44-34 92-30 138-6 50-26 106-26 162 2v104H0z"/><path fill="#2f8a43" d="M0 330c90-22 200-22 300 0v70H0z"/><path fill="#176b37" d="M0 366c100-16 200-16 300 0v34H0z"/>
        <path fill="#fff" d="M112 96h7v250h-7z"/><circle cx="115.5" cy="92" r="7" fill="#f8c300"/>
        <g class="kibar"><path fill="#da251d" d="M119 104c28-12 50 12 92 0v34c-42 12-64-12-92 0z"/><path fill="#fff" d="M119 138c28-12 50 12 92 0v34c-42 12-64-12-92 0z"/></g>
        @break
    @case('bola')
        <path fill="#bfe3f0" d="M0 0h300v400H0z"/><path fill="#f7f8cf" d="M0 120h300v90H0z"/><path fill="#8fbfb1" d="M0 206c50-30 86-26 130-4 52-34 110-30 170 0v40H0z"/><path fill="#3f7a52" d="M0 218h300v20H0z"/>
        <path fill="#4fa64c" d="M0 232h300v168H0z"/><path fill="#2f8a43" d="M0 262h300v34H0zM0 340h300v60H0z"/>
        <path fill="none" stroke="#fff" stroke-width="5" d="M70 236v-74h160v74"/><path fill="none" stroke="#fff" stroke-opacity=".55" d="M90 163v72M110 163v72M130 163v72M150 163v72M170 163v72M190 163v72M210 163v72M72 180h156M72 198h156M72 216h156"/>
        <path fill="none" stroke="#fff" stroke-width="4" d="M20 296h260M40 400l-40-20M20 296l-30 40M280 296l30 40"/>
        <ellipse class="bayang" cx="150" cy="348" rx="34" ry="8" fill="#0d4a26" fill-opacity=".45"/>
        <g class="pantul"><circle cx="150" cy="312" r="34" fill="#fff"/><path fill="#1f3a2b" d="m150 296 15 11-6 18h-18l-6-18zM121 296l9-10 10 1-3 10-10 6zM179 296l-9-10-10 1 3 10 10 6zM126 336l-2-12 9 2 5 9-5 6zM174 336l2-12-9 2-5 9 5 6z"/></g>
        @break
    @case('podium')
        <path fill="#064e2a" d="M0 0h300v400H0z"/><g class="sorot" fill="#fdf6b8" fill-opacity=".14"><path d="M40-20 210 400H60z"/><path d="M260-20 90 400h150z"/></g>
        <path fill="#0d6b3a" d="M0 344h300v56H0z"/>
        <g class="tumbuhnaik"><path fill="#e3f4ea" d="M34 276h76v90H34z"/><path fill="#c6e3d2" d="M34 276h76v12H34z"/></g><g class="tumbuhnaik t2"><path fill="#e3f4ea" d="M190 296h76v70h-76z"/><path fill="#c6e3d2" d="M190 296h76v12h-76z"/></g><g class="tumbuhnaik t3"><path fill="#fff" d="M110 234h80v132h-80z"/><path fill="#f8c300" d="M110 234h80v14h-80z"/></g>
        <g class="huruf" font-size="34" font-weight="600" text-anchor="middle" fill="#064e2a"><text x="150" y="312">1</text><text x="72" y="336">2</text><text x="228" y="346">3</text></g>
        <g class="medali"><path fill="#da251d" d="m122 40 28 74 12-30-18-50z"/><path fill="#fff" d="m178 40-28 74-12-30 18-50z"/><circle cx="150" cy="146" r="40" fill="#f8c300"/><circle cx="150" cy="146" r="30" fill="none" stroke="#a37b00" stroke-width="3"/><path fill="#a37b00" d="m150 124 6.5 14 15 2-11 10.5 3 15-13.5-7.5-13.5 7.5 3-15-11-10.5 15-2z"/></g>
        @break
    @case('stadion')
        <path fill="#0b3f4d" d="M0 0h300v400H0z"/><path fill="#14606b" d="M0 120c60-30 100-10 150-26 60-18 110 0 150 20v110H0z"/>
        <g stroke="#dbe9e2" stroke-width="5"><path d="M44 250V104M256 250V104"/></g><g class="lampu"><path fill="#fdf6b8" fill-opacity=".22" d="M20 100h48l90 220H70zM232 100h48l-50 220h-88z"/><path fill="#fdf6b8" d="M22 82h44v24H22zM234 82h44v24h-44z"/></g>
        <ellipse cx="150" cy="292" rx="146" ry="84" fill="#dbe9e2"/><ellipse cx="150" cy="288" rx="130" ry="70" fill="#8fbfb1"/><g fill="none" stroke="#fff" stroke-width="3" stroke-dasharray="3 7"><ellipse cx="150" cy="288" rx="123" ry="64"/><ellipse cx="150" cy="288" rx="112" ry="56"/></g>
        <ellipse cx="150" cy="288" rx="100" ry="47" fill="#c8553d"/><ellipse class="gambar-garis" pathLength="1" cx="150" cy="288" rx="92" ry="41" fill="none" stroke="#fff" stroke-width="2"/><ellipse cx="150" cy="288" rx="80" ry="33" fill="#2f8a43"/><path class="gambar-garis" pathLength="1" fill="none" stroke="#fff" stroke-width="2" d="M96 268h108v40H96zM150 268v40M150 279a9 9 0 1 0 .1 0"/>
        <path fill="#0d4a26" d="M0 376c100-14 200-14 300 0v24H0z"/>
        @break
    @case('koin')
        <path fill="#fdf0bf" d="M0 0h300v400H0z"/><path fill="#f8c300" fill-opacity=".4" d="M0 250c80-40 210-40 300 0v150H0z"/>
        <g class="naikpelan"><rect x="62" y="70" width="176" height="214" rx="12" fill="#fff"/><path fill="#007a35" d="M74 70h152a12 12 0 0 1 12 12v24H62V82a12 12 0 0 1 12-12z"/><g stroke="#cddbd3" stroke-width="6" stroke-linecap="round"><path d="M82 134h64M82 164h48M82 194h70M82 224h54M82 254h40"/></g><g class="angka-baris" stroke="#00923f" stroke-width="6" stroke-linecap="round"><path d="M186 134h32"/><path d="M194 164h24"/><path d="M178 194h40"/><path d="M190 224h28"/></g></g>
        @foreach ([0, 1, 2, 3, 4] as $i)<g class="koin" style="--k:{{ $i }}"><ellipse cx="214" cy="{{ 344 - $i * 17 }}" rx="44" ry="14" fill="#a37b00"/><ellipse cx="214" cy="{{ 338 - $i * 17 }}" rx="44" ry="14" fill="#f8c300"/><ellipse cx="214" cy="{{ 338 - $i * 17 }}" rx="30" ry="8" fill="none" stroke="#a37b00" stroke-width="2"/></g>@endforeach
        @foreach ([0, 1] as $i)<g class="koin" style="--k:{{ $i + 5 }}"><ellipse cx="112" cy="{{ 354 - $i * 17 }}" rx="44" ry="14" fill="#a37b00"/><ellipse cx="112" cy="{{ 348 - $i * 17 }}" rx="44" ry="14" fill="#f8c300"/><ellipse cx="112" cy="{{ 348 - $i * 17 }}" rx="30" ry="8" fill="none" stroke="#a37b00" stroke-width="2"/></g>@endforeach
        @break
    @case('papan')
        <path fill="#cfe6ee" d="M0 0h300v400H0z"/><path fill="#8fbfb1" d="M0 316c90-26 200-26 300 0v84H0z"/><path stroke="#5b7a6a" stroke-width="8" stroke-linecap="round" d="M92 290 66 376M208 290l26 86"/>
        <rect x="34" y="86" width="232" height="212" rx="14" fill="#fff"/><path fill="#064e2a" d="M48 86h204a14 14 0 0 1 14 14v22H34v-22a14 14 0 0 1 14-14z"/><g stroke="#e3ebe6" stroke-width="2"><path d="M92 122v176M150 122v176M208 122v176"/></g>
        <g class="batang"><rect x="48" y="142" width="88" height="20" rx="10" fill="#00923f"/><rect x="96" y="176" width="104" height="20" rx="10" fill="#f8c300"/><rect x="150" y="210" width="72" height="20" rx="10" fill="#4b9cc4"/><rect x="70" y="244" width="176" height="20" rx="10" fill="#da251d"/></g>
        <g class="penanda"><path stroke="#1f1a17" stroke-width="3" d="M178 116v176"/><circle cx="178" cy="114" r="8" fill="#1f1a17"/></g>
        @break
    @case('amplop')
        <path fill="#bfe3f0" d="M0 0h300v400H0z"/><path fill="#8fbfb1" d="M0 268c60-44 110-34 160-8 50-26 90-22 140 8v132H0z"/><path fill="#2f8a43" d="M0 320c90-24 200-24 300 0v80H0z"/>
        <g class="melayang"><rect x="68" y="136" width="164" height="112" rx="14" fill="#fff"/><path fill="none" stroke="#f8c300" stroke-width="9" stroke-linecap="round" stroke-linejoin="round" d="m82 154 68 50 68-50"/></g>
        @break

    {{-- ---------- Hero ---------- --}}
    @case('surat')
        <g class="kertas"><rect x="48" y="62" width="204" height="276" rx="10" fill="#0d4a26" fill-opacity=".22" transform="translate(6 12)"/><rect x="48" y="62" width="204" height="276" rx="10" fill="#fff"/>
            <rect x="68" y="84" width="34" height="24" rx="5" fill="#007a35"/><path fill="none" stroke="#f8c300" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" d="m73 89 12 9 12-9"/><path stroke="#1f3a2b" stroke-width="6" stroke-linecap="round" d="M116 90h96"/><path stroke="#a9bab0" stroke-width="4" stroke-linecap="round" d="M116 103h64"/><path stroke="#1f3a2b" stroke-width="2" d="M68 124h164"/>
            <g class="tulis" stroke="#c9d6ce" stroke-width="6" stroke-linecap="round" fill="none"><path pathLength="1" d="M68 148h70"/><path pathLength="1" d="M68 166h104"/><path pathLength="1" d="M68 198h164"/><path pathLength="1" d="M68 216h156"/><path pathLength="1" d="M68 234h164"/><path pathLength="1" d="M68 252h92"/></g>
            <g class="cap"><rect x="138" y="262" width="100" height="54" rx="8" fill="#fff" fill-opacity=".9" stroke="#007a35" stroke-width="4"/><text class="huruf" x="188" y="281" font-size="12" font-weight="500" fill="#007a35" text-anchor="middle">Nomor urut</text><text class="huruf" x="188" y="306" font-size="24" font-weight="600" fill="#007a35" text-anchor="middle">26</text></g></g>
        @break
    @case('disposisi')
        <path fill="#f8c300" d="M0 0h400v300H0z"/><circle cx="330" cy="40" r="120" fill="#fbd64a"/>
        <g class="naikpelan"><rect x="98" y="34" width="204" height="250" rx="10" fill="#8a6d00" fill-opacity=".25" transform="translate(5 9)"/><rect x="98" y="34" width="204" height="250" rx="10" fill="#fff"/><text class="huruf" x="200" y="66" font-size="16" font-weight="600" fill="#1f1a17" text-anchor="middle">Lembar disposisi</text><path stroke="#1f1a17" stroke-width="2" d="M118 80h164"/>
            @foreach ([100, 142, 184, 226] as $i => $y)<rect x="120" y="{{ $y }}" width="26" height="26" rx="6" fill="{{ $i === 2 ? '#fff' : '#e3f4ea' }}" stroke="#708a7c" stroke-width="2.5"/><path stroke="{{ $i === 2 ? '#dfe7e2' : '#9db3a6' }}" stroke-width="7" stroke-linecap="round" d="M162 {{ $y + 13 }}h{{ [96, 70, 88, 58][$i] }}"/>@if ($i !== 2)<path class="centangan" style="--k:{{ $i }}" pathLength="1" fill="none" stroke="#007a35" stroke-width="6" stroke-linecap="round" stroke-linejoin="round" d="m125 {{ $y + 13 }} 7 8 16-22"/>@endif @endforeach</g>
        @break

    {{-- ---------- Panduan dan perjalanan ---------- --}}
    @case('ttd')
        <path fill="#007a35" d="M0 0h400v300H0z"/><path fill="#00923f" d="M0 210c120-50 260-50 400 0v90H0z"/>
        <g class="naikpelan"><rect x="82" y="44" width="236" height="214" rx="10" fill="#03311b" fill-opacity=".3" transform="translate(5 9)"/><rect x="82" y="44" width="236" height="214" rx="10" fill="#fff"/><text class="huruf" x="104" y="78" font-size="17" font-weight="600" fill="#1f1a17">Tanda terima</text><g stroke="#c9d6ce" stroke-width="6" stroke-linecap="round"><path d="M104 102h150M104 120h118"/></g><text class="huruf" x="104" y="156" font-size="12" fill="#55635a">Yang menerima</text><path stroke="#708a7c" stroke-width="2" stroke-dasharray="4 5" d="M104 224h190"/>
            <path class="coretan" pathLength="1" fill="none" stroke="#164f8c" stroke-width="4.5" stroke-linecap="round" stroke-linejoin="round" d="M116 208c10-34 24-46 28-36 5 12-18 40-10 42 10 2 20-34 28-32 7 2-8 28 2 28s14-24 22-22c6 2-4 20 5 20 12 0 18-34 28-40-4 18-10 38-2 40 10 0 20-14 46-22"/></g>
        <g class="pena"><path fill="#1f1a17" d="m0 0 6-16 34-52 12 8-34 52z"/><path fill="#f8c300" d="m34-60 8-12 12 8-8 12z"/></g>
        @break
    @case('scan')
        <path fill="#cfe6ee" d="M0 0h400v300H0z"/><path fill="#a9cbd0" d="M0 236c110-40 280-40 400 0v64H0z"/>
        <rect x="88" y="34" width="150" height="206" rx="9" fill="#fff"/><path stroke="#1f3a2b" stroke-width="6" stroke-linecap="round" d="M108 62h84"/><g stroke="#c9d6ce" stroke-width="6" stroke-linecap="round"><path d="M108 88h60M108 106h92M108 136h110M108 154h104M108 172h110M108 190h66"/></g>
        <g class="sinar"><path fill="#00923f" fill-opacity=".16" d="M88-6h150v40H88z"/><path stroke="#00923f" stroke-width="4" stroke-linecap="round" d="M78 34h170"/></g>
        @foreach (['Pengirim', 'Nomor', 'Tanggal', 'Perihal'] as $i => $t)<g class="terbaca" style="--k:{{ $i }}"><rect x="216" y="{{ 64 + $i * 42 }}" width="112" height="32" rx="9" fill="#fff" stroke="#00923f" stroke-width="2"/><path fill="none" stroke="#00923f" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round" d="m228 {{ 80 + $i * 42 }} 5 5 9-10"/><text class="huruf" x="250" y="{{ 85 + $i * 42 }}" font-size="14" font-weight="500" fill="#0a5a2e">{{ $t }}</text></g>@endforeach
        <path fill="#5b7a6a" d="M62 246h204a8 8 0 0 1 8 8v14H54v-14a8 8 0 0 1 8-8z"/>
        @break
    @case('tangga')
        <path fill="#e3f4ea" d="M0 0h400v300H0z"/><path fill="#bfe0cc" d="M262 0h138v110H262z"/><path fill="#0d6b3a" d="M0 262h114v-38h50v-38h50v-38h50v-38h136v190H0z"/><path fill="#00923f" d="M0 262h114v7H0zM114 224h50v7h-50zM164 186h50v7h-50zM214 148h50v7h-50zM264 110h136v7H264z"/>
        <rect x="292" y="26" width="58" height="84" rx="4" fill="#064e2a"/><rect x="298" y="32" width="46" height="78" fill="#0d6b3a"/><circle cx="336" cy="74" r="3.5" fill="#f8c300"/><text class="huruf" x="230" y="46" font-size="17" font-weight="600" fill="#064e2a" text-anchor="middle">Pimpinan</text>
        <g class="lompat"><rect x="236" y="70" width="60" height="42" rx="6" fill="#fff" stroke="#064e2a" stroke-width="2.5"/><path fill="none" stroke="#f8c300" stroke-width="5" stroke-linecap="round" stroke-linejoin="round" d="m243 78 23 17 23-17"/></g>
        @break
    @case('antar')
        <path fill="#f7f3d2" d="M0 0h400v300H0z"/><path fill="#d9c98a" fill-opacity=".55" d="M0 236h400v64H0z"/><path stroke="#fff" stroke-width="4" stroke-dasharray="18 14" d="M0 268h400"/>
        <rect x="246" y="66" width="92" height="170" rx="6" fill="#064e2a"/><path fill="#03311b" d="M254 74h76v162h-76z"/><path class="pintu" fill="#00923f" d="M254 74h76v162h-76z"/><rect x="238" y="30" width="108" height="26" rx="6" fill="#fff"/><text class="huruf" x="292" y="48" font-size="14" font-weight="600" fill="#064e2a" text-anchor="middle">Bidang tujuan</text>
        <path fill="#6fa98d" d="M64 236c-30-20-26-70 0-86 26 16 30 66 0 86z"/><path stroke="#3f7a52" stroke-width="5" d="M64 238v-60"/>
        <g class="jalan"><rect x="176" y="168" width="74" height="52" rx="7" fill="#fff" stroke="#064e2a" stroke-width="2.5"/><path fill="none" stroke="#f8c300" stroke-width="6" stroke-linecap="round" stroke-linejoin="round" d="m185 178 28 21 28-21"/><path class="angin" stroke="#8a6d00" stroke-opacity=".5" stroke-width="4" stroke-linecap="round" d="M160 180h-34M164 196h-52M160 212h-28"/></g>
        @break
    @case('cari')
        <path fill="#064e2a" d="M0 0h400v300H0z"/><rect x="92" y="36" width="216" height="228" rx="10" fill="#fff"/><g stroke="#d5e0d9" stroke-width="8" stroke-linecap="round"><path d="M116 70h110M116 98h168M116 126h52M116 154h168M116 182h120M116 210h168M116 238h76"/></g>
        <path class="temu" pathLength="1" stroke="#f8c300" stroke-width="20" stroke-linecap="round" d="M196 126h78"/><path stroke="#1f3a2b" stroke-width="7" stroke-linecap="round" d="M196 126h78"/>
        <g class="kaca-cari"><circle cx="234" cy="126" r="52" fill="#bfe3f0" fill-opacity=".25" stroke="#1f1a17" stroke-width="10"/><path stroke="#1f1a17" stroke-width="16" stroke-linecap="round" d="m274 166 40 42"/></g>
        @break
    @case('folder')
        <path fill="#bfe3f0" d="M0 0h400v300H0z"/><path fill="#a37b00" d="M92 104h74l18 20h124a10 10 0 0 1 10 10v116H82V114a10 10 0 0 1 10-10z"/>
        @foreach ([-14, 0, 14] as $i => $r)<g class="keluar" style="--k:{{ $i }};--r:{{ $r }}deg"><rect x="152" y="54" width="96" height="128" rx="7" fill="#fff" stroke="#c9d6ce" stroke-width="2"/><g stroke="#c9d6ce" stroke-width="6" stroke-linecap="round"><path stroke="#00923f" d="M168 76h40"/><path d="M168 96h64M168 112h54M168 128h64"/></g></g>@endforeach
        <path fill="#f8c300" d="M72 160h256a8 8 0 0 1 8 9l-12 87a10 10 0 0 1-10 9H86a10 10 0 0 1-10-9l-12-87a8 8 0 0 1 8-9z"/>
        @break
    @case('kalender')
        <path fill="#e7f0c4" d="M0 0h400v300H0z"/><rect x="86" y="42" width="228" height="216" rx="14" fill="#fff"/><path fill="#da251d" d="M100 42h200a14 14 0 0 1 14 14v30H86V56a14 14 0 0 1 14-14z"/><g stroke="#1f1a17" stroke-width="8" stroke-linecap="round"><path d="M140 30v26M260 30v26"/></g>
        <g fill="#dfe8e2">@foreach (range(0, 19) as $i)<rect x="{{ 104 + ($i % 5) * 40 }}" y="{{ 102 + intdiv($i, 5) * 38 }}" width="30" height="28" rx="6"/>@endforeach</g>
        <rect class="hari" x="184" y="140" width="30" height="28" rx="6" fill="#00923f"/><rect class="hari h2" x="264" y="178" width="30" height="28" rx="6" fill="#f8c300"/><path class="lingkar" pathLength="1" fill="none" stroke="#007a35" stroke-width="5" stroke-linecap="round" d="M199 126c24-4 36 12 32 30s-24 28-42 22-26-26-16-40 26-16 44-8"/>
        @break
    @case('buku')
        <path fill="#0d6b3a" d="M0 0h400v300H0z"/><path fill="#03311b" fill-opacity=".35" d="M52 74h304v178H52z"/><path fill="#fff" d="M200 72c-40-20-90-20-150-10v172c60-10 110-10 150 10z"/><path fill="#eef5f0" d="M200 72c40-20 90-20 150-10v172c-60-10-110-10-150 10z"/>
        <g class="tulis" stroke="#9db3a6" stroke-width="5" stroke-linecap="round" fill="none">@foreach ([92, 116, 140, 164, 188] as $y)<path pathLength="1" d="M72 {{ $y }}c40-5 74-3 108 5"/>@endforeach @foreach ([97, 121, 145, 169, 193] as $y)<path pathLength="1" d="M220 {{ $y }}c34-8 68-10 108-5"/>@endforeach</g>
        <path class="balik" fill="#fff" stroke="#d5e0d9" d="M200 72c40-20 90-20 150-10v172c-60-10-110-10-150 10z"/><path fill="#da251d" d="M292 58h20v52l-10-9-10 9z"/>
        @break
@endswitch
</svg>
