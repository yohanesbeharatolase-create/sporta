<?php

namespace App\Http\Controllers;

use App\Livewire\FormSuratMasuk;
use App\Services\Baca\GabungGambar;
use App\Services\Baca\HentiBaca;
use App\Services\Baca\PembacaanScan;
use App\Services\Berkas;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** Menerima scan dari Unggah Folder satu per satu. Di sini belum ada surat yang disimpan. */
class UnggahFolderController extends Controller
{
    public function terima(Request $request): JsonResponse
    {
        $data = $request->validate([
            'scan' => ['required', 'file'],
            'nama' => ['required', 'string', 'max:1000'],
            'urut' => ['required', 'integer'],
            'jenis' => ['required', 'in:folder,halaman'],
        ], ['scan.*' => 'Berkas gagal diunggah.']);
        Berkas::periksa($data['scan'], 'scan');
        $folder = $data['jenis'] === 'folder';
        $this->pastikanMuat($request, $data['jenis']);

        return response()->json(['id' => PembacaanScan::mulai($data['scan']->getRealPath(), $request->user(), $folder && FormSuratMasuk::bacaAktif(),
            ['jenis' => $data['jenis'], 'nama' => Str::limit($data['nama'], 200), 'urut' => (int) $data['urut']])]);
    }

    /** Halaman yang sudah diunggah disatukan menjadi satu surat. */
    public function gabung(Request $request): JsonResponse
    {
        $data = $request->validate([
            'id' => ['required', 'array', 'min:2', 'max:'.config('sporta.maks_halaman_gabung')],
            'id.*' => ['uuid', 'distinct'],
            'nama' => ['required', 'string', 'max:1000'],
        ]);
        $this->pastikanMuat($request, 'folder');
        $halaman = PembacaanScan::daftarFolder($request->user(), 'halaman');
        $gambar = array_map(function ($id) use ($halaman) {
            abort_unless(isset($halaman[$id]), 404);

            return PembacaanScan::sumber($id) ?? abort(404);
        }, $data['id']);
        $tujuan = config('sporta.folder_baca').'/gabung-'.Str::uuid().'.pdf';
        try {
            GabungGambar::pdf($gambar, $tujuan);
            clearstatcache(true, $tujuan);
            if (filesize($tujuan) > Berkas::MAKS_BYTE) {
                throw ValidationException::withMessages(['scan' => 'Hasil gabungannya melebihi 20 MB. Turunkan resolusi pindaian, lalu unggah kembali.']);
            }
            $id = PembacaanScan::mulai($tujuan, $request->user(), FormSuratMasuk::bacaAktif(),
                ['jenis' => 'folder', 'nama' => Str::limit($data['nama'], 200), 'urut' => $halaman[$data['id'][0]]['urut']]);
        } catch (HentiBaca) {
            throw ValidationException::withMessages(['scan' => 'Salah satu gambar rusak atau bukan JPG/PNG.']);
        } finally {
            File::delete($tujuan);
            array_map([PembacaanScan::class, 'buang'], $data['id']);
        }

        return response()->json(compact('id'));
    }

    private function pastikanMuat(Request $request, string $jenis): void
    {
        $maks = config('sporta.maks_folder');
        if (count(PembacaanScan::daftarFolder($request->user(), $jenis)) >= $maks) {
            throw ValidationException::withMessages(['scan' => "Sudah ada $maks pindaian yang menunggu. Simpan atau buang sebagian terlebih dahulu."]);
        }
    }
}
