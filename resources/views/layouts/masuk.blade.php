@php($daftar = request()->routeIs('daftar'))
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $daftar ? 'Daftar' : 'Masuk' }} - SPORTA</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <script>if(sessionStorage.gelombang){delete sessionStorage.gelombang;document.documentElement.classList.add('datang')}</script>
    @vite(['resources/css/login.css', 'resources/js/login.js'])
    {{-- Foto yang diunggah Admin di Pengaturan menggantikan pemandangan bawaan --}}
    @if ($foto = \App\Services\Aset::url('foto'))<style>:root{--foto:url('{{ $foto }}')}</style>@endif
</head>
<body>
<x-kepala-depan><a href="{{ route('beranda') }}" class="kembali" data-gelombang><x-lucide-arrow-left aria-hidden="true" />Halaman depan</a></x-kepala-depan>
<main class="panggung">
    <div class="kartu">
        <h1>{{ $daftar ? 'Daftar akun petugas' : 'Masuk ke SPORTA' }}</h1>
        <p class="ket">Surat Pemuda dan Olahraga Kota Medan</p>
        <nav class="tab" aria-label="Masuk atau daftar"><a href="{{ route('login') }}" @unless ($daftar) aria-current="page" @endunless>Masuk</a><a href="{{ route('daftar') }}" @if ($daftar) aria-current="page" @endif>Daftar</a></nav>
        {{ $slot }}
    </div>
</main>
</body>
</html>
