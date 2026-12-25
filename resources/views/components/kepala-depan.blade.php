@props(['beranda' => false])
@php($medan = \App\Services\Aset::url('logo'))
@php($dispora = \App\Services\Aset::url('logo-dispora'))
{{-- Kepala yang sama untuk halaman depan, Masuk, dan Daftar. --}}
<header class="kepala" id="kepala">
    <div class="wadah kepala-isi">
        <a href="{{ $beranda ? '#atas' : route('beranda') }}" class="merek" @unless ($beranda) data-gelombang @endunless>@if ($medan || $dispora)<span class="instansi">@if ($medan)<img src="{{ $medan }}" alt="Logo Pemerintah Kota Medan">@endif @if ($dispora)<img src="{{ $dispora }}" alt="Logo Dinas Pemuda dan Olahraga Kota Medan">@endif</span><span class="garis"></span>@else<img src="{{ asset('favicon.svg') }}" alt="" class="merek-ikon">@endif SPORTA</a>
        {{ $slot }}
    </div>
</header>
