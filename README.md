# SPORTA

Surat Pemuda dan Olahraga Kota Medan: aplikasi web untuk mencatat surat masuk dan surat keluar, dari pemindaian dan nomor urut sampai disposisi, pengantaran, dan penerimanya.

Dibuat untuk satu komputer Windows dan berjalan tanpa internet. Repositori ini hanya berisi kode. Data surat, pindaian, logo instansi, dan kata sandi tidak disertakan.

## Isi

- Surat masuk: nomor urut otomatis, lembar disposisi, tanda terima, tenggat, dan tindak lanjut
- Surat keluar: saran nomor, pemesanan nomor, pengiriman, dan penerima
- Pengisian otomatis dan pencarian dari isi pindaian (Tesseract, berjalan lokal)
- Agenda undangan dengan peringatan jadwal bentrok
- Rekap Excel, ZIP, dan buku agenda PDF
- Pencadangan, pemulihan, dan log aktivitas

## Teknologi

PHP 8.1, Laravel 10, Livewire 3, Tailwind CSS 4, dan MySQL.

## Mencoba di komputer sendiri

Perlu PHP 8.1 atau lebih baru, Composer, dan MySQL (misalnya dari Laragon). Buat dahulu basis data kosong bernama `sporta`, lalu jalankan:

```
composer install
copy .env.example .env
php artisan key:generate
php artisan migrate
php artisan serve
```

Buka `http://127.0.0.1:8000`, lalu buat akun Admin pertama. Hasil bangun CSS dan JavaScript sudah disertakan; `npm install` dan `npm run build` hanya diperlukan jika tampilannya diubah.

Cara pemakaian ada di [PANDUAN.md](PANDUAN.md). Catatan pengembangan ada di [PROGRESS.md](PROGRESS.md).
