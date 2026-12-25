@props(['surat', 'keluar' => false])
<section class="kartu muncul p-6" style="--i: 3">
    <div class="flex items-center justify-between gap-3">
        <h2 class="text-base font-medium">Arsip dokumen kertas</h2>
        <button type="button" class="tombol tombol-batal tombol-kecil" @click="$dispatch('buka-form-arsip', { id: {{ $surat->id }}, keluar: {{ $keluar ? 'true' : 'false' }} })"><x-lucide-archive /> {{ $surat->arsip_lokasi ? 'Ubah' : 'Isi Lokasi' }}</button>
    </div>
    @if ($surat->arsip_lokasi)
        <dl class="mt-3 grid grid-cols-[112px_minmax(0,1fr)] gap-x-4 sm:grid-cols-[130px_minmax(0,1fr)] gap-y-3">
            <dt class="text-redup">Lokasi</dt><dd class="font-medium">{{ $surat->arsip_lokasi }}</dd>
            <dt class="text-redup">Kode klasifikasi</dt><dd>{{ $surat->arsip_kode ?: '-' }}</dd>
            <dt class="text-redup">Disimpan sampai</dt><dd>{{ tgl($surat->arsip_sampai) }}@if ($surat->arsip_sampai?->lt(today())) <span class="badge bg-kuning-lembut text-kuning-teks">Masa simpan habis</span>@endif</dd>
        </dl>
    @else
        <p class="mt-2 text-redup">Lokasinya belum dicatat</p>
    @endif
</section>
