<?php

namespace App\Services\Baca;

/** Pembacaan berhenti. Pesannya hanya kode alasan, tidak pernah isi surat. */
class HentiBaca extends \RuntimeException
{
    public const PESAN = [
        'waktu' => 'Surat belum selesai terbaca dalam 60 detik.',
        'alat' => 'Pembaca gambar belum terpasang di komputer ini.',
        'rusak' => 'Berkas ini tidak dapat dibaca otomatis.',
        'kosong' => 'Tulisan pada pindaian ini tidak cukup jelas untuk dibaca.',
        'batal' => 'Pembacaan dilewati.',
    ];
}
