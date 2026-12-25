# Kemajuan SPORTA

Laravel 10, Livewire 3, Tailwind 4, MySQL Laragon, dompdf untuk PDF, PhpSpreadsheet untuk Excel.
Semua aturan surat ada di `app/Services/LayananSurat.php`; tampilan hanya memanggilnya.

## Tahap
- [x] 1. Lingkungan, proyek, git, basis data, layout
- [x] 2. Tabel, model, login, hak akses, akun admin pertama
- [x] 3. Pengaturan dan unit
- [x] 4. Surat Masuk, scan, nomor urut
- [x] 5. Disposisi, Naikkan, Catat Hasil, Surat Turun, penerima
- [x] 6. Surat Keluar
- [x] 7. Rekap, Excel, ZIP, agenda, impor, dashboard
- [x] 8. Backup, keamanan, pengujian menyeluruh, panduan
- [x] Tambahan: surat keluar lengkap, tenggat, tindak lanjut, undangan, arsip (24/12/2026)
- [x] Lembar disposisi mengikuti bentuk yang dipakai dinas (contoh dari pengguna, 24/12/2026)
- [x] Tambahan: menu dan lonceng terbuka saat diarahkan mouse, fungsi dobel dirapikan (24/12/2026)
- [x] Tambahan: tampilan responsif 320 sampai 1920 px dan animasi satu irama (24/12/2026)
- [x] Tambahan: isi otomatis dari scan (24/12/2026)
- [x] PRD, Rencana pengembangan: Surat Terhapus (RB), Log Aktivitas (LA), pesan nomor (RN-1), pencarian isi scan (CS-1) (25/12/2026)
- [x] Tambahan di luar PRD, permintaan pengguna: unggah folder (`UnggahFolder`, `UnggahFolderController`, `GabungGambar`) (25/12/2026)
- [x] Tambahan, permintaan pengguna: hari libur (`HariLibur`), ganti password sendiri (`FormPassword`), peringatan undangan bentrok (`JadwalAcara`) (25/12/2026)
- [x] Permintaan pengguna: aksesibilitas WCAG 2.2 tingkat AA (26/12/2026)
- [ ] Menunggu keputusan dinas: AD-1, DS-1, NT-1, LM-1

## Isi otomatis dari scan
Kode: `app/Services/Baca/` (`PembacaanScan` mengatur folder dan proses, `PembacaScan` mengambil teks, `PengenalSurat` mencari isian).
Alat: Tesseract 5.4.0 (dipasang di `C:\Program Files\Tesseract-OCR`), `tessdata/ind.traineddata` dan `osd.traineddata` (tidak masuk git), `pdftotext` bawaan Git, dan pembaca PDF bawaan Windows lewat `skrip/pdf-ke-gambar.ps1`.

Ketepatan pada surat contoh fiktif, 5 isian per surat. "Benar" termasuk isian yang memang harus kosong.

| Kelompok | Surat | Benar | Terlewat | Salah |
|---|---|---|---|---|
| Baru, percobaan pertama (6 surat pertama) | 6 | 27 | 1 | 2 |
| Baru, percobaan pertama (6 surat berikutnya) | 6 | 28 | 1 | 1 |
| Semua, setelah kesalahan di atas diperbaiki | 22 | 108 | 2 | 0 |

- Angka yang paling jujur untuk surat baru adalah dua baris pertama: 55 dari 60. Ketiga isian yang salah tampil hijau (yakin), jadi yang hijau pun wajib diperiksa.
- Per isian pada 22 surat akhir: pengirim 22, tanggal 22, perihal 22, sifat 22, nomor 20. Dua nomor yang terlewat ada pada scan buram dan dibiarkan kosong.
- Dari yang benar dan terisi, 18 tampil kuning, terutama perihal (10).
- Semua contoh dibuat dengan komputer. Surat asli dengan stempel, tanda tangan, tulisan tangan, dan kop bergambar belum diuji.
- Mengukur ulang: `php tests/BacaScan/buat.php <folder>`, lalu `bash tests/BacaScan/ukur.sh <folder> setel` (atau `uji`, `buta`).

Keputusan:
- Gambar dibaca dua kali dengan cara berbeda. Hanya hasil yang sama yang boleh hijau.
- Tulisan di dalam gambar logo (di samping judul kop) tidak dihitung sebagai pengirim. Diperbaiki 24/12/2026 dari satu surat asli, `1683.pdf`; pengirim pada 22 contoh lama tetap 22 benar.
- Nama kota atau kabupaten dari baris "Pemerintah ..." ditambahkan pada dinas dan badan, supaya dinas antardaerah tidak tertukar.
- Untuk sekolah, kelurahan, dan kecamatan dipakai nama paling spesifik tanpa nama daerah.
- Memilih file lain mengosongkan isian dari scan sebelumnya yang belum diperiksa.
- SPORTA belum mengendalikan mesin scan langsung, jadi "hasil scan dipakai" berarti file scan dipilih di form.
- Hasil baca dan pratinjau hanya untuk petugas yang memilih file, Admin lain pun tidak.

## Hasil pengujian (24 dan 25/12/2026)
- Tes otomatis: 81 tes, lulus semua, sekitar 1,5 menit. Sekali, proses PHP bagian Akses berhenti mendadak sebelum memberi hasil; saat diulang empat kali selalu lulus. Jalankan dengan `bash tes.sh` (hanya memakai basis data berakhiran `_test`, dari `sporta_test` sampai `sporta_k_test`).
- Backup dari versi sebelum kolom baru dapat dipulihkan; susunan tabelnya diperbarui otomatis.
- Pemulihan backup: isi tujuh tabel dan 28 scan sama dengan aslinya; berhasil juga saat basis data belum ada.
- Empat proses mencatat 100 surat bersamaan: 100 nomor berurutan, tidak ada yang gagal.
- Browser: 1024, 1366, dan 1920 px; akun Admin dan Umum; keluar otomatis; latar foto (foto uji buatan, sudah dibuang).
- PDF: lebar kolom, nomor halaman, dan perihal sangat panjang. Agenda 1.000 surat selesai dalam sekitar 19 detik.
- Tanpa internet: semua huruf, gaya, dan skrip berasal dari komputer ini. Diperiksa dari alamat berkasnya, belum dengan mencabut jaringan.

- Aksesibilitas (26/12/2026): `AksesibilitasTest` membuka semua halaman dan memeriksa nama isian, tombol, id kembar, tabel, pesan kesalahan, dan kontras warna; tes ini terbukti gagal bila tampilannya sengaja dirusak. Di browser: kontras, ukuran sasaran klik, lebar 320 px, dan jarak huruf WCAG 1.4.12 diukur dengan skrip buatan sendiri: semua halaman pada 1366 px, sebagian besar juga pada 320 px, dan 10 form lewat perintah buka otomatis (yang dilihat langsung hanya form surat masuk). Alur keyboard dicoba untuk login, form surat masuk, dialog sesi, lonceng, menu, dan laci HP.

## Belum diuji
- Aksesibilitas dengan pembaca layar sungguhan (NVDA atau Narator) dan oleh pengguna difabel. Belum ada audit atau sertifikat resmi.
- PDF cetakan belum memenuhi WCAG: dompdf tidak dapat membuat PDF bertanda (tagged). Scan surat hanya berupa gambar.
- Pada lebar 320 px dengan jarak huruf diperbesar sekaligus, detail surat dapat digeser 6 px ke samping.
- Isi otomatis dari scan pada surat asli.
- Printer sungguhan dan file Excel lama milik dinas.
- Membuka hasil ekspor di Microsoft Excel (baru dibuka kembali dengan kode).
- Menyala otomatis setelah Windows dimulai ulang (pintasannya sudah diuji di folder percobaan).
- Klik dua kali ketiga file `.bat`; yang diuji adalah skrip di dalamnya.

## Keputusan
- Ganti Password ada di Pengaturan, tab Akun Saya, bukan di menu kiri (26/12/2026, permintaan pengguna). Pengaturan tetap khusus Admin; petugas Umum membuka `/akun-saya` (`HalamanAkun`) lewat menu Pengaturan yang sama.
- Surat Terhapus dan Log Aktivitas juga tab di Pengaturan (26/12/2026, permintaan pengguna); alamat lamanya dialihkan. Daftar di dalam tab memakai nama halaman sendiri (`hal_terhapus`, `hal_log`) supaya nomor halamannya tidak saling terbawa.
- Aksesibilitas: id isian dibuat `id_isian()` (nama form + nama isian) karena satu halaman memuat beberapa form dengan nama isian yang sama. Isian baru memakai `<x-isian>` (`jenis="textarea"` atau `"select"`), supaya label, tanda wajib, bantuan, dan pesan kesalahannya terhubung sendiri.
- Tulisan di atas foto harus punya alas (`.kembali`, `.kartu`, `.kartu-hijau`). Warna baru diperiksa `AksesibilitasTest`: 4,5:1 untuk tulisan, 3:1 untuk tepi isian dan garis fokus. `emas-tua` dipakai bila emas harus terlihat di atas putih.
- `x-pil` adalah kelompok tombol (`aria-pressed`), bukan tab. Tombol kalender tidak ikut urutan Tab supaya mengisi form tetap cepat; gantinya panah bawah.
- Halaman login ikut diubah sedikit untuk WCAG: tepi isian dan garis fokus lebih jelas, dan form dapat digulir di layar pendek.
- Hari libur hanya memengaruhi surat tertahan (`HariKerja::lewat`), bukan tenggat. Tabelnya hanya berisi Senin sampai Jumat, supaya hari tidak dikurangi dua kali.
- Lama acara tidak dicatat, jadi bentrok berarti orang yang sama dengan jarak mulai di bawah 120 menit atau jam yang kosong. Nama dicocokkan tanpa sapaan dan gelar, dan hasilnya peringatan, bukan larangan. Surat Rahasia yang tidak boleh dilihat petugas tidak disebut, karena peringatannya bisa dipakai menebak isinya.
- Log Aktivitas menggabungkan `riwayat_surat`, `riwayat_surat_keluar`, dan `log_aktivitas` saat dibaca; perubahan surat tidak disalin dua kali. `log_aktivitas` hanya untuk kegiatan di luar surat, dan modelnya menolak perubahan dan penghapusan. Orang yang bisa membuka MySQL langsung tetap dapat mengubahnya.
- Login gagal dengan username yang tidak dikenal dicatat tanpa menuliskan username-nya, karena bisa jadi itu password yang salah tempat.
- Pesanan nomor ada di tabel sendiri (`pesanan_nomor`), jadi daftar, rekap, dan agenda surat keluar tidak berisi surat kosong. Semua petugas dapat memesan dan melengkapi; membatalkan hanya Admin dengan alasan, seperti pembatalan lain.
- Isi scan disimpan di `isi_scan` menurut alamat filenya, jadi scan yang diganti dibaca lagi dengan sendirinya. Hanya scan surat yang dibaca, bukan scan disposisi atau tanda terima. Pencariannya wajib lewat `terlihat()` supaya isi surat Rahasia terlindungi.
- Isi scan, termasuk milik surat Rahasia, tersimpan sebagai teks di basis data dan di backup, seperti scannya sendiri.
- Pelengkapan 24/12/2026 (permintaan pengguna) melampaui `PROMPT-SPORTA.md`. Kolom baru ada di migrasi `2026_12_24_000001_lengkapi_surat`.
- Status surat masuk tetap lima. Tindak lanjut dipantau terpisah lewat `perlu_tindak`, dan dianggap selesai bila dicatat petugas atau ada surat keluar yang membalasnya. Balasan yang dihapus membukanya lagi.
- Isi surat Rahasia disamarkan lewat `BisaRahasia::tampil()`. Tampilan baru wajib memakainya, bukan kolomnya langsung. Pencarian juga mengecualikannya.
- Excel surat masuk tetap delapan kolom karena dipakai juga untuk impor. Excel surat keluar ditambah enam kolom di kanan.
- Batas lebar: di bawah 1024 px tabel `tabel-kartu` menjadi kartu (nama kolom dari `data-l`), di bawah 768 px menu menjadi laci, di bawah 640 px form satu kolom dan naik dari bawah.
- Semua gerakan memakai `--lekuk`, `--cepat`, `--sedang`, dan `--lambat` di `app.css`. Arah antar halaman (`data-arah`) dihitung di `app.js` dari urutan menu. Menu baru perlu ditambahkan ke daftar `MENU` di sana.
- Surat yang sudah tampil di Tenggat tidak diulang di Surat tertahan (lonceng) dan Perlu perhatian (Dashboard).
- Excel surat keluar hanya diunduh dari Rekap & Excel. Rute `ekspor.keluar` masih menerima semua saringan bila tombol di daftarnya ingin dikembalikan.
- Lembar disposisi: KODE dan NOMOR sama-sama berisi nomor surat (permintaan pengguna). Indeks, tanggal penyelesaian, lampiran, penerusan, dan instruksi ditulis tangan. Ini menggantikan bagian 5.3 `PROMPT-SPORTA.md`.
- Nomor surat masuk boleh kosong (keputusan pengguna, 24/12/2026), disimpan sebagai teks kosong. Peringatan surat kembar lalu memakai pengirim dan tanggal surat.
- Belum diputuskan dinas: disposisi ke lebih dari satu bidang, dan format resmi nomor surat keluar.
- PHP Laragon 8.1 hanya mendukung sampai Laravel 10, yang tidak lagi mendapat perbaikan keamanan. `composer audit` melaporkan sekitar 38 catatan. Risikonya dikurangi karena SPORTA hanya melayani komputer ini. Saran: naikkan PHP dan Laravel di kemudian hari.
- Memakai `http://127.0.0.1:8000` lewat PHP Laragon, bukan `sporta.test`, supaya pengaturan Laragon tidak berubah dan jaringan lain tidak dapat membuka SPORTA.
- Logo kota belum tersedia. Ikon amplop dipakai sementara, juga di kop cetakan.
- Tampilan setelah login bergaya kaca (24/12/2026, permintaan pengguna, menggantikan warna padat di spesifikasi). Susunan halaman dan fungsinya tetap. Latarnya `resources/img/latar-kaca.jpg`, pemandangan login yang sudah diburamkan di dalam filenya, jadi kartu tidak perlu efek kabur yang berat. Kontras teks terendah dihitung minimal 4,5:1.
- Menu kiri selalu kecil dan melebar di atas halaman saat diarahkan mouse. Tombol pengecilnya dihapus (24/12/2026, permintaan pengguna), kecuali di bawah 768 piksel karena di sana menunya tersembunyi.
- Tampilan dirapikan (24/12/2026, permintaan pengguna): kaca dibuat pekat supaya tulisan terbaca, sudut kartu 16px dan tombol 10px, huruf paling tebal 600, tanpa huruf besar semua. Aturan tombolnya diganti di bawah.
- Tampilan dipoles (26/12/2026, permintaan pengguna, termasuk login). Tombol hijau penuh hanya untuk tombol utama halaman; di baris tabel, langkah berikutnya memakai `tombol-kedua` dan aksi lain `tombol-teks`, tanpa ikon. Tinggi tombol 40px dan 32px (`tombol-kecil`), isian 40px. Tebal 600 hanya untuk judul halaman, judul dialog, dan angka besar; lainnya 400 atau 500. Saat diarahkan mouse hanya warna yang berubah. Keterangan satu kalimat tanpa titik, beberapa kalimat memakai titik. Bayangan netral. Di login, judul dan ikonnya polos; pemandangan dan gelombangnya tetap.
- Tata letak disamakan dengan wireframe (25/12/2026, permintaan pengguna): di detail surat, Garis waktu dan Khusus Admin pindah ke bawah scan; di bawah 1024 piksel keduanya tetap paling bawah. Kartu Pengaturan selebar halaman. Aturan dan data tidak berubah.
- Halaman depan `/beranda` untuk tamu (26/12/2026, permintaan pengguna, susunan dari wireframe-nya): `BerandaController` (isi panduan dan perjalanan), `beranda.blade.php`, `beranda.css`, `beranda.js`, dan `<x-gambar>` untuk semua ilustrasinya. Berdiri sendiri seperti login. Tidak menampilkan data surat; hanya nama bidang aktif. Geraknya di dalam gambar mulai lewat kelas `hidup`, berhenti lewat `jeda` di `html`, dan mati bila Windows disetel tanpa animasi. Dipadatkan (26/12/2026, permintaan pengguna) dari sekitar 5 menjadi 3 layar laptop: semua bidang dan semua panduan langsung terlihat, jadi tombol "Lihat semua" dan "Panduan lainnya" dihapus. Ukurannya dibesarkan lagi untuk laptop (26/12/2026, permintaan pengguna) lewat blok `min-width: 1200px` di `depan.css`, `beranda.css`, dan `login.css`, dengan patokan 1536 x 750 (1920 x 1080, skala Windows 125%): pembuka mengisi satu layar, isi selebar 1344px, huruf 17px. Di bawah 1200px tidak berubah.
- Halaman depan disamakan lagi dengan wireframe pengguna (26/12/2026), menggantikan versi padat di atas: 4 kartu bidang dengan tombol "Lihat semua bidang", 1 panduan besar dan 3 kecil dengan "Panduan lainnya", pita cari di tengah tanpa ombak, kaki 4 kolom dengan bilah gelap. Di ponsel tombolnya pindah ke bawah isi, kartu bidang digeser ke samping, dan saringannya menjadi pilihan. Jangan dipadatkan lagi tanpa permintaan.
- Halaman depan, Masuk, dan Daftar disambung (26/12/2026, permintaan pengguna): kepala `<x-kepala-depan>`, `depan.css`, dan `gelombang.js` dipakai bersama. Tautan `data-gelombang` menutup layar dengan gelombang, dan halaman berikutnya mengangkatnya lewat `sessionStorage.gelombang`. Tombol Masuk langsung ke form; layar pembuka "Medan untuk Semua" dari `contoh-login.html` dihapus, slogannya pindah ke kaki halaman depan.
- Pendaftaran sendiri `/daftar` (26/12/2026, permintaan pengguna, menambah bagian 5.1 `PROMPT-SPORTA.md`): akun dibuat nonaktif dengan `users.menunggu`, role selalu Umum, dan baru dapat dipakai setelah Admin menekan Setujui di Akun Petugas. Tolak menghapus akunnya, hanya selama masih menunggu. Paling banyak 5 pendaftaran per 10 menit dan 20 yang menunggu.
- Bahasa dibakukan (26/12/2026, permintaan pengguna), menggantikan istilah tampilan di `PROMPT-SPORTA.md`: Naikkan = Ajukan, Naik = Diajukan, Lantai 2 = Pimpinan, Surat Turun = Didisposisikan (status) dan Pengantaran Surat (menu), ACC = Disetujui, scan = pindaian, file = berkas, username = nama pengguna, password = kata sandi, backup = cadangan, dashboard = dasbor. Nama di kode, basis data, rute, dan perintah tidak berubah. Impor Excel tetap menerima "Tidak ACC". Riwayat lama tidak diubah di basis data, hanya ditampilkan lewat `teks_riwayat()`. Lembar disposisi tetap mengikuti formulir dinas.
- Halaman login awalnya disalin dari `contoh-login.html` milik pengguna (24/12/2026). Yang tersisa pemandangannya, `resources/img/lapangan.jpg`. Warnanya sekarang ikut `warna.css`.
- Logo: unggahan di Pengaturan, lalu `logo-medan.*` dan `logo-dispora.*` di folder SPORTA (tidak masuk git). Di halaman login, logo yang tidak ada disembunyikan. Di kop cetakan, tanpa logo Pemko tetap dipakai ikon amplop seperti sebelumnya. Kedua file dibuat dari gambar kiriman pengguna 24/12/2026. Atas permintaan pengguna, latar putih dan hitamnya dihapus dan pinggir kosong logo Dispora dibuang; aslinya disimpan sebagai `logo-medan.asli.png` dan `logo-dispora.asli.png`. Untuk PDF, logo transparan ditempel ke putih dulu supaya cetak tetap cepat.
- Foto unggahan di Pengaturan, atau `gedung-dispora.*`, menggantikan pemandangan bawaan. `latar-login.png` tidak dipakai lagi.
- Surat keluar memakai isian Kode; nomor disarankan dengan pola `kode / nomor / DISPORA / tahun`.
- Penerima baru dapat dicatat setelah surat ditandai diantar. Pembatalan langkah menganggap "diantar" sebagai satu langkah.
- Admin dapat mengoreksi data dan menghapus surat dengan alasan. Nomornya tidak dipakai ulang.
- Impor: baris yang punya penerima tetapi tidak punya disposisi unit ditandai bermasalah. Lama diam surat impor dihitung dari tanggal masuk.
- Percobaan login yang gagal dibatasi menurut alamat komputer.
- Backup tidak dikunci password dan memuat scan Rahasia.

## Perlu diketahui
- MySQL Laragon menerima koneksi dari jaringan, tetapi `root` (tanpa password) hanya boleh masuk dari komputer ini. Satu-satunya akun yang boleh masuk dari jaringan, `admin_user`, tidak punya hak ke data mana pun. Keadaan ini sudah ada sebelumnya dan tidak diubah.
- Siapa pun yang memakai komputer ini dapat membaca data lewat MySQL. Kunci Windows dengan password.
- Basis data `sporta_test`, `sporta_b_test`, `sporta_c_test` sampai `sporta_g_test` hanya untuk tes. `sporta_demo` berisi surat contoh untuk `skrip/demo.ps1`.
