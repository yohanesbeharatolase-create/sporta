@php($teks = [
    'naikkan' => ['Ajukan', 'Ajukan surat ke pimpinan?', 'Pastikan lembar disposisi sudah dicetak dan dilampirkan. Hanya Admin yang dapat membatalkan langkah ini.', 'Ajukan'],
    'batal' => ['Khusus Admin', 'Batalkan langkah terakhir?', 'Surat kembali ke langkah sebelumnya. Data yang dibatalkan tetap tersimpan di log.', 'Batalkan Langkah'],
    'buka_tindak' => ['Khusus Admin', 'Buka kembali tindak lanjut?', 'Surat kembali masuk ke daftar yang menunggu tindak lanjut. Catatan lama tetap tersimpan di log.', 'Buka Kembali'],
    'batal_kirim' => ['Khusus Admin', 'Batalkan langkah pengiriman terakhir?', 'Catatan penerima dibatalkan terlebih dahulu, kemudian tanda dikirim. Datanya tetap tersimpan di log.', 'Batalkan Langkah'],
    'hapus' => ['Khusus Admin', 'Hapus surat ini?', 'Surat tidak lagi tampil di daftar dan rekap. Nomor urutnya tidak akan digunakan kembali.', 'Hapus Surat'],
    'hapus_keluar' => ['Khusus Admin', 'Hapus surat keluar ini?', 'Surat tidak lagi tampil di daftar dan rekap. Nomor urutnya tidak akan digunakan kembali.', 'Hapus Surat'],
    'pulih' => ['Khusus Admin', 'Pulihkan surat ini?', 'Surat kembali ke daftar dengan nomor urut, status, pindaian, dan riwayat semula.', 'Pulihkan Surat'],
    'pulih_keluar' => ['Khusus Admin', 'Pulihkan surat keluar ini?', 'Surat kembali ke daftar dengan nomor urut, status, pindaian, dan riwayat semula.', 'Pulihkan Surat'],
    'batal_pesan' => ['Khusus Admin', 'Batalkan pesanan nomor?', 'Nomor urutnya tidak akan digunakan kembali.', 'Batalkan Pesanan'],
][$aksi] ?? ['', '', '', ''])
<div>
<x-modal :label="$teks[0]" :judul="$teks[1]" lebar="max-w-xl" simpan="jalankan" :warnaLabel="str_starts_with($aksi, 'hapus') ? 'text-merah-teks' : 'text-hijau-tombol'">
    <ul class="mb-4 max-h-52 space-y-2 overflow-y-auto rounded-xl bg-latar px-4 py-3">
        @foreach ($daftar as $s)<li><b>Nomor urut {{ $s->nomor_urut }}/{{ $s->tahun }}</b>, @if ($s instanceof \App\Models\PesananNomor){{ $s->nomor_surat }}<span class="line-clamp-1 text-redup">{{ $s->keperluan }}</span></li>@continue @endif{{ $s->tampil($s instanceof \App\Models\SuratKeluar ? 'tujuan' : 'pengirim') }}<span class="line-clamp-1 text-redup">{{ $s->tampil('perihal') }}</span></li>@endforeach
    </ul>
    <p>{{ $teks[2] }}</p>
    @if ($aksi !== 'naikkan')<x-isian nama="alasan" label="Alasan" wajib class="mt-4" wire:model="alasan" maxlength="1000" autofocus />@endif
    <x-slot:aksi><x-tombol-simpan sasaran="jalankan" :bahaya="$aksi !== 'naikkan' && ! str_starts_with($aksi, 'pulih')" :autofocus="$aksi === 'naikkan'">{{ $teks[3] }}</x-tombol-simpan></x-slot:aksi>
</x-modal>
</div>
