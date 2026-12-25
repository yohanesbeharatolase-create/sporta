@props(['surat'])
@php($k = $surat->keadaan())
<span class="badge whitespace-normal {{ ['belum' => 'bg-abu-lembut text-abu-teks', 'dikirim' => 'bg-kuning-lembut text-kuning-teks', 'diterima' => 'bg-hijau-muda text-hijau-teks'][$k] }}">{{ \App\Models\SuratKeluar::KEADAAN[$k] }}</span>
