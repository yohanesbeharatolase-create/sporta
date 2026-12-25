# Panduan SPORTA

SPORTA mencatat surat masuk dan surat keluar Dinas Pemuda dan Olahraga Kota Medan. SPORTA hanya berjalan di komputer ini dan tidak memerlukan internet.

## Membuka SPORTA

1. Buka **Laragon**, lalu tekan **Start All**.
2. Buka folder `C:\SPORTA`, lalu klik dua kali **Buka SPORTA**.
3. Peramban terbuka di alamat `http://127.0.0.1:8000` dan menampilkan halaman depan. Tekan **Masuk**, lalu isi nama pengguna dan kata sandi Anda.

Di halaman depan ada daftar bidang, panduan singkat, contoh perjalanan surat, dan kotak **Cari surat**. Hasil pencarian baru tampil setelah masuk. Gambar yang bergerak dapat dihentikan dengan tombol jeda di sudut gambar.

Agar mudah dibuka, klik kanan **Buka SPORTA**, pilih **Send to**, lalu **Desktop (create shortcut)**.

**Menyala bersama Windows (sekali saja):** klik dua kali **Nyalakan Otomatis**. Di Laragon, buka **Preferences**, lalu aktifkan **Run Laragon when Windows starts** dan **Start All automatically**.

SPORTA keluar sendiri setelah 10 menit tidak dipakai. Peringatan muncul 1 menit sebelumnya.

**Mendaftar sendiri:** di halaman depan tekan **Daftar**, lalu isi nama, nama pengguna, dan kata sandi. Akunnya baru dapat dipakai setelah disetujui Admin.

**Menyetujui pendaftar (Admin):** pendaftar baru muncul di lonceng. Buka **Pengaturan**, **Akun Petugas**, lalu tekan **Setujui** atau **Tolak**. Pastikan orangnya terlebih dahulu, karena akun yang disetujui dapat membaca surat. Perannya Umum dan dapat diganti melalui **Ubah**.

**Mengganti kata sandi sendiri:** buka **Pengaturan** di menu kiri, tekan **Ganti Kata Sandi** di bagian **Akun Saya**, isi kata sandi saat ini, lalu kata sandi baru dua kali. Lakukan ini setelah menerima kata sandi dari Admin, supaya hanya Anda yang mengetahuinya.

## Penggunaan pertama

1. Isi halaman **Buat Akun Admin Pertama**. Halaman ini hanya muncul sekali.
2. Buka **Pengaturan**, lalu lengkapi:
   - **Kop & Tampilan**: alamat dinas, logo Pemko Medan, logo Dispora, dan foto halaman masuk. Logo juga dapat disimpan sebagai `logo-medan.png` dan `logo-dispora.png` di folder `C:\SPORTA`. Logo Pemko dipakai di kop semua cetakan. Tanpa foto unggahan, halaman masuk menggunakan gambar lapangan bawaan. Foto pengganti sebaiknya terang dan selebar 1920 piksel atau lebih, karena tulisannya hijau tua.
   - **Pejabat**: nama Kepala Dinas, dipakai sebagai penandatangan surat keluar.
   - **Nomor & Batas**: nomor urut berikutnya, untuk melanjutkan nomor dari buku yang sedang digunakan.
   - **Hari Libur**: libur nasional dan cuti bersama tahun ini, dari daftar yang diumumkan pemerintah. Perbarui setiap tahun.
   - **Akun Petugas**: satu akun untuk setiap petugas. Petugas juga dapat mendaftar sendiri, lalu Anda setujui.
   - **Pencadangan**: folder di hard disk eksternal.

Jika ingin memindahkan buku Excel lama, lakukan sebelum mencatat surat baru: **Rekap & Excel**, lalu **Impor Excel**. SPORTA menampilkan hasil pemeriksaan sebelum menyimpan.

## Mencatat surat masuk

1. Buka **Surat Masuk**, lalu tekan **+ Surat Masuk**.
2. Isi pengirim, tanggal surat, nomor surat, dan perihal. Tanggal boleh diketik tanpa garis miring, misalnya `20122026`. Nomor surat boleh dikosongkan jika suratnya tidak bernomor.
3. Seret berkas pindaian ke kotak pindaian. Pindaian boleh ditambahkan kemudian melalui **Unggah Pindaian**.
4. Simpan. Nomor urut diberikan otomatis.
5. Tekan **Cetak Disposisi** di daftar (atau **Cetak Lembar Disposisi** di detail surat), cetak, lalu lampirkan pada surat. Kode, nomor urut, perihal, asal surat, tanggal, nomor, dan tanggal terima sudah terisi. Kepala Dinas tinggal menulis tujuan dan instruksinya.

Untuk undangan, centang **Surat undangan**, lalu isi tanggal, jam, dan tempat acaranya.

## Pengisian otomatis dari pindaian

1. Di formulir **Catat surat baru**, pilih berkas pindaian di bagian paling atas.
2. Tulisan "Membaca surat..." akan muncul. Biasanya selesai dalam 10 sampai 20 detik, paling lama 60 detik. Anda tetap dapat mengetik, atau tekan **Lewati**.
3. Cocokkan isian yang berwarna dengan suratnya. Pada layar lebar, surat tampil di samping formulir.
   - **Hijau**: terbaca jelas. Tetap periksa.
   - **Kuning**: kurang jelas terbaca. Periksa huruf demi huruf.
   - Kosong: tidak ditemukan atau tidak terbaca. Isi secara manual.
4. Jika sudah cocok, klik **Dari pindaian, mohon periksa** di bawah isian supaya tandanya hilang.
5. Tekan **Simpan**. SPORTA tidak pernah menyimpan surat secara otomatis.

Isian yang sudah Anda ketik tidak ditimpa. Hasil pembacaan muncul di bawahnya, dan baru digunakan jika Anda menekan **Gunakan**. Untuk membaca lagi, tekan **Baca ulang**.

Agar terbaca dengan baik, pindai dengan resolusi 300 dpi, pastikan halaman tidak terpotong, dan tulisan tidak buram. Nomor yang ditulis tangan biasanya tidak terbaca.

Pembacaan berjalan di komputer ini tanpa internet. Hasil sementaranya hanya dapat dibuka petugas yang memilih berkas itu, dan dibuang setelah surat disimpan atau formulir ditutup, paling lama 24 jam (jika komputer mati, saat SPORTA dipakai lagi).

Admin dapat mematikannya di **Pengaturan**, **Pembacaan Pindaian**. Pembacaan pindaian untuk pencarian ikut berhenti.

## Mengajukan surat kepada pimpinan

1. Di **Surat Masuk**, tekan **Ajukan** pada surat tersebut.
2. Untuk beberapa surat, centang semuanya, lalu tekan **Ajukan** di bilah bawah.

## Mengunggah satu folder

Di **Surat Masuk**, tekan **Unggah Folder**.

1. Pilih jenis isi folder. **Banyak surat**: setiap berkas menjadi satu surat. **1 surat**: gambar per halaman digabung menjadi satu PDF sesuai urutan nama berkas (1, 2, 3, dan seterusnya).
2. Tekan **Pilih Folder**, atau **Pilih Berkas** untuk satu atau beberapa berkas saja. Jendela Pilih Folder tidak menampilkan isi folder. Pilih folder, lalu tekan **Upload**. Subfolder ikut terbaca. Berkas selain PDF, JPG, dan PNG dilewati.
3. Tunggu sampai semuanya selesai dibaca. Surat yang sudah tampil boleh langsung diperiksa.
4. Cocokkan setiap surat dengan pindaiannya, perbaiki yang salah, lalu centang. **Centang yang Lengkap** mencentang sekaligus, kecuali yang isiannya kosong, masih berwarna kuning, atau mungkin sudah tercatat.
5. Periksa **Tanggal masuk semua surat**, lalu tekan **Simpan**. Nomor urut mengikuti urutan di daftar.

Surat baru tercatat setelah disimpan. Yang belum disimpan tetap ada di halaman itu selama 24 jam. Paling banyak 100 surat sekaligus, 20 MB per berkas, dan 30 halaman untuk 1 surat gabungan. Catatan, lampiran, tembusan, dan jadwal acara dapat ditambahkan Admin lewat **Koreksi Data**.

## Mencatat hasil disposisi

Setelah surat selesai didisposisi oleh pimpinan, tekan **Catat Hasil**.

- **Disetujui** untuk bidang atau subbagian: surat masuk ke **Pengantaran Surat**.
- **Disetujui** untuk Arsip Umum: surat langsung diarsipkan.
- **Tidak Disetujui**: surat langsung diarsipkan.

## Tenggat dan tindak lanjut

Surat yang disetujui dan memiliki tenggat, atau instruksi selain "Untuk Diketahui & Arsipkan", dipantau sampai selesai, juga setelah diterima bidang.

- Tenggat yang terlewat atau tersisa 3 hari tampil di Dasbor dan lonceng. Batas harinya dapat diubah Admin di **Pengaturan**, **Nomor & Batas**.
- Untuk melihat semuanya: **Surat Masuk**, pilih status **Menunggu tindak lanjut** atau **Melewati tenggat**.
- Jika dibalas dengan surat, buka detail surat, lalu tekan **Buat Balasan**. Tindak lanjutnya selesai sendiri setelah balasan disimpan.
- Jika selesai tanpa surat, tekan **Catat Selesai** (atau **Tindak Lanjut** di daftar), lalu isi uraian tindak lanjutnya.

## Menu dan lonceng

Arahkan tetikus ke menu kiri yang kecil untuk melebarkannya, atau ke lonceng untuk melihat daftarnya. Klik lonceng jika ingin daftarnya tetap terbuka.

## Menggunakan papan ketik atau pembaca layar
SPORTA mengikuti pedoman aksesibilitas WCAG 2.2 tingkat AA, sehingga semua pekerjaan dapat dilakukan tanpa tetikus.
- **Tab** dan **Shift+Tab** berpindah; tombol atau isian yang aktif diberi garis tebal. **Enter** menekan tombol.
- Tab pertama di setiap halaman yang baru dibuka adalah **Langsung ke isi halaman**, untuk melewati menu.
- Di isian tanggal, ketik angkanya saja atau tekan **panah bawah** untuk membuka kalender.
- **Esc** menutup formulir, menu, dan lonceng. Jika ada isian yang belum disimpan, SPORTA akan meminta konfirmasi.
- Jika Simpan ditolak, kursor pindah ke isian pertama yang perlu diperbaiki.
- Pesan gangguan tetap tampil sampai ditutup. Pesan berhasil hilang setelah 8 detik.
- Angka grafik di Dasbor dapat dibaca sebagai tabel lewat **Lihat angka**.
- Jika tulisan terlalu kecil, perbesar dengan **Ctrl dan +**. Tampilannya akan menyesuaikan.

## Surat tertahan dan hari libur

Surat yang belum diproses melewati batas hari kerja muncul di Dasbor dan lonceng. Sabtu, Minggu, dan hari libur tidak dihitung.

Admin mengisi hari libur di **Pengaturan**, **Hari Libur**, lalu **Tambah Hari Libur**. Untuk libur beberapa hari, isi juga **Sampai tanggal**. Tenggat tetap dihitung menurut kalender biasa.

## Agenda undangan

Menu **Agenda Undangan** memuat semua acara. Tekan **Ubah** untuk mengisi siapa yang hadir atau mewakili. Jadwal juga dapat diisi dari detail surat.

Jika orang yang sama sudah punya undangan lain pada hari itu dengan jarak mulai kurang dari 2 jam, muncul peringatan sebelum disimpan. Undangan yang jamnya kosong ikut diperingatkan. Ganti nama yang hadir, atau tekan **Tetap Simpan**. Di daftar **Mendatang**, undangan seperti itu bertanda **Bentrok**. Pilih nama dari saran yang muncul, karena nama yang ejaannya berbeda tidak dikenali. Bentrok dengan surat Rahasia hanya terlihat oleh Admin dan petugas yang mencatatnya.

## Mengantar surat dan mencatat penerima

1. Buka **Pengantaran Surat**, lalu tekan **Cetak Tanda Terima**. Surat otomatis ditandai sudah diantar.
2. Antar surat beserta tanda terimanya, lalu minta penerima menandatanganinya.
3. Setelah tanda terima kembali, tekan **Catat Penerima**, lalu isi nama dan tanggalnya. Surat selesai.

Jika tanda terima tidak dicetak, tekan **Tandai Diantar**.

## Mencatat surat keluar

Buka **Surat Keluar**, lalu tekan **+ Surat Keluar**. Nomor surat diisi otomatis dan boleh diubah. Isi **Membalas surat masuk nomor urut** jika surat ini balasan, misalnya `12/2026`.

1. Setelah surat dikirim, tekan **Tandai Dikirim**, lalu pilih cara pengirimannya.
2. Setelah tanda terima kembali, tekan **Catat Penerima**. Pindaian tanda terimanya boleh dilampirkan.

Klik perihal untuk membuka detail dan garis waktunya.

**Jika nomor diperlukan sebelum suratnya selesai:** tekan **Pesan Nomor**, isi keperluannya, lalu simpan. Nomornya langsung terbit dan tidak dipakai surat lain. Pesanan tampil di atas daftar Surat Keluar. Setelah suratnya selesai, tekan **Lengkapi**. Pesanan yang batal hanya dapat dibatalkan Admin, dan nomor urutnya tidak digunakan kembali.

## Mencari surat

Ketik kata dari pengirim, nomor surat, perihal, atau penerima. Tulisan di dalam pindaian ikut dicari, minimal 3 huruf (atau 5 angka). Jika katanya ada di dalam pindaian, potongannya tampil di bawah perihal dengan tanda "Dalam pindaian".

Pindaian baru dapat dicari beberapa saat setelah disimpan, karena dibaca satu per satu di latar belakang. Yang dibaca paling banyak 10 halaman per surat. Tulisan tangan dan pindaian yang buram mungkin tidak terbaca. Isi pindaian surat Rahasia hanya dapat dicari Admin dan petugas yang mencatatnya. Jumlah pindaian yang sudah terbaca ada di **Pengaturan**, **Pembacaan Pindaian**.

## Mencatat lokasi arsip

Di detail surat masuk atau surat keluar, tekan **Isi Lokasi**. Tulis lemari, rak, atau mapnya, lalu kode klasifikasi dan batas simpan jika ada. Lokasi dapat dicari dari kolom pencarian. Surat yang batas simpannya lewat dapat disaring dengan **Masa simpan habis**. SPORTA tidak pernah menghapusnya secara otomatis.

## Surat Rahasia

Isi dan pindaian surat bersifat Rahasia hanya dapat dilihat Admin dan petugas yang mencatatnya. Petugas lain melihat nomor urut dan statusnya saja, dengan tulisan "Rahasia". Mereka tetap dapat mengajukan dan mengantar surat tersebut.

## Ekspor Excel dan buku agenda

Buka **Rekap & Excel**, lalu pilih tanggal.

- **Unduh Excel**: untuk komputer ini. Klik nomor urut untuk membuka pindaian. SPORTA harus sedang menyala.
- **Unduh ZIP**: untuk komputer lain. Ekstrak berkas ZIP terlebih dahulu, lalu buka Excel. Pindaian surat Rahasia tidak ikut, kecuali Admin memilihnya.
- **Cetak Buku Agenda**: PDF pengganti buku tulis.
- Bagian **Surat keluar**: Excel, buku agenda, dan jumlah surat per unit pembuat.

## Jika terjadi kesalahan pencatatan

Hanya Admin yang dapat memperbaikinya. Buka detail surat, lalu pilih **Koreksi Data**, **Koreksi Hasil**, pembatalan langkah terakhir, atau hapus. Untuk surat keluar tersedia **Koreksi Data**, pembatalan langkah pengiriman, dan hapus. Koreksi tidak mengubah nomor urut. Alasannya wajib diisi dan tersimpan di garis waktu surat. Nomor surat yang dihapus tidak dipakai lagi.

**Memulihkan surat yang terhapus:** Admin membuka **Pengaturan**, **Surat Terhapus**, menekan **Pulihkan**, lalu mengisi alasannya. Surat kembali dengan nomor urut, status, pindaian, dan riwayat semula. Surat keluar tidak dapat dipulihkan jika nomornya sudah dipakai surat lain; pesannya menyebut surat itu.

## Log aktivitas

**Pengaturan**, **Log Aktivitas** (khusus Admin) memuat semua perubahan surat, upaya masuk yang berhasil dan gagal, keluar, serta perubahan pengaturan, unit, dan akun. Saring menurut petugas, jenis kegiatan, atau tanggal. Log tidak dapat diubah atau dihapus lewat SPORTA. Kata sandi tidak pernah dicatat.

## Pencadangan

- SPORTA membuat cadangan secara otomatis sekali sehari saat digunakan.
- Untuk mencadangkan saat itu juga: **Pengaturan**, **Pencadangan**, lalu **Cadangkan Sekarang**.
- 30 cadangan terakhir disimpan.
- **Simpan di hard disk eksternal.** Cadangan yang hanya ada di komputer ini ikut hilang jika komputer rusak.
- Berkas cadangan tidak dikunci dengan kata sandi dan berisi pindaian surat Rahasia. Simpan hard disknya di tempat aman.

## Pemulihan

Gunakan hanya jika data hilang atau rusak. Data yang ada sekarang akan diganti dengan isi cadangan.

1. Pastikan Laragon menyala, dan jangan ada yang memakai SPORTA.
2. Klik dua kali **Pulihkan SPORTA** di folder `C:\SPORTA`.
3. Seret berkas `SPORTA-(tanggal).zip` ke jendela hitam, lalu tekan Enter.
4. Periksa tanggal cadangan yang tampil. Ketik `PULIHKAN` dengan huruf besar, lalu tekan Enter.
5. Tunggu tulisan **Pemulihan selesai**, lalu buka SPORTA.

Sebelum mengganti, SPORTA menyimpan cadangan data yang ada sekarang.

**Pindah ke komputer baru:** pasang Laragon, salin seluruh folder `C:\SPORTA`, lalu ikuti langkah pemulihan di atas.

Agar pengisian otomatis dari pindaian juga berfungsi di komputer baru, pasang Tesseract 5.4 untuk Windows dari https://github.com/UB-Mannheim/tesseract/wiki dengan lokasi bawaan. Data bahasa Indonesianya sudah ada di `C:\SPORTA\tessdata` dan ikut tersalin. Periksa di **Pengaturan**, **Pembacaan Pindaian**. Tanpa Tesseract, SPORTA tetap berjalan, tetapi hanya PDF yang memiliki teks yang terbaca.

## Setelah SPORTA diperbarui

Jika versi baru menambah tabel, jalankan sekali di folder `C:\SPORTA` sebelum dipakai: `php artisan sporta:backup`, lalu `php artisan migrate --force`. Data yang ada tidak berubah.

## Jika terjadi masalah

| Masalah | Penyelesaian |
|---|---|
| Halaman tidak terbuka | Klik dua kali **Buka SPORTA** lagi. |
| Muncul pesan MySQL belum menyala | Tekan **Start All** di Laragon, tunggu sebentar, lalu tekan OK. |
| Lupa kata sandi | Admin membuka **Pengaturan**, **Akun Petugas**, lalu **Atur Ulang Kata Sandi**. Setelah masuk, ganti lagi di **Pengaturan**, **Akun Saya**. |
| Tidak dapat masuk setelah 5 kali salah | Tunggu sebentar sesuai pesan di layar. |
| Isian dari pindaian salah atau kosong | Ketik secara manual. Pindaian tetap tersimpan. Jika sering terjadi, pindai ulang dengan resolusi 300 dpi. |
| "Pembaca gambar belum terpasang" | Pasang Tesseract, lihat bagian **Pindah ke komputer baru**. |
| Pencadangan gagal | Pastikan hard disk eksternal terpasang, lalu tekan **Cadangkan Sekarang**. |
