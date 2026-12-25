@php($menu = ['bidang' => 'Bidang tujuan', 'panduan' => 'Panduan singkat', 'perjalanan' => 'Perjalanan surat'])
@php($kelompok = $unit->pluck('kelompok')->filter()->unique())
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>SPORTA, surat Dispora Kota Medan</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    {{-- Bila skrip gagal dimuat, semua isi tetap ditampilkan. --}}
    <script>(k=>{k.add('js');if(sessionStorage.gelombang){delete sessionStorage.gelombang;k.add('datang')}setTimeout(()=>window.berandaSiap||k.remove('js'),4000)})(document.documentElement.classList)</script>
    @vite(['resources/css/beranda.css', 'resources/js/beranda.js'])
</head>
<body>
<a href="#isi" class="lewati">Langsung ke isi halaman</a>
<x-kepala-depan beranda>
    <nav class="menu" id="menu" aria-label="Bagian halaman">@foreach ($menu as $id => $nama)<a href="#{{ $id }}">{{ $nama }}</a>@endforeach<a href="{{ route('daftar') }}" class="hanya-hp" data-gelombang>Daftar akun</a></nav>
    <a href="#kata" class="ke-cari"><x-lucide-search aria-hidden="true" /><span>Cari surat</span></a>
    <a href="{{ route('daftar') }}" class="daftar" data-gelombang>Daftar</a>
    <a href="{{ route('login') }}" class="tbl tbl-utama kecil" data-gelombang>Masuk</a>
    <button type="button" class="garis-tiga" id="tombol-menu" aria-expanded="false" aria-controls="menu" aria-label="Menu"><i></i><i></i><i></i></button>
</x-kepala-depan>

<main id="isi" tabindex="-1">
    <section class="pembuka wadah" id="atas">
        <svg class="lintasan" aria-hidden="true" viewBox="0 0 760 500">
            @foreach ([0, 24, 48] as $d)<rect class="lajur" pathLength="1" x="{{ 16 + $d }}" y="{{ 16 + $d }}" width="{{ 728 - 2 * $d }}" height="{{ 468 - 2 * $d }}" rx="{{ 234 - $d }}"/>@endforeach
            <g class="pelari"><rect x="-20" y="-14" width="40" height="28" rx="5"/><path d="m-14-8 14 10 14-10"/></g><g class="pelari kedua"><rect x="-20" y="-14" width="40" height="28" rx="5"/><path d="m-14-8 14 10 14-10"/></g>
        </svg>
        <div class="pembuka-teks">
            <h1>@foreach (['Pantau', 'setiap', 'surat', 'hingga', '*diterima', '*bidang'] as $i => $kata)<span class="kata" style="--n:{{ $i }}"><span @class(['samar' => $kata[0] === '*'])>{{ ltrim($kata, '*') }}</span></span> @endforeach</h1>
            <p>Nomor urut, disposisi, dan penerima setiap surat Dinas Pemuda dan Olahraga Kota Medan tercatat di satu tempat</p>
            <div class="aksi"><a href="{{ route('login') }}" class="tbl tbl-utama" data-gelombang>Masuk ke SPORTA</a></div>
        </div>
        <div class="mosaik" id="mosaik">
            <div class="ubin tinggi"><x-gambar nama="surat" data-ulang /></div>
            <div class="ubin"><x-gambar nama="disposisi" data-ulang /></div>
            <div class="ubin"><x-gambar nama="ttd" data-ulang /></div>
            <button type="button" class="jeda-tombol" id="jeda" aria-pressed="false" aria-label="Jeda animasi" title="Jeda animasi"><x-lucide-pause class="ikon-jeda" aria-hidden="true" /><x-lucide-play class="ikon-putar" aria-hidden="true" /></button>
        </div>
    </section>

    <section class="wadah bagian" id="bidang">
        <h2>Bidang tujuan</h2>
        <div class="judul-baris">
            @if ($kelompok->count() > 1)
                @php($pilihan = collect(['' => 'Semua'])->union($kelompok->mapWithKeys(fn ($k) => [$k => $k])))
                <div class="saring" role="group" aria-label="Saring bidang">@foreach ($pilihan as $k => $nama)<button type="button" data-saring="{{ $k }}" aria-pressed="{{ $k === '' ? 'true' : 'false' }}">{{ $nama }}</button>@endforeach</div>
                <div class="saring-hp"><label class="sr" for="pilih-kelompok">Saring bidang</label><select id="pilih-kelompok">@foreach ($pilihan as $k => $nama)<option value="{{ $k }}">{{ $nama }}</option>@endforeach</select><x-lucide-chevron-down aria-hidden="true" /></div>
            @endif
            <button type="button" class="tbl tbl-garis kecil lagi" id="semua-bidang" aria-controls="daftar-bidang" aria-expanded="false" hidden>Lihat semua bidang</button>
        </div>
        <ul class="kartu-kartu" id="daftar-bidang">
            @foreach ($unit as $u)<li data-kelompok="{{ $u->kelompok }}" data-m style="--n:{{ $loop->index % 4 }}"><a class="kartu" href="{{ route('surat-masuk', ['unit' => $u->id]) }}" data-gelombang><span class="bingkai"><x-gambar :nama="$u->gambar" /></span>@if ($u->kelompok)<span class="sr">{{ $u->nama }}</span><b aria-hidden="true">{{ Str::after($u->nama, $u->kelompok.' ') }}</b><span class="jenis" aria-hidden="true">{{ $u->kelompok }}</span>@else<b>{{ $u->nama }}</b>@endif</a></li>@endforeach
        </ul>
        <p class="sr" role="status" id="kabar-bidang"></p>
    </section>

    <section class="wadah bagian" id="panduan">
        <div class="judul-baris"><h2>Panduan singkat</h2><button type="button" class="tbl tbl-garis kecil lagi" id="semua-panduan" aria-controls="panduan-lain" aria-expanded="false" hidden>Panduan lainnya</button></div>
        <div class="cerita">
            @foreach ($panduan as $i => $p)
                @if ($i === 1)<div class="cerita-daftar">@elseif ($i === 4)</div><div class="cerita-lagi" id="panduan-lain">@endif
                <article @class(['artikel', 'besar' => $i === 0]) data-m style="--n:{{ $i % 4 }}">
                    <span class="bingkai"><x-gambar :nama="$p['gambar']" /></span>
                    <div><p class="jenis">{{ $p['jenis'] }}</p><h3><button type="button" data-buka="panduan-{{ $i }}" aria-haspopup="dialog">{{ $p['judul'] }}</button></h3><p class="jenis">{{ count($p['langkah']) }} langkah</p>@isset($p['ringkas'])<p class="ringkas">{{ $p['ringkas'] }}</p>@endisset</div>
                </article>
            @endforeach
            </div>
        </div>
    </section>

    <section class="wadah bagian" id="perjalanan">
        <div class="judul-baris"><h2>Perjalanan satu surat</h2></div>
        <div class="jejak-tata" id="jejak" data-m>
            <div class="jejak-teks">
                <div class="jejak-surat"><span class="jejak-ikon"><x-lucide-mail aria-hidden="true" /></span><div><b>Surat nomor urut 26</b><p class="jenis" id="tempat">{{ $perjalanan[0]['tempat'] }}</p></div></div>
                <div class="jejak-langkah" role="group" aria-label="Tahap surat">@foreach ($perjalanan as $i => $p)<button type="button" data-tahap="{{ $i }}" data-tempat="{{ $p['tempat'] }}" aria-pressed="{{ $i ? 'false' : 'true' }}" aria-label="Tahap {{ $i + 1 }}: {{ $p['tahap'] }}"><i><b></b></i><span aria-hidden="true">{{ $p['tahap'] }}</span></button>@endforeach</div>
                <div class="jejak-isi" aria-live="polite">@foreach ($perjalanan as $i => $p)<div data-isi="{{ $i }}" @if ($i) hidden @endif><h3><span class="sr">{{ $p['tempat'] }}: </span>{{ $p['judul'] }}</h3><p>{{ $p['isi'] }}</p></div>@endforeach</div>
            </div>
            <div class="bingkai jejak-gambar">@foreach ($perjalanan as $i => $p)<div data-gambar="{{ $i }}" @class(['kini' => $i === 0])><x-gambar :nama="$p['gambar']" /></div>@endforeach<span class="titik" aria-hidden="true">@foreach ($perjalanan as $p)<i></i>@endforeach</span></div>
            <div class="jejak-sisi">
                <button type="button" class="putar-kotak" id="putar" aria-pressed="false">
                    <svg aria-hidden="true" viewBox="0 0 300 200" preserveAspectRatio="xMidYMid slice"><path class="rute" d="M30 165C110 165 90 100 150 100S190 35 270 35"/><path class="rute-isi" pathLength="1" d="M30 165C110 165 90 100 150 100S190 35 270 35"/>@foreach ([[30, 165], [97.5, 132.5], [202.5, 67.5], [270, 35]] as [$x, $y])<circle cx="{{ $x }}" cy="{{ $y }}" r="8"/>@endforeach</svg>
                    <span class="putar-bulat"><x-lucide-play class="ikon-putar" aria-hidden="true" /><x-lucide-pause class="ikon-jeda" aria-hidden="true" /></span><span class="sr">Putar perjalanan surat</span>
                </button>
                <p>Dari Bagian Umum hingga diterima bidang</p>
                <button type="button" class="tbl tbl-garis kecil" id="berikut">Tahap berikutnya</button>
            </div>
        </div>
    </section>

    <section class="pita" id="cari">
        <div class="wadah pita-isi">
            <h2>Temukan surat dengan kata yang Anda ingat</h2>
            <form action="{{ route('surat-masuk') }}" method="get" data-gelombang>
                <label class="sr" for="kata">Cari surat masuk</label>
                <input id="kata" name="cari" type="search" maxlength="100" autocomplete="off" placeholder="Pengirim, nomor, atau perihal" required>
                <button class="tbl tbl-emas">Cari</button>
            </form>
            <p>Pencarian mencakup teks di dalam pindaian. Hasilnya tampil setelah Anda masuk.</p>
        </div>
    </section>
</main>

<footer class="kaki">
    <div class="wadah kaki-isi">
        <div><p class="kaki-nama">SPORTA</p><p>Medan untuk Semua</p></div>
        <nav aria-label="Halaman ini"><h2>Halaman ini</h2><p>@foreach ($menu + ['cari' => 'Cari surat'] as $id => $nama)<a href="#{{ $id }}">{{ $nama }}</a>@endforeach</p></nav>
        <nav aria-label="Setelah masuk"><h2>Setelah masuk</h2><p>@foreach (['surat-masuk' => 'Surat Masuk', 'surat-turun' => 'Pengantaran Surat', 'surat-keluar' => 'Surat Keluar', 'undangan' => 'Agenda Undangan', 'rekap' => 'Rekap & Excel'] as $r => $nama)<a href="{{ route($r) }}" data-gelombang>{{ $nama }}</a>@endforeach</p></nav>
        <nav aria-label="Bidang"><h2>Bidang</h2><p>@foreach ($unit as $u)<a href="{{ route('surat-masuk', ['unit' => $u->id]) }}" data-gelombang>{{ $u->nama }}</a>@endforeach</p></nav>
        <nav aria-label="Panduan"><h2>Panduan</h2><p>@foreach ($panduan as $i => $p)<button type="button" data-buka="panduan-{{ $i }}" aria-haspopup="dialog">{{ $p['jenis'] }}</button>@endforeach</p></nav>
    </div>
    <div class="kaki-bawah"><div class="wadah"><span>Dinas Pemuda dan Olahraga Kota Medan</span><span>Berjalan hanya di komputer ini, tanpa internet</span></div></div>
</footer>

@foreach ($panduan as $i => $p)
    <dialog id="panduan-{{ $i }}" aria-labelledby="panduan-{{ $i }}-judul">
        <span class="bingkai"><x-gambar :nama="$p['gambar']" /></span>
        <div class="dialog-isi"><p class="jenis">{{ $p['jenis'] }}</p><h2 id="panduan-{{ $i }}-judul">{{ $p['judul'] }}</h2>
            <ol>@foreach ($p['langkah'] as $l)<li><span>{{ $l }}</span></li>@endforeach</ol>
            <div class="aksi"><a href="{{ route('login') }}" class="tbl tbl-utama" data-gelombang>Masuk dan Coba</a><button type="button" class="tbl tbl-garis" data-tutup>Tutup</button></div></div>
    </dialog>
@endforeach
</body>
</html>
