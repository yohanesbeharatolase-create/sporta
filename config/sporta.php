<?php

return [
    // Folder bin MySQL. Kosong = dicari otomatis di pemasangan Laragon.
    'mysql_bin' => env('MYSQL_BIN'),
    'folder_backup_bawaan' => storage_path('backup'),
    'folder_scan' => env('SPORTA_FOLDER_SCAN', storage_path('app/scan')),
    'folder_aset' => env('SPORTA_FOLDER_ASET', storage_path('app/aset')),
    // Tempat mencari logo-medan.*, logo-dispora.*, dan gedung-dispora.*
    'folder_bawaan' => env('SPORTA_FOLDER_BAWAAN', base_path()),
    // Baca scan: kosong = dicari di tempat pemasangan yang biasa.
    'folder_baca' => env('SPORTA_FOLDER_BACA', storage_path('app/baca')),
    'tesseract' => env('TESSERACT'),
    'pdftotext' => env('PDFTOTEXT'),
    'tessdata' => base_path('tessdata'),
    'detik_baca' => 60,
    // Isi scan untuk pencarian, dibaca di latar belakang.
    'detik_indeks' => 300,
    'halaman_indeks' => 10,
    // Unggah folder: paling banyak scan yang menunggu diperiksa per petugas, dan halaman per surat gabungan.
    'maks_folder' => 100,
    'maks_halaman_gabung' => 30,
    'jumlah_backup' => 30,
    'menit_tidak_aktif' => 10,
    'host_sah' => ['127.0.0.1', 'localhost', '[::1]', 'sporta.test'],
];
