<?php

namespace App\Http\Controllers;

use App\Models\Unit;
use App\Models\User;
use Illuminate\Support\Str;

/** Halaman depan untuk yang belum login. Tidak memuat data surat apa pun. */
class BerandaController extends Controller
{
    /** Kata di nama unit => gambar kartunya. Unit lain memakai gambar amplop. */
    private const GAMBAR = ['pemuda' => 'bendera', 'pembudayaan' => 'bola', 'prestasi' => 'podium', 'sarana' => 'stadion', 'keuangan' => 'koin', 'program' => 'papan'];

    /** Ringkasan PANDUAN.md. Bila langkah di aplikasi berubah, ubah juga di sini. */
    private const PANDUAN = [
        ['gambar' => 'scan', 'jenis' => 'Surat masuk', 'judul' => 'Mencatat surat masuk hingga mendapat nomor urut',
            'ringkas' => 'Pilih berkas pindaian, cocokkan isian yang terbaca otomatis, lalu simpan. Nomor urut langsung diberikan dan lembar disposisi siap dicetak.',
            'langkah' => ['Buka Surat Masuk, lalu tekan + Surat Masuk.', 'Pilih berkas pindaian. Pengirim, nomor, tanggal, dan perihal dibaca secara otomatis.', 'Cocokkan isian yang berwarna dengan suratnya, lalu perbaiki yang salah.', 'Tekan Simpan. Nomor urut diberikan secara otomatis.', 'Tekan Cetak Disposisi, lalu lampirkan lembarnya pada surat.']],
        ['gambar' => 'tangga', 'jenis' => 'Disposisi', 'judul' => 'Mengajukan surat kepada pimpinan',
            'langkah' => ['Di Surat Masuk, centang surat yang akan diajukan.', 'Tekan Ajukan pada bilah yang muncul.', 'Setelah surat selesai didisposisi, tekan Catat Hasil, lalu pilih tujuannya.']],
        ['gambar' => 'ttd', 'jenis' => 'Pengantaran surat', 'judul' => 'Mengantar surat dan mencatat penerimanya',
            'langkah' => ['Buka Pengantaran Surat, lalu tekan Cetak Tanda Terima.', 'Antar surat beserta tanda terimanya, lalu minta penerima menandatanganinya.', 'Tekan Catat Penerima, lalu isi nama dan tanggalnya. Surat selesai.']],
        ['gambar' => 'cari', 'jenis' => 'Pencarian', 'judul' => 'Mencari surat berdasarkan isi pindaian',
            'langkah' => ['Ketik sedikitnya 3 huruf pada kolom pencarian.', 'Lihat potongan teks bertanda Dalam pindaian di bawah perihal surat.', 'Klik perihal untuk membuka detail dan garis waktu surat.']],
        ['gambar' => 'folder', 'jenis' => 'Unggah folder', 'judul' => 'Mengunggah satu folder surat sekaligus',
            'langkah' => ['Di Surat Masuk, tekan Unggah Folder.', 'Pilih Banyak surat atau 1 surat, lalu tekan Pilih Folder.', 'Tunggu hingga selesai dibaca, lalu cocokkan setiap surat dengan pindaiannya.', 'Centang surat yang sudah benar, lalu tekan Simpan.']],
        ['gambar' => 'kalender', 'jenis' => 'Agenda undangan', 'judul' => 'Mengatur kehadiran tanpa jadwal bentrok',
            'langkah' => ['Centang Surat undangan saat mencatat, lalu isi tanggal, jam, dan tempatnya.', 'Buka Agenda Undangan, lalu tekan Ubah untuk mengisi nama yang akan hadir.', 'Jika orang tersebut sudah memiliki acara yang berdekatan, SPORTA akan memberi peringatan.']],
        ['gambar' => 'buku', 'jenis' => 'Rekap', 'judul' => 'Mencetak buku agenda pengganti buku tulis',
            'langkah' => ['Buka Rekap & Excel, lalu pilih tanggalnya.', 'Tekan Cetak Buku Agenda untuk PDF atau Unduh Excel untuk tabel.', 'Untuk komputer lain, tekan Unduh ZIP agar pindaiannya ikut disertakan.']],
    ];

    private const PERJALANAN = [
        ['gambar' => 'scan', 'tahap' => 'Dicatat', 'tempat' => 'Bagian Umum', 'judul' => 'Dipindai dan diberi nomor urut', 'isi' => 'Petugas memilih berkas pindaian. SPORTA membaca pengirim, nomor, tanggal, dan perihalnya, lalu petugas mencocokkan dan menyimpannya.'],
        ['gambar' => 'tangga', 'tahap' => 'Diajukan', 'tempat' => 'Pimpinan', 'judul' => 'Diajukan untuk didisposisi', 'isi' => 'Lembar disposisi dicetak dan diajukan bersama suratnya. Kepala Dinas menuliskan tujuan dan instruksinya.'],
        ['gambar' => 'antar', 'tahap' => 'Didisposisikan', 'tempat' => 'Bidang tujuan', 'judul' => 'Diantar ke bidang tujuan', 'isi' => 'Hasil disposisi dicatat dan tanda terima dicetak. Surat kemudian diantar ke bidang yang dituju.'],
        ['gambar' => 'ttd', 'tahap' => 'Diterima Bidang', 'tempat' => 'Selesai', 'judul' => 'Diterima dan ditandatangani', 'isi' => 'Nama penerima dan tanggalnya dicatat. Surat selesai, dan seluruh perjalanannya tersimpan pada garis waktu.'],
    ];

    public function __invoke()
    {
        if (! User::exists()) {
            return redirect()->route('akun-pertama');
        }
        $unit = Unit::aktif()->urut()->get()->map(fn (Unit $u) => (object) [
            'id' => $u->id, 'nama' => $u->nama, 'singkat' => $u->singkat,
            'kelompok' => collect(['Bidang', 'Sub Bagian'])->first(fn ($k) => str_starts_with($u->nama, $k.' ')),
            'gambar' => collect(self::GAMBAR)->first(fn ($g, $kata) => Str::contains($u->nama, $kata, true)) ?? 'amplop',
        ]);

        return view('beranda', ['unit' => $unit, 'panduan' => self::PANDUAN, 'perjalanan' => self::PERJALANAN]);
    }
}
