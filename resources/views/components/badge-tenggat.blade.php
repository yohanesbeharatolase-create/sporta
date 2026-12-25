@props(['tanggal'])
<span class="badge {{ $tanggal->lt(today()) ? 'bg-merah-lembut text-merah-teks' : 'bg-kuning-lembut text-kuning-teks' }}">{{ \App\Services\HariKerja::sisa($tanggal) }}</span>
