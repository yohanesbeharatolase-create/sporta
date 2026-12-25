<?php

/* Surat fiktif. 'setel' dipakai saat menyetel pembaca. 'uji' semula hanya untuk mengukur, lalu dua kesalahannya
   diperbaiki. 'buta' dibuat sesudah itu dan tidak dipakai menyetel. */

$kop = fn (array $baris, string $alamat, string $logo = '') => '<table width="100%"><tr><td width="12%">'.$logo.'</td><td align="center">'
    .implode('', array_map(fn ($b, $i) => '<div style="font-size:'.($i === count($baris) - 1 ? 16 : 13).'pt;font-weight:bold">'.$b.'</div>', $baris, array_keys($baris)))
    .'<div style="font-size:9pt">'.$alamat.'</div></td><td width="12%"></td></tr></table><hr>';
$logo = '<div style="width:18mm;height:18mm;border:2pt solid #333;border-radius:9mm"></div>';
$kepala = fn (array $kiri, string $tanggal, string $kepada = 'Kepada Yth.<br>Kepala Dinas Pemuda dan Olahraga<br>Kota Medan<br>di Medan') => '<table width="100%"><tr><td width="60%" valign="top"><table>'
    .implode('', array_map(fn ($k, $v) => "<tr><td valign=\"top\" width=\"22%\">$k</td><td valign=\"top\" width=\"4%\">:</td><td>$v</td></tr>", array_keys($kiri), $kiri))
    ."</table></td><td valign=\"top\">$tanggal<br><br>$kepada</td></tr></table><br>";
$isi = '<p style="text-indent:12mm">Dengan hormat, sehubungan dengan program pembinaan olahraga tahun ini, bersama surat ini kami sampaikan permohonan kepada Bapak/Ibu untuk berkenan memberikan dukungan sebagaimana dimaksud.</p>';
$tutup = '<p style="text-indent:12mm">Demikian surat ini kami sampaikan, atas perhatian dan kerja sama Bapak/Ibu kami ucapkan terima kasih.</p>';
$ttd = fn (string $j, string $n) => "<table width=\"100%\"><tr><td width=\"55%\"></td><td>$j,<br><br><br><br><b>$n</b></td></tr></table>";
$acara = fn (string $t) => "<table style=\"margin-left:12mm\"><tr><td>Hari/Tanggal</td><td>: $t</td></tr><tr><td>Pukul</td><td>: 09.00 WIB s.d. selesai</td></tr><tr><td>Tempat</td><td>: Aula Contoh, Medan</td></tr></table>";
$banyak = fn (int $n) => str_repeat('<p style="text-indent:12mm">Kegiatan ini melibatkan pelatih, atlet, dan pengurus cabang olahraga dari seluruh kecamatan. Setiap peserta diwajibkan membawa perlengkapan masing-masing dan mengikuti seluruh rangkaian kegiatan sesuai jadwal yang telah ditetapkan oleh panitia.</p>', $n);

return [
    /* ---------- Untuk menyetel ---------- */
    'pdf-berteks' => ['kelompok' => 'setel', 'jenis' => 'teks', 'halaman' => [
        $kop(['PEMERINTAH KOTA MEDAN', 'DINAS PENDIDIKAN'], 'Jalan Contoh No. 1 Medan 20123, Telp. (061) 000000', $logo).$kepala(['Nomor' => '421.3/1187/DISDIK/2026', 'Sifat' => 'Penting', 'Lampiran' => '1 (satu) berkas', 'Hal' => 'Permohonan Data Atlet Pelajar'], 'Medan, 3 Desember 2026').$isi.$tutup.$ttd('Kepala Dinas', 'Contoh Nama, S.Pd.')],
        'harap' => ['pengirim' => 'Dinas Pendidikan Kota Medan', 'nomor_surat' => '421.3/1187/DISDIK/2026', 'tanggal_surat' => '2026-12-03', 'perihal' => 'Permohonan Data Atlet Pelajar', 'sifat' => 'penting']],
    'hasil-scan' => ['kelompok' => 'setel', 'jenis' => 'scan', 'halaman' => [
        $kop(['KARANG TARUNA', 'KELURAHAN SUKA MAJU'], 'Jl. Contoh Gang Damai No. 7 Medan, HP 0800-0000-0000').$kepala(['Nomor' => '017/KT-SM/XI/2026', 'Lampiran' => '-', 'Perihal' => 'Peminjaman Lapangan Futsal'], 'Medan, 23 November 2026').$isi.$tutup.$ttd('Ketua', 'Contoh Ketua')],
        'harap' => ['pengirim' => 'Karang Taruna Kelurahan Suka Maju', 'nomor_surat' => '017/KT-SM/XI/2026', 'tanggal_surat' => '2026-11-23', 'perihal' => 'Peminjaman Lapangan Futsal']],
    'scan-miring' => ['kelompok' => 'setel', 'jenis' => 'scan', 'putar' => 4.2, 'halaman' => [
        $kop(['PEMERINTAH KOTA MEDAN', 'KECAMATAN MEDAN CONTOH'], 'Jalan Teladan Nomor 10 Medan, Kode Pos 20217', $logo).$kepala(['Nomor' => '005/0342', 'Sifat' => 'Segera', 'Lampiran' => '1 lembar', 'Hal' => 'Undangan Rapat Koordinasi'], 'Medan, 7 Desember 2026').$isi.$acara('Kamis, 17 Desember 2026').$tutup.$ttd('Camat', 'Contoh Camat, S.STP')],
        'harap' => ['pengirim' => 'Kecamatan Medan Contoh', 'nomor_surat' => '005/0342', 'tanggal_surat' => '2026-12-07', 'perihal' => 'Undangan Rapat Koordinasi', 'sifat' => 'segera']],
    'dua-halaman' => ['kelompok' => 'setel', 'jenis' => 'scan', 'halaman' => [
        $kop(['YAYASAN BINA RAGA CONTOH'], 'Jl. Melati No. 21 Medan, email: info@contoh.test').'<p align="center"><b><u>SURAT PERMOHONAN</u></b><br>Nomor : 88/YBRC/12/2026</p><p>Perihal : Bantuan Peralatan Senam</p><p>Kepada Yth.<br>Kepala Dinas Pemuda dan Olahraga Kota Medan<br>di Medan</p>'.$isi.$banyak(4),
        $banyak(2).$tutup.'<table width="100%"><tr><td width="55%"></td><td>Medan, 10 Desember 2026<br>Ketua Yayasan,<br><br><br><br><b>Contoh Pimpinan</b></td></tr></table>'],
        'harap' => ['pengirim' => 'Yayasan Bina Raga Contoh', 'nomor_surat' => '88/YBRC/12/2026', 'tanggal_surat' => '2026-12-10', 'perihal' => 'Bantuan Peralatan Senam']],
    'perihal-panjang' => ['kelompok' => 'setel', 'jenis' => 'scan', 'halaman' => [
        $kop(['KOMITE OLAHRAGA NASIONAL INDONESIA', '(KONI) KOTA MEDAN'], 'Jalan Stadion Contoh Medan, Telepon 061-000111', $logo).$kepala(['Nomor' => '245/KONI-MDN/XII/2026', 'Lampiran' => '2 (dua) lembar', 'Perihal' => 'Permohonan Dukungan Anggaran dan Penggunaan Sarana Olahraga untuk Pemusatan Latihan Atlet Menuju Pekan Olahraga Provinsi Tahun 2027'], 'Medan, 14 Desember 2026').$isi.$tutup.$ttd('Ketua Umum', 'Contoh Ketua Umum')],
        'harap' => ['pengirim' => 'Komite Olahraga Nasional Indonesia (KONI) Kota Medan', 'nomor_surat' => '245/KONI-MDN/XII/2026', 'tanggal_surat' => '2026-12-14', 'perihal' => 'Permohonan Dukungan Anggaran dan Penggunaan Sarana Olahraga untuk Pemusatan Latihan Atlet Menuju Pekan Olahraga Provinsi Tahun 2027']],
    'tanpa-nomor' => ['kelompok' => 'setel', 'jenis' => 'scan', 'halaman' => [
        $kop(['SANGGAR SENAM CERIA CONTOH'], 'Jl. Kenanga No. 3 Medan, WA 0811-0000-000').$kepala(['Lampiran' => '-', 'Hal' => 'Izin Senam Bersama'], 'Medan, 1 Desember 2026').$isi.'<p>Kontak panitia: No. HP 0811-0000-000</p>'.$tutup.$ttd('Pengelola', 'Contoh Pengelola')],
        'harap' => ['pengirim' => 'Sanggar Senam Ceria Contoh', 'nomor_surat' => null, 'tanggal_surat' => '2026-12-01', 'perihal' => 'Izin Senam Bersama']],
    'tanggal-acara' => ['kelompok' => 'setel', 'jenis' => 'scan', 'halaman' => [
        $kop(['PERSATUAN BULU TANGKIS CONTOH'], 'Jalan Smes No. 9 Medan 20111').$kepala(['No' => '31/PBC/XII/2026', 'Hal' => 'Undangan Pembukaan Turnamen'], 'Medan, 15-12-2026').$isi.$acara('Sabtu, 26 Desember 2026').'<p>Pendaftaran ditutup tanggal 20/12/2026.</p>'.$tutup.$ttd('Ketua Panitia', 'Contoh Panitia')],
        'harap' => ['pengirim' => 'Persatuan Bulu Tangkis Contoh', 'nomor_surat' => '31/PBC/XII/2026', 'tanggal_surat' => '2026-12-15', 'perihal' => 'Undangan Pembukaan Turnamen']],
    'scan-buram' => ['kelompok' => 'setel', 'jenis' => 'scan', 'buram' => 3, 'dpi' => 130, 'halaman' => [
        $kop(['PEMERINTAH KOTA MEDAN', 'INSPEKTORAT'], 'Jalan Periksa No. 4 Medan 20112', $logo).$kepala(['Nomor' => '700/0921/INSP/2026', 'Sifat' => 'Rahasia', 'Hal' => 'Permintaan Data Tindak Lanjut'], 'Medan, 9 Desember 2026').$isi.$tutup.$ttd('Inspektur', 'Contoh Inspektur')],
        'harap' => ['pengirim' => 'Inspektorat Kota Medan', 'nomor_surat' => '700/0921/INSP/2026', 'tanggal_surat' => '2026-12-09', 'perihal' => 'Permintaan Data Tindak Lanjut', 'sifat' => 'rahasia']],
    'scan-terbalik' => ['kelompok' => 'setel', 'jenis' => 'foto', 'putar' => 180, 'halaman' => [
        $kop(['KWARTIR CABANG GERAKAN PRAMUKA', 'KOTA MEDAN'], 'Jalan Tunas No. 12 Medan', $logo).$kepala(['Nomor' => '112/02.07-A', 'Lampiran' => '1 berkas', 'Hal' => 'Permohonan Narasumber'], 'Medan, 30 November 2026').$isi.$tutup.$ttd('Ketua', 'Contoh Kwartir')],
        'harap' => ['pengirim' => 'Kwartir Cabang Gerakan Pramuka Kota Medan', 'nomor_surat' => '112/02.07-A', 'tanggal_surat' => '2026-11-30', 'perihal' => 'Permohonan Narasumber']],
    'kertas-abu' => ['kelompok' => 'setel', 'jenis' => 'foto', 'pudar' => true, 'putar' => -2.5, 'halaman' => [
        $kop(['SMP NEGERI 99 MEDAN'], 'Jl. Pelajar No. 99 Medan 20216, laman: contoh.test', $logo).$kepala(['Nomor' => '420/215/SMPN99/2026', 'Lampiran' => '-', 'Hal' => 'Peminjaman Gelanggang Remaja'], 'Medan, 2 Desember 2026').$isi.$tutup.$ttd('Kepala Sekolah', 'Contoh Kepsek, M.Pd.')],
        'harap' => ['pengirim' => 'SMP Negeri 99 Medan', 'nomor_surat' => '420/215/SMPN99/2026', 'tanggal_surat' => '2026-12-02', 'perihal' => 'Peminjaman Gelanggang Remaja']],

    /* ---------- Hanya untuk mengukur ---------- */
    'uji-tanggal-di-bawah-nomor' => ['kelompok' => 'uji', 'jenis' => 'scan', 'huruf' => 'serif', 'putar' => 1.3, 'halaman' => [
        $kop(['KEMENTERIAN AGAMA REPUBLIK INDONESIA', 'KANTOR KOTA MEDAN'], 'Jalan Sentosa No. 5 Medan 20232; Telepon (061) 000222', $logo).'<table><tr><td>Nomor</td><td>: B-1820/Kk.02.15/12/2026</td></tr><tr><td>Tanggal</td><td>: 08 Desember 2026</td></tr><tr><td>Sifat</td><td>: Biasa</td></tr><tr><td>Hal</td><td>: Pemberitahuan Jalan Sehat Kerukunan</td></tr></table><p>Yth. Kepala Dinas Pemuda dan Olahraga Kota Medan</p>'.$isi.$acara('Minggu, 20 Desember 2026').$tutup.$ttd('Kepala', 'Contoh Kepala')],
        'harap' => ['pengirim' => 'Kementerian Agama Republik Indonesia Kantor Kota Medan', 'nomor_surat' => 'B-1820/Kk.02.15/12/2026', 'tanggal_surat' => '2026-12-08', 'perihal' => 'Pemberitahuan Jalan Sehat Kerukunan', 'sifat' => 'biasa']],
    'uji-universitas' => ['kelompok' => 'uji', 'jenis' => 'teks', 'huruf' => 'serif', 'halaman' => [
        $kop(['UNIVERSITAS CONTOH SUMATERA', 'FAKULTAS ILMU KEOLAHRAGAAN'], 'Jalan Kampus Raya, Medan Estate 20221', $logo).$kepala(['Nomor' => '1450/UN77.6/PM/2026', 'Lamp.' => '1 (satu) eks.', 'Hal' => 'Permohonan Izin Penelitian Mahasiswa a.n. Contoh Mahasiswa'], '11 Desember 2026').$isi.$tutup.$ttd('Dekan', 'Prof. Contoh')],
        'harap' => ['pengirim' => 'Fakultas Ilmu Keolahragaan', 'nomor_surat' => '1450/UN77.6/PM/2026', 'tanggal_surat' => '2026-12-11', 'perihal' => 'Permohonan Izin Penelitian Mahasiswa a.n. Contoh Mahasiswa']],
    'uji-perusahaan' => ['kelompok' => 'uji', 'jenis' => 'foto', 'putar' => 90, 'halaman' => [
        '<div style="font-size:18pt;font-weight:bold">PT SARANA RAGA CONTOH</div><div style="font-size:9pt">Kompleks Niaga Blok C-7, Jalan Usaha, Medan | www.contoh.test</div><hr><p>Medan, 16/12/2026</p><p>No. : 0078/SRC-MKT/2026<br>Hal : Penawaran Kerja Sama Pengadaan Alat Fitnes</p><p>Kepada Yth.<br>Bapak Kepala Dinas Pemuda dan Olahraga Kota Medan</p>'.$isi.'<p>Menindaklanjuti surat Nomor 005/7712 tanggal 1 Desember 2026, kami siap hadir.</p>'.$tutup.'<p>Hormat kami,<br><br><br>Contoh Direktur</p>'],
        'harap' => ['pengirim' => 'PT Sarana Raga Contoh', 'nomor_surat' => '0078/SRC-MKT/2026', 'tanggal_surat' => '2026-12-16', 'perihal' => 'Penawaran Kerja Sama Pengadaan Alat Fitnes']],
    'uji-nomor-kosong' => ['kelompok' => 'uji', 'jenis' => 'scan', 'halaman' => [
        $kop(['PEMERINTAH PROVINSI SUMATERA UTARA', 'DINAS KESEHATAN'], 'Jalan Sehat No. 41 Medan 20239', $logo).$kepala(['Nomor' => '400.7/ &nbsp; &nbsp; &nbsp; &nbsp; /DINKES/2026', 'Sifat' => 'Segera', 'Lampiran' => '-', 'Hal' => 'Permintaan Data Kesehatan Atlet dan Pelatih pada Pusat Latihan Daerah'], 'Medan, &nbsp; &nbsp; &nbsp; &nbsp; Desember 2026').$isi.$tutup.$ttd('Kepala Dinas', 'dr. Contoh')],
        'harap' => ['pengirim' => 'Dinas Kesehatan Provinsi Sumatera Utara', 'nomor_surat' => null, 'tanggal_surat' => null, 'perihal' => 'Permintaan Data Kesehatan Atlet dan Pelatih pada Pusat Latihan Daerah', 'sifat' => 'segera']],
    'uji-klub-buram' => ['kelompok' => 'uji', 'jenis' => 'foto', 'buram' => 2, 'dpi' => 150, 'pudar' => true, 'halaman' => [
        $kop(['KLUB SEPAK BOLA GARUDA CONTOH'], 'Sekretariat: Jl. Lapangan No. 11 Medan').$kepala(['Nomor' => '09/KSB-GC/XII/2026', 'Lampiran' => 'Proposal', 'Perihal' => 'Permohonan Rekomendasi Turnamen Usia Dini'], 'Medan, 12 Desember 2026').$isi.$tutup.$ttd('Ketua', 'Contoh Ketua Klub')],
        'harap' => ['pengirim' => 'Klub Sepak Bola Garuda Contoh', 'nomor_surat' => '09/KSB-GC/XII/2026', 'tanggal_surat' => '2026-12-12', 'perihal' => 'Permohonan Rekomendasi Turnamen Usia Dini']],
    'uji-kelurahan' => ['kelompok' => 'uji', 'jenis' => 'scan', 'huruf' => 'serif', 'putar' => -3, 'halaman' => [
        $kop(['PEMERINTAH KOTA MEDAN', 'KECAMATAN MEDAN CONTOH', 'KELURAHAN MEKAR SARI'], 'Jalan Mekar No. 2 Medan 20219', $logo).$kepala(['Nomor' => '426/88/MS/XII/2026', 'Sifat' => 'Biasa', 'Lampiran' => '1 (satu) lembar', 'Hal' => 'Usulan Perbaikan Lapangan Voli'], 'Medan, 4 Desember 2026').$isi.$tutup.$ttd('Lurah', 'Contoh Lurah, S.Sos')],
        'harap' => ['pengirim' => 'Kelurahan Mekar Sari', 'nomor_surat' => '426/88/MS/XII/2026', 'tanggal_surat' => '2026-12-04', 'perihal' => 'Usulan Perbaikan Lapangan Voli', 'sifat' => 'biasa']],

    /* ---------- Dibuat setelah pembaca selesai disetel ---------- */
    'buta-sma-provinsi' => ['kelompok' => 'buta', 'jenis' => 'scan', 'putar' => 2.1, 'halaman' => [
        $kop(['PEMERINTAH PROVINSI SUMATERA UTARA', 'DINAS PENDIDIKAN', 'SMA NEGERI 88 MEDAN'], 'Jalan Ilmu No. 88 Medan 20147, Telp. (061) 000333', $logo).$kepala(['Nomor' => '421.3/304/SMAN88/XII/2026', 'Lampiran' => '1 (satu) lembar', 'Perihal' => 'Mohon Izin Penggunaan Stadion Mini untuk Pertandingan Persahabatan Antarsekolah'], 'Medan, 21 Desember 2026').$isi.$acara('Rabu, 30 Desember 2026').$tutup.$ttd('Kepala Sekolah', 'Contoh Kepala, M.Si.')],
        'harap' => ['pengirim' => 'SMA Negeri 88 Medan', 'nomor_surat' => '421.3/304/SMAN88/XII/2026', 'tanggal_surat' => '2026-12-21', 'perihal' => 'Mohon Izin Penggunaan Stadion Mini untuk Pertandingan Persahabatan Antarsekolah']],
    'buta-kabupaten' => ['kelompok' => 'buta', 'jenis' => 'scan', 'huruf' => 'serif', 'halaman' => [
        $kop(['PEMERINTAH KABUPATEN DELI SERDANG', 'DINAS KEPEMUDAAN DAN OLAHRAGA'], 'Jalan Contoh Pemuda No. 8 Lubuk Pakam 20511', $logo).$kepala(['Nomor' => '426.2/771/DISPORA/2026', 'Sifat' => 'Penting', 'Lampiran' => '-', 'Hal' => 'Undangan Studi Banding'], 'Lubuk Pakam, 18 Desember 2026').$isi.$tutup.$ttd('Kepala Dinas', 'Contoh Kadis')],
        'harap' => ['pengirim' => 'Dinas Kepemudaan dan Olahraga Kabupaten Deli Serdang', 'nomor_surat' => '426.2/771/DISPORA/2026', 'tanggal_surat' => '2026-12-18', 'perihal' => 'Undangan Studi Banding', 'sifat' => 'penting']],
    'buta-panitia-hijriah' => ['kelompok' => 'buta', 'jenis' => 'foto', 'putar' => -1.7, 'halaman' => [
        $kop(['PANITIA PEKAN OLAHRAGA PESANTREN'], 'Sekretariat: Jl. Santri No. 15 Medan').'<p>Nomor Surat : 12.a/PAN-POP/XII/2026<br>Lamp : 1 bundel proposal<br>Perihal : Permohonan Bantuan Dana dan Piala Bergilir</p><p>Kepada Yth. Bapak Kepala Dinas Pemuda dan Olahraga Kota Medan<br>di Tempat</p><p>Assalamualaikum warahmatullahi wabarakatuh.</p>'.$isi.$acara('Jumat, 15 Januari 2027').$tutup.'<table width="100%"><tr><td width="50%"></td><td>Medan, 17 Desember 2026<br>Ketua Panitia,<br><br><br>Contoh Santri</td></tr></table>'],
        'harap' => ['pengirim' => 'Panitia Pekan Olahraga Pesantren', 'nomor_surat' => '12.a/PAN-POP/XII/2026', 'tanggal_surat' => '2026-12-17', 'perihal' => 'Permohonan Bantuan Dana dan Piala Bergilir']],
    'buta-surat-tugas' => ['kelompok' => 'buta', 'jenis' => 'teks', 'halaman' => [
        $kop(['BADAN NARKOTIKA CONTOH', 'KOTA MEDAN'], 'Jalan Bersih No. 6 Medan 20118', $logo).'<p align="center"><b><u>SURAT TUGAS</u></b><br>Nomor: ST/091/XII/2026/BNC</p><p>Dasar: surat undangan nomor 005/1212 tanggal 10 Desember 2026.</p><p>Menugaskan dua orang pegawai untuk menjadi narasumber pada kegiatan pemuda antinarkoba di Kota Medan.</p>'.$acara('Selasa, 29 Desember 2026').'<table width="100%"><tr><td width="50%"></td><td>Dikeluarkan di : Medan<br>Pada tanggal : 22 Desember 2026<br>Kepala,<br><br><br>Contoh Kepala</td></tr></table>'],
        'harap' => ['pengirim' => 'Badan Narkotika Contoh Kota Medan', 'nomor_surat' => 'ST/091/XII/2026/BNC', 'tanggal_surat' => '2026-12-22', 'perihal' => null]],
    'buta-karang-taruna-pudar' => ['kelompok' => 'buta', 'jenis' => 'foto', 'putar' => 270, 'pudar' => true, 'dpi' => 170, 'halaman' => [
        $kop(['KARANG TARUNA TUNAS HARAPAN', 'KECAMATAN MEDAN CONTOH'], 'Jl. Gotong Royong No. 31 Medan, HP 0800-1111-0000').$kepala(['No.' => '04/KTTH/2026', 'Lamp.' => '-', 'Hal' => 'Undangan Penutupan Turnamen Voli'], 'Medan, 19 Desember 2026').$isi.$acara('Minggu, 27 Desember 2026').$tutup.$ttd('Ketua', 'Contoh Ketua')],
        'harap' => ['pengirim' => 'Karang Taruna Tunas Harapan Kecamatan Medan Contoh', 'nomor_surat' => '04/KTTH/2026', 'tanggal_surat' => '2026-12-19', 'perihal' => 'Undangan Penutupan Turnamen Voli']],
    'buta-rahasia' => ['kelompok' => 'buta', 'jenis' => 'scan', 'huruf' => 'serif', 'putar' => -0.8, 'dpi' => 150, 'halaman' => [
        $kop(['PEMERINTAH KOTA MEDAN', 'BADAN KEPEGAWAIAN DAERAH'], 'Jalan Abdi No. 2 Medan 20112', $logo).$kepala(['Nomor' => '800.1.6/55/BKD/2026', 'Sifat' => 'Rahasia', 'Lampiran' => '1 (satu) amplop', 'Hal' => 'Penyampaian Hasil Pemeriksaan'], 'Medan, 16 Desember 2026').$isi.$tutup.$ttd('Kepala Badan', 'Contoh Kaban')],
        'harap' => ['pengirim' => 'Badan Kepegawaian Daerah Kota Medan', 'nomor_surat' => '800.1.6/55/BKD/2026', 'tanggal_surat' => '2026-12-16', 'perihal' => 'Penyampaian Hasil Pemeriksaan', 'sifat' => 'rahasia']],
];
