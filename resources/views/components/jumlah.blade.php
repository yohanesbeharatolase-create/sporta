@props(['data', 'apa' => 'surat'])
{{-- Memberi tahu pembaca layar setiap kali hasil pencarian atau filter berubah. --}}
<p class="sr-only" role="status">{{ $data->total() ? number_format($data->total(), 0, ',', '.')." $apa ditemukan, halaman ".$data->currentPage().' dari '.$data->lastPage() : "Tidak ada $apa yang cocok" }}{{ $slot->isEmpty() ? '' : '. '.trim($slot) }}</p>
