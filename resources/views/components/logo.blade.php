@php($url = \App\Services\Aset::url('logo'))
<img src="{{ $url ?? asset('favicon.svg') }}" alt="{{ $url ? 'Logo Pemerintah Kota Medan' : 'Ikon amplop SPORTA' }}" {{ $attributes->merge(['class' => 'object-contain']) }}>
