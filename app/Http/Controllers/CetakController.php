<?php

namespace App\Http\Controllers;

use App\Models\SuratKeluar;
use App\Models\SuratMasuk;
use App\Services\Cetak;
use App\Services\Ekspor;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class CetakController extends Controller
{
    public function disposisi(SuratMasuk $surat)
    {
        $this->jagaRahasia($surat);

        return Cetak::disposisi($surat)->stream("Lembar Disposisi {$surat->tahun}-{$surat->nomor_urut}.pdf");
    }

    public function tandaTerima(Request $request)
    {
        $id = array_slice(array_filter(array_map('intval', explode(',', (string) $request->query('surat')))), 0, 500);
        $daftar = SuratMasuk::with('unit')->whereIn('id', $id)->whereNotNull('unit_id')->get();
        abort_if($daftar->isEmpty(), 404, 'Tidak ada surat yang dapat dicetak tanda terimanya.');

        return Cetak::tandaTerima($daftar)->stream('Tanda Terima.pdf');
    }

    public function tandaTerimaKeluar(SuratKeluar $surat)
    {
        $this->jagaRahasia($surat);

        return Cetak::tandaTerimaKeluar($surat)->stream("Tanda Terima Surat Keluar {$surat->tahun}-{$surat->nomor_urut}.pdf");
    }

    public function agenda(Request $request)
    {
        $f = $this->saringan($request);

        return Cetak::agenda($this->masuk($f)->get(), self::periode($f))->stream('Buku Agenda Surat Masuk.pdf');
    }

    public function agendaKeluar(Request $request)
    {
        $f = $this->saringan($request);
        $daftar = SuratKeluar::with('unit')->saring($f)->orderBy('tahun')->orderBy('nomor_urut')->get();

        return Cetak::agendaKeluar($daftar, self::periode($f))->stream('Buku Agenda Surat Keluar.pdf');
    }

    public function excel(Request $request)
    {
        return $this->unduh(Ekspor::excelMasuk($this->masuk($this->saringan($request))->lazy()), 'Surat Masuk SPORTA', 'xlsx');
    }

    public function zip(Request $request)
    {
        $rahasia = $request->boolean('rahasia');
        abort_if($rahasia && ! $request->user()->admin(), 403, 'Hanya Admin yang dapat menyertakan pindaian surat Rahasia.');

        return $this->unduh(Ekspor::zipMasuk($this->masuk($this->saringan($request))->lazy(), $rahasia), 'Surat Masuk SPORTA dan Pindaian', 'zip');
    }

    public function excelKeluar(Request $request)
    {
        $f = $this->saringan($request);

        return $this->unduh(Ekspor::excelKeluar(SuratKeluar::with('unit', 'membalas')->saring($f)->orderBy('tahun')->orderBy('nomor_urut')->lazy()), 'Surat Keluar SPORTA', 'xlsx');
    }

    public static function periode(array $f): string
    {
        return match (true) {
            ! empty($f['dari']) && ! empty($f['sampai']) => tgl($f['dari']).' s.d. '.tgl($f['sampai']),
            ! empty($f['dari']) => 'Sejak '.tgl($f['dari']),
            ! empty($f['sampai']) => 'Sampai '.tgl($f['sampai']),
            default => 'Semua tanggal',
        };
    }

    private function jagaRahasia(SuratMasuk|SuratKeluar $surat): void
    {
        abort_unless($surat->terlihat(), 403, 'Surat Rahasia hanya dapat dicetak oleh Admin dan petugas yang mencatatnya.');
    }

    private function masuk(array $f): Builder
    {
        return SuratMasuk::with('unit')->saring($f)->orderBy('tahun')->orderBy('nomor_urut');
    }

    private function saringan(Request $request): array
    {
        return $request->validate([
            'dari' => ['nullable', 'date_format:Y-m-d'],
            'sampai' => ['nullable', 'date_format:Y-m-d'],
            'unit' => ['nullable', 'string', 'max:20'],
            'keadaan' => ['nullable', 'string', 'max:20'],
            'cari' => ['nullable', 'string', 'max:200'],
        ]);
    }

    private function unduh(string $path, string $nama, string $ekstensi)
    {
        return response()->download($path, $nama.' '.now()->format('Y-m-d').'.'.$ekstensi)->deleteFileAfterSend();
    }
}
