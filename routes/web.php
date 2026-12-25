<?php

use App\Http\Controllers\BacaScanController;
use App\Http\Controllers\BerandaController;
use App\Http\Controllers\BerkasController;
use App\Http\Controllers\CetakController;
use App\Http\Controllers\UnggahFolderController;
use App\Livewire;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/aset/{jenis}', [BerkasController::class, 'aset'])->whereIn('jenis', ['logo', 'logo-dispora', 'foto'])->name('aset');

Route::middleware('guest')->group(function () {
    Route::get('/beranda', BerandaController::class)->name('beranda');
    Route::get('/masuk', Livewire\Masuk::class)->name('login');
    Route::get('/daftar', Livewire\Daftar::class)->name('daftar');
    Route::get('/akun-pertama', Livewire\AkunPertama::class)->name('akun-pertama');
});

Route::middleware(['auth', 'auth.session', 'petugas'])->group(function () {
    Route::get('/', Livewire\Dashboard::class)->name('dashboard');
    Route::get('/surat-masuk', Livewire\DaftarSuratMasuk::class)->name('surat-masuk');
    Route::get('/surat-masuk/{surat}', Livewire\DetailSurat::class)->whereNumber('surat')->name('surat-masuk.detail');
    Route::get('/surat-masuk/unggah', Livewire\UnggahFolder::class)->name('surat-masuk.unggah');
    Route::post('/unggah-folder', [UnggahFolderController::class, 'terima'])->name('unggah-folder');
    Route::post('/unggah-folder/gabung', [UnggahFolderController::class, 'gabung'])->name('unggah-folder.gabung');
    Route::get('/surat-turun', Livewire\SuratTurun::class)->name('surat-turun');
    Route::get('/surat-keluar', Livewire\DaftarSuratKeluar::class)->name('surat-keluar');
    Route::get('/surat-keluar/{surat}', Livewire\DetailSuratKeluar::class)->whereNumber('surat')->name('surat-keluar.detail');
    Route::get('/undangan', Livewire\AgendaUndangan::class)->name('undangan');
    Route::get('/rekap', Livewire\Rekap::class)->name('rekap');

    Route::get('/scan/masuk/{surat}/{jenis}', [BerkasController::class, 'masuk'])->whereIn('jenis', ['surat', 'disposisi', 'tanda-terima'])->name('scan.masuk');
    Route::get('/scan/keluar/{surat}/{jenis?}', [BerkasController::class, 'keluar'])->whereIn('jenis', ['surat', 'tanda-terima'])->name('scan.keluar');

    Route::controller(BacaScanController::class)->prefix('/baca-scan/{id}')->whereUuid('id')->name('baca-scan.')->group(function () {
        Route::get('/', 'status')->name('status');
        Route::post('/lewati', 'lewati')->name('lewati');
        Route::get('/pratinjau', 'pratinjau')->name('pratinjau');
    });

    Route::get('/cetak/disposisi/{surat}', [CetakController::class, 'disposisi'])->name('cetak.disposisi');
    Route::get('/cetak/tanda-terima', [CetakController::class, 'tandaTerima'])->name('cetak.tanda-terima');
    Route::get('/cetak/tanda-terima-keluar/{surat}', [CetakController::class, 'tandaTerimaKeluar'])->name('cetak.tanda-terima-keluar');
    Route::get('/cetak/agenda', [CetakController::class, 'agenda'])->name('cetak.agenda');
    Route::get('/cetak/agenda-keluar', [CetakController::class, 'agendaKeluar'])->name('cetak.agenda-keluar');
    Route::get('/ekspor/excel', [CetakController::class, 'excel'])->name('ekspor.excel');
    Route::get('/ekspor/zip', [CetakController::class, 'zip'])->name('ekspor.zip');
    Route::get('/ekspor/keluar', [CetakController::class, 'excelKeluar'])->name('ekspor.keluar');

    Route::get('/akun-saya', Livewire\HalamanAkun::class)->name('akun-saya');

    Route::middleware('can:admin')->group(function () {
        Route::get('/impor', Livewire\ImporExcel::class)->name('impor');
        // Alamat lama; keduanya sekarang tab di Pengaturan.
        Route::get('/surat-terhapus', fn () => redirect()->route('pengaturan', ['tab' => 'terhapus']));
        Route::get('/log-aktivitas', fn () => redirect()->route('pengaturan', ['tab' => 'log']));
        Route::get('/pengaturan', Livewire\HalamanPengaturan::class)->name('pengaturan');
    });

    // Menjaga sesi tetap hidup selama petugas masih mengetik.
    Route::post('/masih-aktif', fn () => response()->noContent())->name('masih-aktif');
    Route::post('/keluar', function (Request $request) {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('info', $request->boolean('otomatis') ? 'Anda keluar otomatis karena 10 menit tidak ada kegiatan.' : null);
    })->name('keluar');
});
