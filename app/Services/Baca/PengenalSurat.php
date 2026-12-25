<?php

namespace App\Services\Baca;

use Illuminate\Support\Carbon;

/**
 * Mencari pengirim, nomor, tanggal, perihal, dan sifat dari baris-baris surat.
 * Prinsipnya: lebih baik kosong daripada salah. Yang meragukan ditandai yakin = false.
 */
class PengenalSurat
{
    private const BULAN = ['januari', 'februari', 'maret', 'april', 'mei', 'juni', 'juli', 'agustus', 'september', 'oktober', 'november', 'desember'];

    private const LABEL = '/^(nom[oa]r|no|sifat|lampiran|lamp|perihal|hal|kepada|yth|tanggal|tgl|tembusan)\b\s*(?=$|[.:;]|\s)/iu';

    private const AWAL_ISI = '/^(dengan (ini )?hormat|assalam|salam |sehubungan|menindaklanjuti|berdasarkan|bersama ini|dalam rangka|memperhatikan|yang bertanda|bertanda|menunjuk|dengan ini|puji syukur|teriring)/iu';

    private const INSTANSI = 'dinas|badan|bagian|sekretariat|inspektorat|kecamatan|kelurahan|sekolah|sma|smp|smk|sd|mts|man|sman|smpn|smkn|universitas|institut|politeknik|akademi|fakultas|yayasan|pt|cv|komite|komisi|persatuan|persekutuan|pengurus|pengcab|pengprov|pengkot|asosiasi|federasi|ikatan|karang taruna|kwartir|gerakan|kementerian|kepolisian|polres|polrestabes|polsek|kodim|koramil|panitia|klub|forum|lembaga|himpunan|organisasi|majelis|rumah sakit|rsud|puskesmas|upt|uptd|dewan|dprd|koperasi|perkumpulan|sanggar|pusat|balai|satuan|perusahaan|koni|kejaksaan|pengadilan|kantor|remaja|pemuda|pramuka|tim|komunitas|serikat';

    private const ALAMAT = '/\b(jl|jln|jalan|telp|telepon|tlp|fax|faks|faksimile|email|e-mail|website|laman|kode pos|hp|wa|instagram|pos-el|posel|www)\b|@|\bhttps?:|\b\d{5}\b/iu';

    private const SINGKATAN = ['KONI', 'PSSI', 'PBSI', 'PBVSI', 'PERBASI', 'PASI', 'PRSI', 'IPSI', 'FORKI', 'KNPI', 'SMA', 'SMK', 'SMP', 'SD', 'MTS', 'MAN', 'SMAN', 'SMPN', 'SMKN', 'UPT', 'UPTD', 'PT', 'CV', 'DPRD', 'RI', 'RSUD', 'KORMI', 'NPCI', 'BNN', 'BUMD', 'BUMN', 'PMI', 'TNI', 'POLRI', 'USU', 'UNIMED', 'PDAM', 'GMKI', 'HMI', 'GP', 'PKK', 'RT', 'RW', 'BKPSDM', 'BPKAD', 'BAPPEDA'];

    /** @param string[] $tersimpan pengirim yang pernah dicatat */
    public function __construct(private array $tersimpan = [], private ?Carbon $hariIni = null)
    {
        $this->hariIni ??= today();
    }

    /** @return array<string, array{nilai: string, yakin: bool}> */
    public function kenali(array $baris): array
    {
        $kolom = $this->kolom($baris);
        $b = array_values(array_map(fn ($r) => ['y' => $r['y'], 'bagian' => $this->bagian($r, $kolom)], $baris));
        if (! $b) {
            return [];
        }
        [$kop, $isi] = $this->batas($b);

        $hasil = array_filter([
            'pengirim' => $this->pengirim(array_slice($b, 0, $kop)),
            'nomor_surat' => $this->nomor(array_slice($b, 0, $isi)),
            'tanggal_surat' => $this->tanggal($b, $isi),
            'perihal' => $this->perihal($b, $isi),
            'sifat' => $this->sifat(array_slice($b, 0, $isi)),
        ]);
        if (isset($hasil['nomor_surat'])) {
            $hasil['nomor_surat'] = $this->bulanRomawi($hasil['nomor_surat'], $hasil['tanggal_surat']['nilai'] ?? null);
        }

        return $hasil;
    }

    /* ---------- Susunan halaman ---------- */

    /** Letak kolom kanan, tempat tanggal dan "Kepada Yth." berbaris rata kiri. */
    private function kolom(array $baris): ?float
    {
        $awal = [];
        foreach ($baris as $r) {
            foreach ($r['kata'] as $i => $k) {
                if ($k['x'] > 40 && ($i === 0 || $r['celah'] < $k['x'] - $r['kata'][$i - 1]['x2'])) {
                    $awal[] = $k['x'];
                }
            }
        }
        foreach ($awal as $x) {
            if (count(array_filter($awal, fn ($y) => abs($y - $x) < 0.7)) >= 3) {
                return $x;
            }
        }

        return null;
    }

    /** Satu baris dipecah menurut kolom: celah lebar, atau kata yang mulai tepat di kolom kanan. */
    private function bagian(array $r, ?float $kolom = null): array
    {
        $hasil = [];
        foreach ($r['kata'] as $k) {
            $i = count($hasil) - 1;
            $diKolom = $kolom !== null && $i >= 0 && abs($k['x'] - $kolom) < 0.7 && 0.35 * $r['celah'] < $k['x'] - $hasil[$i]['x2'];
            $lanjut = $i >= 0 && ! $diKolom && ($r['celah'] >= $k['x'] - $hasil[$i]['x2']
                || preg_match('/^[:;]/', $k['t'])
                || preg_match('/^[\p{L}. ]{2,14}\s*[:;]?$/u', $hasil[$i]['teks']) && preg_match(self::LABEL, $hasil[$i]['teks']));
            if ($lanjut) {
                $hasil[$i]['kata'][] = $k;
                $hasil[$i]['teks'] .= ' '.$k['t'];
                $hasil[$i]['x2'] = $k['x2'];
            } else {
                $hasil[] = ['x' => $k['x'], 'x2' => $k['x2'], 'teks' => $k['t'], 'kata' => [$k]];
            }
        }

        return $hasil;
    }

    /** @return array{0: int, 1: int} baris pertama setelah kop, baris pertama isi surat */
    private function batas(array $b): array
    {
        $kop = null;
        $isi = null;
        // "Medan,    Desember 2026": tanggalnya belum ditulis, tetapi kop sudah selesai.
        $tanpaHari = '/^(?:[\p{L} .]{3,30},\s*)?(?:'.implode('|', self::BULAN).')\s+\d{4}$/iu';
        foreach ($b as $i => $r) {
            foreach ($r['bagian'] as $s) {
                $kop ??= preg_match(self::LABEL, $s['teks']) && ! preg_match(self::ALAMAT, $s['teks']) || $this->tempatTanggal($s['teks']) || preg_match($tanpaHari, $s['teks'])
                    || preg_match('/^(surat|undangan|permohonan|pengumuman|nota dinas)\b/iu', $s['teks']) ? $i : null;
                if ($kop !== null && preg_match(self::AWAL_ISI, $s['teks'])) {
                    $isi = $i;
                    break 2;
                }
            }
        }
        $kop ??= min(count($b), 6);

        return [$kop, $isi ?? min(count($b), max($kop + 12, (int) (count($b) * 0.45)))];
    }

    /* ---------- Isian ---------- */

    private function nomor(array $b): ?array
    {
        foreach ($b as $r) {
            foreach ($r['bagian'] as $s) {
                if (! preg_match('/^(nom[oa]r|no)\b\s*\.?\s*(surat)?\s*([:;.]?)\s*(.*)$/iu', $s['teks'], $m) || preg_match('/telp|hp|fax|rekening|npwp|wa\b/iu', $s['teks'])) {
                    continue;
                }
                $nilai = trim(preg_replace('/\s+/u', ' ', $m[4]), ' :;,-_');
                // Nomor yang belum ditulis tangan di sela garis miring dianggap tidak ada.
                if (! preg_match('/\d/', $nilai) || preg_match('#/\s*/|^/|/$|\.{3,}|_{2,}#', $nilai) || mb_strlen($nilai) > 150 || ! preg_match('#[/.\-]#', $nilai) || preg_match('/\btahun\b/iu', $nilai)) {
                    continue;
                }
                $c = $this->mutu($s, $nilai);

                return $c < 45 ? null : ['nilai' => $nilai, 'mutu' => $c, 'yakin' => $c >= 78 && in_array($m[3], [':', ';'], true) && ! preg_match('/[^\p{L}\p{N}\/.,\-() &]/u', $nilai)];
            }
        }

        return null;
    }

    private function tanggal(array $b, int $isi): ?array
    {
        $kandidat = [];
        foreach ($b as $i => $r) {
            foreach ($r['bagian'] as $s) {
                $kepala = $i < $isi;
                if ($kepala && preg_match('/^(?:tanggal|tgl)\.?(?: surat)?\s*[:;]\s*(.+)$/iu', $s['teks'], $m) && $t = $this->uraiTanggal($m[1])) {
                    $kandidat[] = [1, $t, $s];
                } elseif ($t = $this->tempatTanggal($s['teks'])) {
                    $kandidat[] = [$kepala ? 0 : 2, $t, $s];
                } elseif ($kepala && $s['x'] > 45 && $t = $this->uraiTanggal($s['teks'])) {
                    $kandidat[] = [1, $t, $s];
                } elseif (preg_match('/^(?:pada )?tanggal\s*[:;]\s*(.+)$/iu', $s['teks'], $m) && $i > 0 && $this->barisMuat($b[$i - 1], '/^(dikeluarkan|ditetapkan) di/iu') && $t = $this->uraiTanggal($m[1])) {
                    $kandidat[] = [2, $t, $s];
                }
            }
        }
        if (! $kandidat) {
            return null;
        }
        usort($kandidat, fn ($a, $c) => $a[0] <=> $c[0]);
        [, [$tgl, $persis], $s] = $kandidat[0];
        $lain = array_filter($kandidat, fn ($k) => $k[0] === $kandidat[0][0] && ! $k[1][0]->eq($tgl));
        $c = $this->mutu($s, $s['teks']);
        $wajar = $tgl->lte($this->hariIni) && $tgl->gte($this->hariIni->copy()->subYear());

        return $c < 45 || $tgl->year < 1990 ? null : ['nilai' => $tgl->format('Y-m-d'), 'mutu' => $c, 'yakin' => $persis && $wajar && ! $lain && $c >= 75];
    }

    private function perihal(array $b, int $isi): ?array
    {
        for ($i = 0; $i < $isi; $i++) {
            foreach ($b[$i]['bagian'] as $s) {
                if (! preg_match('/^(perihal|hal)\b\s*([:;.]?)\s*(.*)$/iu', $s['teks'], $m)) {
                    continue;
                }
                // Letak kata pertama setelah label dan titik dua: acuan untuk baris lanjutan.
                $x = null;
                foreach (array_slice($s['kata'], 1) as $k) {
                    if (ltrim($k['t'], ':;.') !== '') {
                        $x = $k['x'] + (preg_match('/^[:;]/', $k['t']) ? 1 : 0);
                        break;
                    }
                }
                $x ??= $s['x2'] + 1;
                $teks = [trim($m[3])];
                $c = [$this->mutu($s, $m[3])];
                $biasa = $this->jarakBiasa($b);
                $akhir = $b[$i]['y'];
                for ($j = $i + 1; $j < min(count($b), $i + 9); $j++) {
                    $sambung = null;
                    foreach ($b[$j]['bagian'] as $l) {
                        if (abs($l['x'] - $x) <= 2.2) {
                            $sambung = $l;
                        }
                    }
                    // Baris yang hanya berisi kolom kanan ("Kepada Yth.") tidak memutus perihal.
                    if (! $sambung && min(array_column($b[$j]['bagian'], 'x')) > max(40, $x + 10)) {
                        continue;
                    }
                    if (! $sambung || $b[$j]['y'] - $akhir > 2.2 * $biasa || preg_match(self::LABEL, $sambung['teks']) || preg_match(self::AWAL_ISI, $sambung['teks'])) {
                        break;
                    }
                    $akhir = $b[$j]['y'];
                    $teks[] = $sambung['teks'];
                    $c[] = $this->mutu($sambung, $sambung['teks']);
                }
                $nilai = trim(preg_replace('/\s+/u', ' ', implode(' ', $teks)), ' :;-_="“”');
                if (mb_strlen($nilai) < 4 || ! preg_match('/\p{L}{3}/u', $nilai) || min($c) < 45) {
                    return null;
                }

                return ['nilai' => mb_substr($nilai, 0, 1000), 'mutu' => min($c), 'yakin' => min($c) >= 72 && $m[2] !== ''
                    && ! preg_match('/(\b(dan|untuk|di|dari|pada|dengan|atas|kepada|yang|serta|tentang|dalam)|a\.n\.?|[,\/&(])$/iu', $nilai)];
            }
        }

        return null;
    }

    private function sifat(array $b): ?array
    {
        foreach ($b as $r) {
            foreach ($r['bagian'] as $s) {
                if (preg_match('/^sifat\b\s*[:;.]?\s*(.+)$/iu', $s['teks'], $m)) {
                    preg_match_all('/\b(rahasia|segera|penting|biasa)\b/iu', $m[1], $ada);
                    $ada = array_values(array_unique(array_map('mb_strtolower', $ada[1])));

                    return $ada ? ['nilai' => $ada[0], 'mutu' => $c = $this->mutu($s, $m[1]), 'yakin' => count($ada) === 1 && $c >= 72] : null;
                }
                if (preg_match('/^(?:(?:sangat|amat) )?(rahasia|segera|penting)$/iu', trim($s['teks'], ' .!*-'), $m)) {
                    return ['nilai' => mb_strtolower($m[1]), 'mutu' => 50.0, 'yakin' => false];
                }
            }
        }

        return null;
    }

    private function pengirim(array $kop): ?array
    {
        $baris = [];
        foreach ($this->tanpaLogo($kop) as $r) {
            $s = collect($r['bagian'])->sortByDesc(fn ($s) => mb_strlen($s['teks']))->first();
            $teks = trim(preg_replace('/\s+/u', ' ', $s['teks']), " .,:;-_|*'\"~=");
            if (preg_match(self::ALAMAT, $teks)) {
                break;
            }
            // Sisa gambar logo dan motto tidak dihitung.
            if (preg_match_all('/\p{L}/u', $teks) >= 4 && ! preg_match('/^["“\']/u', $s['teks'])) {
                $baris[] = ['teks' => $teks, 'c' => $this->mutu($s, $teks)];
            }
        }
        $wilayah = null;
        $calon = null;
        foreach ($baris as $l) {
            $t = $l['teks'];
            if (preg_match('/^pemerintah(?:an)?\s+(?:daerah\s+)?((?:kota|kabupaten|provinsi|propinsi)\s+.+)$/iu', $t, $m)) {
                $wilayah = $m[1];
                $calon ??= $l + ['pemerintah' => true];
            } elseif ($calon && empty($calon['pemerintah']) && $this->sambungan($t, $calon['teks'], $wilayah !== null)) {
                $calon = ['teks' => $calon['teks'].' '.$t, 'c' => min($calon['c'], $l['c'])];
            } elseif (preg_match('/\b('.self::INSTANSI.')\b/iu', $t)) {
                $calon = $l;
            }
        }
        if (! $calon) {
            // Tanpa kata pengenal instansi: hanya baris huruf besar pertama, dan harus diperiksa.
            foreach ($baris as $l) {
                if (mb_strtoupper($l['teks']) === $l['teks'] && $l['c'] >= 70) {
                    return $this->cocokkan($this->hurufJudul($l['teks']), null, false) + ['mutu' => $l['c']];
                }
            }

            return null;
        }
        if ($calon['c'] < 45) {
            return null;
        }

        return $this->cocokkan($this->hurufJudul($calon['teks']), empty($calon['pemerintah']) ? $wilayah : null, $calon['c'] >= 75) + ['mutu' => $calon['c']];
    }

    /**
     * Membuang tulisan di dalam gambar logo: letaknya di samping kolom judul kop, tidak pernah di atas atau di bawahnya.
     * Kolom judul diambil dari baris alamat, atau dari baris terlebar yang jelas terbaca.
     */
    private function tanpaLogo(array $kop): array
    {
        $semua = collect($kop)->pluck('bagian')->flatten(1);
        $lebar = fn ($s) => ($s['x2'] - $s['x']) * array_sum(array_column($s['kata'], 'c')) / count($s['kata']);
        $acuan = $semua->filter(fn ($s) => preg_match(self::ALAMAT, $s['teks']))->sortByDesc($lebar)->first() ?? $semua->sortByDesc($lebar)->first();
        $hasil = [];
        foreach ($kop as $r) {
            $r['bagian'] = array_values(array_filter($r['bagian'], fn ($s) => $s['x'] < $acuan['x2'] && $s['x2'] > $acuan['x']));
            if ($r['bagian']) {
                $hasil[] = $r;
            }
        }

        return $hasil;
    }

    /** Baris yang melanjutkan nama di atasnya, misalnya "KOTA MEDAN" atau "(KONI)". */
    private function sambungan(string $t, string $sebelum, bool $pemerintah): bool
    {
        if (preg_match('/^\(|^(dan|serta|&)\b/iu', $t) || preg_match('/\b(dan|serta|&|cabang)$/iu', $sebelum)) {
            return true;
        }
        if (preg_match('/^(kota|kabupaten|provinsi|propinsi|wilayah|cabang|kantor (kota|kabupaten|wilayah)|medan|sumatera utara|republik indonesia)\b/iu', $t)) {
            return true;
        }

        return ! $pemerintah && preg_match('/^(kelurahan|kecamatan|desa|lingkungan|dusun)\b/iu', $t);
    }

    private function cocokkan(string $nama, ?string $wilayah, bool $yakin): array
    {
        // Wilayah diambil dari baris "Pemerintah ..." pada kop yang sama supaya dinas antardaerah tidak tertukar.
        $wilayah = $wilayah ? $this->hurufJudul($wilayah) : null;
        $ada = fn ($a, $c) => str_contains($this->rapat($a), $this->rapat($c));
        // Hanya perangkat daerah; sekolah, kecamatan, dan kelurahan sudah jelas tanpa nama daerah.
        $lengkap = $wilayah && preg_match('/^(dinas|badan|bagian|sekretariat|inspektorat|satuan)\b/iu', $nama) && ! $ada($nama, preg_replace('/^\S+\s+/u', '', $wilayah)) ? "$nama $wilayah" : $nama;
        foreach ([$lengkap, $nama] as $coba) {
            foreach ($this->tersimpan as $p) {
                if ($this->rapat($p) === $this->rapat($coba)) {
                    return ['nilai' => $p, 'yakin' => $yakin && $coba === $lengkap];
                }
            }
        }
        // Salah baca satu dua huruf. Angka harus sama: SMP Negeri 3 bukan SMP Negeri 5.
        $kunci = substr($this->rapat($lengkap), 0, 250);
        foreach ($this->tersimpan as $p) {
            $q = substr($this->rapat($p), 0, 250);
            if (preg_replace('/\D/', '', $p) === preg_replace('/\D/', '', $lengkap) && levenshtein($kunci, $q) <= (int) floor(strlen($kunci) * 0.07)) {
                return ['nilai' => $p, 'yakin' => false];
            }
        }

        return ['nilai' => mb_substr($lengkap, 0, 200), 'yakin' => $yakin];
    }

    /* ---------- Alat bantu ---------- */

    /** Bulan romawi sering terbaca "X11" atau "1X". Dibetulkan hanya di antara garis miring. */
    private function bulanRomawi(array $x, ?string $tanggal): array
    {
        $romawi = ['I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'];
        $bagian = explode('/', $x['nilai']);
        foreach ($bagian as $i => $b) {
            $r = strtr($b, ['1' => 'I', 'l' => 'I', '|' => 'I']);
            if ($i > 0 && $r !== $b && preg_match('/[IVX]/', $b) && ($n = array_search($r, $romawi, true)) !== false) {
                $bagian[$i] = $r;
                $x['yakin'] = $x['yakin'] && $tanggal && (int) substr($tanggal, 5, 2) === $n + 1;
            }
        }

        return ['nilai' => implode('/', $bagian)] + $x;
    }

    private function rapat(string $t): string
    {
        return preg_replace('/[^a-z0-9]/', '', strtolower($t));
    }

    private function hurufJudul(string $t): string
    {
        if (preg_match_all('/\p{Ll}/u', $t) > 0.3 * preg_match_all('/\p{L}/u', $t)) {
            return $t;
        }

        return preg_replace_callback('/[\p{L}\p{N}\'.\-]+/u', function ($m) {
            [$k, $i] = $m[0];
            $atas = mb_strtoupper($k);
            $polos = trim($atas, '.');
            if (in_array($polos, self::SINGKATAN, true) || preg_match('/^[IVX]+$/', $polos) || (mb_strlen($polos) <= 6 && ! preg_match('/[AIUEO]/', $polos))) {
                return $atas;
            }
            $kecil = mb_strtolower($k);

            return $i > 0 && in_array($kecil, ['dan', 'di', 'untuk', 'dari', 'serta', 'pada'], true) ? $kecil : mb_convert_case($kecil, MB_CASE_TITLE);
        }, $t, -1, $n, PREG_OFFSET_CAPTURE);
    }

    /** Keyakinan pembacaan: kata terlemah di dalam nilai. */
    private function mutu(array $bagian, string $nilai): float
    {
        $c = [];
        foreach ($bagian['kata'] as $k) {
            $t = trim($k['t'], ' :;');
            if (mb_strlen($t) >= 2 && str_contains($nilai, $t)) {
                $c[] = $k['c'];
            }
        }

        return $c ? min($c) : min(array_column($bagian['kata'], 'c'));
    }

    private function jarakBiasa(array $b): float
    {
        $j = [];
        for ($i = 1; $i < count($b); $i++) {
            $j[] = $b[$i]['y'] - $b[$i - 1]['y'];
        }
        sort($j);

        return $j ? $j[intdiv(count($j), 4)] : 1;
    }

    private function barisMuat(array $r, string $pola): bool
    {
        return (bool) array_filter($r['bagian'], fn ($s) => preg_match($pola, $s['teks']));
    }

    /** Hanya "Medan, 23 Desember 2026" yang berdiri sendiri; hari dan jam berarti tanggal acara. */
    private function tempatTanggal(string $t): ?array
    {
        if (! preg_match('/^([\p{L}][\p{L} .]{2,30}?)\s*[,.]\s*(\d.*)$/u', trim($t), $m) || preg_match('/^(senin|selasa|rabu|kamis|jum\S*|sabtu|minggu|ahad|hari|tanggal|pukul|tempat|acara|waktu)\b/iu', $m[1])) {
            return null;
        }

        return $this->uraiTanggal($m[2]);
    }

    /** @return array{0: Carbon, 1: bool}|null tanggal, dan apakah tertulis persis */
    private function uraiTanggal(string $t): ?array
    {
        $t = trim($t, ' .,;');
        $persis = true;
        if (preg_match('/^(\d{1,2})\s*[-\/.]\s*(\d{1,2})\s*[-\/.]\s*(\d{4})$/', $t, $m)) {
            $bulan = (int) $m[2];
        } elseif (preg_match('/^(\d{1,2})\s*([\p{L}]{3,10})\.?\s*(\d{4})$/u', $t, $m)) {
            $kata = strtolower($m[2]);
            $bulan = null;
            foreach (self::BULAN as $i => $n) {
                if ($kata === $n || $kata === substr($n, 0, 3)) {
                    $bulan = $i + 1;
                }
            }
            $bulan ??= ['nopember' => 11, 'pebruari' => 2, 'agt' => 8, 'agst' => 8, 'sept' => 9][$kata] ?? null;
            if (! $bulan && strlen($kata) >= 5) {
                foreach (self::BULAN as $i => $n) {
                    if (levenshtein($kata, $n) === 1) {
                        [$bulan, $persis] = [$i + 1, false];
                    }
                }
            }
        }
        if (empty($bulan) || ! checkdate($bulan, (int) $m[1], (int) $m[3])) {
            return null;
        }

        return [Carbon::create((int) $m[3], $bulan, (int) $m[1])->startOfDay(), $persis];
    }
}
