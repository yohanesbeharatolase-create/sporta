<?php

namespace App\Http\Controllers;

use App\Models\SuratKeluar;
use App\Models\SuratMasuk;
use App\Services\Aset;
use App\Services\Berkas;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class BerkasController extends Controller
{
    public function masuk(Request $request, SuratMasuk $surat, string $jenis): BinaryFileResponse
    {
        abort_unless($surat->scanBolehDibuka($request->user()), 403, 'Pindaian surat Rahasia hanya dapat dibuka oleh Admin dan petugas yang mencatatnya.');
        $kolom = ['surat' => 'scan_surat', 'disposisi' => 'scan_disposisi', 'tanda-terima' => 'scan_tanda_terima'][$jenis];

        return $this->kirim($surat->$kolom, "$jenis-{$surat->tahun}-{$surat->nomor_urut}");
    }

    public function keluar(Request $request, SuratKeluar $surat, string $jenis = 'surat'): BinaryFileResponse
    {
        abort_unless($surat->scanBolehDibuka($request->user()), 403, 'Pindaian surat Rahasia hanya dapat dibuka oleh Admin dan petugas yang mencatatnya.');

        return $this->kirim($jenis === 'surat' ? $surat->scan_surat : $surat->scan_tanda_terima, "keluar-$jenis-{$surat->tahun}-{$surat->nomor_urut}");
    }

    public function aset(string $jenis): BinaryFileResponse
    {
        $path = Aset::path($jenis);
        abort_unless($path, 404);

        return response()->file($path, [
            'Content-Type' => ['svg' => 'image/svg+xml', 'png' => 'image/png', 'jpg' => 'image/jpeg', 'webp' => 'image/webp'][pathinfo($path, PATHINFO_EXTENSION)],
            'Content-Security-Policy' => "default-src 'none'; style-src 'unsafe-inline'; sandbox",
            'Cache-Control' => 'private, max-age=604800',
        ]);
    }

    private function kirim(?string $relatif, string $nama): BinaryFileResponse
    {
        abort_unless(Berkas::ada($relatif), 404, 'Belum ada pindaian untuk surat ini.');
        $ekstensi = pathinfo($relatif, PATHINFO_EXTENSION);

        return response()->file(Berkas::path($relatif), [
            'Content-Type' => ['pdf' => 'application/pdf', 'jpg' => 'image/jpeg', 'png' => 'image/png'][$ekstensi],
            'Content-Disposition' => "inline; filename=\"$nama.$ekstensi\"",
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
