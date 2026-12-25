<?php

namespace App\Services;

use App\Enums\Status;
use App\Models\SuratMasuk;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\RichText\RichText;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/** Impor buku Excel lama: seluruhnya masuk, atau tidak sama sekali. */
class Impor
{
    /** @return array<int, array{baris:int, data:array, masalah:string[], scan:?string, status:string, disposisi:string}> */
    public function baca(string $path, ?string $folderAsal = null): array
    {
        ini_set('memory_limit', '1536M');
        set_time_limit(0);

        // Nama file yang panjang dapat melewati batas alamat Windows, jadi dibaca dari salinan bernama pendek.
        $salinan = tempnam(sys_get_temp_dir(), 'spr');
        try {
            copy($path, $salinan);
            $lembar = IOFactory::createReader('Xlsx')->load($salinan)->getSheet(0);
        } catch (\Throwable) {
            throw ValidationException::withMessages(['berkas' => 'Berkas tidak dapat dibaca. Pastikan ini berkas Excel .xlsx yang tidak dikunci dengan kata sandi.']);
        } finally {
            @unlink($salinan);
        }
        $judul = $this->cariJudul($lembar);
        $units = Unit::all();
        $hasil = [];
        $dilihat = [];

        for ($n = $judul + 1, $akhir = $lembar->getHighestDataRow(); $n <= $akhir; $n++) {
            $sel = fn (int $k) => $lembar->getCell([$k, $n]);
            $teks = array_map(fn ($k) => $this->teks($sel($k)), range(1, 8));
            if (implode('', $teks) === '') {
                continue;
            }
            $masalah = [];
            [$no, $pengirim, , $nomor, $perihal, , $disposisi, $penerima] = $teks;
            $no = preg_match('/^\d{1,7}(\.0+)?$/', $no) ? (int) $no : 0;
            if ($no < 1) {
                $masalah[] = 'Nomor Urut harus berupa angka';
            }
            $nomor = LayananSurat::nomorSurat($nomor);
            foreach (['Pengirim' => [$pengirim, 200], 'Nomor Surat' => [$nomor, 150], 'Perihal' => [$perihal, 1000]] as $nama => [$isi, $maks]) {
                if ($isi === '' && $nama !== 'Nomor Surat') {
                    $masalah[] = "$nama kosong";
                } elseif (mb_strlen($isi) > $maks) {
                    $masalah[] = "$nama lebih dari $maks karakter";
                }
            }
            if (mb_strlen($penerima) > 150) {
                $masalah[] = 'Penerima lebih dari 150 karakter';
            }
            $tglSurat = $this->tanggal($sel(3));
            $tglMasuk = $this->tanggal($sel(6));
            foreach (['Tanggal Surat' => $tglSurat, 'Tanggal Masuk Surat' => $tglMasuk] as $nama => $t) {
                if (! $t) {
                    $masalah[] = "$nama kosong atau tidak dikenali (gunakan format hh/bb/tttt)";
                } elseif ($t->isAfter(today()) || $t->year < 1990) {
                    $masalah[] = "$nama di luar rentang yang wajar (".tgl($t).')';
                }
            }
            if ($tglSurat && $tglMasuk && $tglSurat->gt($tglMasuk)) {
                $masalah[] = 'Tanggal Surat setelah Tanggal Masuk';
            }

            [$tujuan, $kenal] = $this->disposisi($disposisi, $units);
            if (! $kenal) {
                $masalah[] = "Disposisi \"$disposisi\" tidak dikenali";
            }
            if ($penerima !== '' && $kenal && ! $tujuan['unit_id']) {
                $masalah[] = 'Penerima terisi tetapi Disposisi bukan unit';
            }

            if ($no && $tglMasuk) {
                $kunci = $tglMasuk->year.'-'.$no;
                if (isset($dilihat[$kunci])) {
                    $masalah[] = "Nomor Urut $no tahun {$tglMasuk->year} sama dengan baris {$dilihat[$kunci]}";
                }
                $dilihat[$kunci] ??= $n;
            }

            $status = match (true) {
                $penerima !== '' => Status::Diterima,
                $tujuan['arsip_umum'] || $tujuan['hasil'] === 'tidak_acc' => Status::Arsip,
                $tujuan['unit_id'] !== null => Status::Turun,
                default => Status::Dicatat,
            };
            $hasil[] = [
                'baris' => $n,
                'data' => $tujuan + [
                    'tahun' => $tglMasuk?->year, 'nomor_urut' => $no, 'pengirim' => $pengirim, 'nomor_surat' => $nomor, 'perihal' => $perihal,
                    'tanggal_surat' => $tglSurat?->format('Y-m-d'), 'tanggal_masuk' => $tglMasuk?->format('Y-m-d'),
                    'penerima' => $penerima ?: null, 'status' => $status->value,
                ],
                'disposisi' => $disposisi,
                'masalah' => $masalah,
                'scan' => $this->scan($sel(1), $folderAsal),
            ];
        }

        if (! $hasil) {
            throw ValidationException::withMessages(['berkas' => 'Tidak ada baris surat di bawah judul kolom.']);
        }

        return $this->bandingkanDenganYangAda($hasil);
    }

    public function simpan(array $baris, User $user): int
    {
        if (! $user->admin()) {
            throw new AuthorizationException('Impor hanya untuk Admin.');
        }
        if (collect($baris)->contains(fn ($b) => $b['masalah'] !== [])) {
            throw ValidationException::withMessages(['berkas' => 'Masih ada baris bermasalah. Perbaiki di Excel, lalu unggah kembali.']);
        }
        $tersalin = [];

        try {
            return DB::transaction(function () use ($baris, $user, &$tersalin) {
                foreach (collect($baris)->groupBy('data.tahun') as $tahun => $kelompok) {
                    NomorUrut::majukan('masuk', (int) $tahun, (int) $kelompok->max('data.nomor_urut'));
                }
                // Periksa ulang setelah penghitung terkunci.
                if (collect($this->bandingkanDenganYangAda($baris))->contains(fn ($b) => $b['masalah'] !== [])) {
                    throw ValidationException::withMessages(['berkas' => 'Sebagian nomor urut baru saja terpakai. Unggah ulang untuk memeriksa lagi.']);
                }
                foreach ($baris as $b) {
                    $path = $b['scan'] ? Berkas::simpan($b['scan'], 'surat') : null;
                    $path && $tersalin[] = $path;
                    $selesai = Status::from($b['data']['status'])->selesai();
                    $masuk = Carbon::parse($b['data']['tanggal_masuk']);
                    $surat = SuratMasuk::create($b['data'] + [
                        'sifat' => 'biasa', 'scan_surat' => $path, 'impor' => true, 'dicatat_oleh' => $user->id,
                        'langkah_terakhir_pada' => $masuk, 'selesai_pada' => $selesai ? $masuk : null,
                    ]);
                    $surat->riwayat()->create([
                        'aksi' => 'impor', 'ke' => $b['data']['status'], 'user_id' => $user->id,
                        'keterangan' => "Diimpor dari Excel lama, baris {$b['baris']}",
                    ]);
                }

                return count($baris);
            });
        } catch (\Throwable $e) {
            Berkas::buang(...$tersalin);
            throw $e;
        }
    }

    private function bandingkanDenganYangAda(array $hasil): array
    {
        $ada = DB::table('surat_masuk')->whereIn('tahun', array_unique(array_filter(array_column(array_column($hasil, 'data'), 'tahun'))))
            ->get(['tahun', 'nomor_urut'])->mapWithKeys(fn ($r) => [$r->tahun.'-'.$r->nomor_urut => true]);
        foreach ($hasil as &$b) {
            if (isset($ada[$b['data']['tahun'].'-'.$b['data']['nomor_urut']])) {
                $b['masalah'][] = "Nomor Urut {$b['data']['nomor_urut']} tahun {$b['data']['tahun']} sudah ada di SPORTA";
            }
        }

        return $hasil;
    }

    private function cariJudul(Worksheet $l): int
    {
        $baku = fn (string $t) => preg_replace('/[^a-z]/', '', mb_strtolower($t));
        $harus = array_map($baku, Ekspor::KOLOM_MASUK);
        for ($n = 1; $n <= min(15, $l->getHighestDataRow()); $n++) {
            $isi = array_map(fn ($k) => $baku($this->teks($l->getCell([$k, $n]))), range(1, 8));
            if ($isi === $harus) {
                return $n;
            }
        }
        throw ValidationException::withMessages(['berkas' => 'Judul kolom tidak cocok. Urutannya harus: '.implode(', ', Ekspor::KOLOM_MASUK).'.']);
    }

    private function nilai(Cell $sel): mixed
    {
        $v = $sel->getValue();
        if ($v instanceof RichText) {
            return $v->getPlainText();
        }
        if ($sel->isFormula()) {
            // Rumus tidak dijalankan. Label HYPERLINK dan hasil tersimpan sudah cukup.
            return preg_match('/^=HYPERLINK\(\s*"[^"]*"\s*[,;]\s*"?([^")]*)"?\s*\)$/i', (string) $v, $m) ? $m[1] : $sel->getOldCalculatedValue();
        }

        return $v;
    }

    private function teks(Cell $sel): string
    {
        return trim(preg_replace('/\s+/u', ' ', (string) $this->nilai($sel)) ?? '');
    }

    private function tanggal(Cell $sel): ?Carbon
    {
        $v = $this->nilai($sel);
        if (is_int($v) || is_float($v)) {
            return $v > 0 && $v < 2958466 ? Carbon::parse(Date::excelToDateTimeObject($v)->format('Y-m-d')) : null;
        }
        $v = trim((string) $v);
        if (preg_match('#^(\d{1,2})[/.\- ](\d{1,2})[/.\- ](\d{4})$#', $v, $m) && checkdate((int) $m[2], (int) $m[1], (int) $m[3])) {
            return Carbon::create((int) $m[3], (int) $m[2], (int) $m[1]);
        }
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $v, $m) && checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
            return Carbon::parse($v);
        }

        return null;
    }

    /** @return array{0: array, 1: bool} */
    private function disposisi(string $teks, $units): array
    {
        $kosong = ['hasil' => null, 'unit_id' => null, 'arsip_umum' => false];
        $kecil = mb_strtolower($teks);
        if ($teks === '') {
            return [$kosong, true];
        }
        if (Str::startsWith($kecil, ['tidak disetujui', 'tidak acc'])) {
            return [['hasil' => 'tidak_acc'] + $kosong, true];
        }
        if ($kecil === mb_strtolower(SuratMasuk::ARSIP_UMUM)) {
            return [['hasil' => 'acc', 'arsip_umum' => true] + $kosong, true];
        }
        $unit = $units->first(fn ($u) => in_array($kecil, [mb_strtolower($u->singkat), mb_strtolower($u->nama)], true));

        return $unit ? [['hasil' => 'acc', 'unit_id' => $unit->id] + $kosong, true] : [$kosong, false];
    }

    /** Alamat scan lokal dari hyperlink, bila memang dapat dibaca di komputer ini. */
    private function scan(Cell $sel, ?string $folderAsal): ?string
    {
        $url = $sel->hasHyperlink() ? $sel->getHyperlink()->getUrl() : '';
        if ($url === '' && $sel->isFormula() && preg_match('/^=HYPERLINK\(\s*"([^"]+)"/i', (string) $sel->getValue(), $m)) {
            $url = $m[1];
        }
        $path = str_replace('\\', '/', rawurldecode(preg_replace('#^file:/{2,3}(?=[A-Za-z]:)#i', '', $url)));
        if ($path === '' || str_starts_with($path, '//') || preg_match('#^[a-z]{2,}:#i', $path)) {
            return null; // alamat web, email, atau jaringan
        }
        if (! preg_match('#^[A-Za-z]:/#', $path)) {
            $folderAsal = rtrim(str_replace('\\', '/', trim((string) $folderAsal)), '/');
            if (! preg_match('#^[A-Za-z]:#', $folderAsal)) {
                return null;
            }
            $path = $folderAsal.'/'.$path;
        }

        return Berkas::ekstensiAsli($path) && filesize($path) <= Berkas::MAKS_BYTE ? $path : null;
    }
}
