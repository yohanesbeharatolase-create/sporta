<?php

namespace App\Services;

use App\Enums\Status;
use App\Models\SuratMasuk;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/** Semua perubahan surat masuk lewat kelas ini, sehingga aturannya hanya ada di satu tempat. */
class LayananSurat
{
    private const HASIL_KOSONG = [
        'hasil' => null, 'tanggal_keputusan' => null, 'unit_id' => null, 'arsip_umum' => false,
        'instruksi' => null, 'catatan_disposisi' => null, 'tenggat' => null, 'alasan_tolak' => null,
        'scan_disposisi' => null, 'perlu_tindak' => false, ...self::TINDAK_KOSONG,
    ];

    private const TINDAK_KOSONG = ['ditindak_pada' => null, 'tindak_catatan' => null];

    private const ACARA = [
        'acara_jam' => ['nullable', 'date_format:H:i'],
        'acara_tempat' => ['nullable', 'string', 'max:200'],
        'acara_petugas' => ['nullable', 'string', 'max:200'],
    ];

    private const PENERIMA_KOSONG = ['penerima' => null, 'tanggal_diterima' => null, 'scan_tanda_terima' => null];

    public function catat(array $data, User $user, $scan = null): SuratMasuk
    {
        $data = $this->validasiData($data);
        Berkas::periksa($scan, 'scan');
        $path = Berkas::simpan($scan, 'surat');

        try {
            $surat = DB::transaction(function () use ($data, $user, $path) {
                $tahun = Carbon::parse($data['tanggal_masuk'])->year;
                $surat = SuratMasuk::create($data + [
                    'tahun' => $tahun,
                    'nomor_urut' => NomorUrut::terbitkan('masuk', $tahun),
                    'scan_surat' => $path,
                    'status' => Status::Dicatat,
                    'langkah_terakhir_pada' => now(),
                    'dicatat_oleh' => $user->id,
                ]);
                $this->log($surat, 'dicatat', $user, null, Status::Dicatat);

                return $surat;
            }, 5);
            $path && PengindeksScan::picu();

            return $surat;
        } catch (\Throwable $e) {
            Berkas::buang($path);
            throw $e;
        }
    }

    public function susulkanScan(int $id, $scan, User $user): SuratMasuk
    {
        if (! $scan) {
            throw ValidationException::withMessages(['scan' => 'Pilih berkas pindaian terlebih dahulu.']);
        }
        Berkas::periksa($scan, 'scan');

        $surat = $this->ubah($id, function (SuratMasuk $s) use ($scan, $user) {
            if ($s->scan_surat && ! $user->admin()) {
                throw new AuthorizationException('Hanya Admin yang dapat mengganti pindaian yang sudah ada.');
            }
            $lama = $s->scan_surat;
            $s->scan_surat = Berkas::simpan($scan, 'surat');
            $this->log($s, 'scan', $user, keterangan: $lama ? 'Pindaian surat diganti' : 'Pindaian surat ditambahkan', lama: $lama ? ['scan_surat' => $lama] : null);
        });
        PengindeksScan::picu();

        return $surat;
    }

    /** @param int[] $daftarId */
    public function naikkan(array $daftarId, User $user): Collection
    {
        return DB::transaction(fn () => collect($this->idUrut($daftarId))->map(fn ($id) => $this->ubah($id, function (SuratMasuk $s) use ($user) {
            $this->pindah($s, Status::Naik, 'naik', $user, 'Diajukan ke pimpinan');
        })));
    }

    public function catatHasil(int $id, array $data, User $user, $scan = null): SuratMasuk
    {
        Berkas::periksa($scan, 'scan');

        return $this->ubah($id, function (SuratMasuk $s) use ($data, $user, $scan) {
            [$isi, $tujuan] = $this->validasiHasil($s, $data);
            $this->pastikanBoleh($s, $tujuan);
            $s->fill($isi);
            $s->scan_disposisi = Berkas::simpan($scan, 'disposisi');
            $s->setRelation('unit', $s->unit_id ? Unit::find($s->unit_id) : null);
            $this->pindah($s, $tujuan, 'hasil', $user, $this->uraianHasil($s));
        });
    }

    /** @param int[] $daftarId */
    public function tandaiDiantar(array $daftarId, User $user): Collection
    {
        return DB::transaction(fn () => collect($this->idUrut($daftarId))->map(fn ($id) => $this->ubah($id, function (SuratMasuk $s) use ($user) {
            if ($s->status !== Status::Turun) {
                $this->tolak('Hanya surat berstatus Didisposisikan yang dapat diantar ('.$s->sebutan().').');
            }
            if ($s->diantar_pada) {
                return; // Sudah diantar; mencetak ulang tanda terima tidak mengubah apa pun.
            }
            $s->diantar_pada = now();
            $s->langkah_terakhir_pada = now();
            $this->log($s, 'diantar', $user, keterangan: 'Diantar ke '.$s->unit->nama.', menunggu tanda terima');
        })));
    }

    /** @param int[] $daftarId */
    public function catatPenerima(array $daftarId, array $data, User $user, $scan = null): Collection
    {
        $data = Validator::make($data, [
            'penerima' => ['required', 'string', 'max:150'],
            'tanggal_diterima' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
        ], ['tanggal_diterima.before_or_equal' => 'Tanggal diterima tidak boleh setelah hari ini.'])->validate();
        Berkas::periksa($scan, 'scan');
        $daftarId = $this->idUrut($daftarId);

        return DB::transaction(function () use ($daftarId, $data, $user, $scan) {
            if (SuratMasuk::whereIn('id', $daftarId)->distinct()->count('unit_id') > 1) {
                $this->tolak('Surat yang dipilih berasal dari unit yang berbeda. Catat penerimanya per unit.');
            }
            $path = Berkas::simpan($scan, 'tanda-terima');

            return collect($daftarId)->map(fn ($id) => $this->ubah($id, function (SuratMasuk $s) use ($data, $user, $path) {
                $this->pastikanBoleh($s, Status::Diterima);
                if (! $s->diantar_pada) {
                    $this->tolak('Tandai surat sudah diantar sebelum mencatat penerimanya ('.$s->sebutan().').');
                }
                $batas = $s->tanggal_keputusan ?? $s->tanggal_masuk;
                if (Carbon::parse($data['tanggal_diterima'])->lt($batas)) {
                    throw ValidationException::withMessages(['tanggal_diterima' => 'Tanggal diterima tidak boleh sebelum '.tgl($batas).' (keputusan surat nomor urut '.$s->nomor_urut.').']);
                }
                $s->fill($data);
                $s->scan_tanda_terima = $path;
                $this->pindah($s, Status::Diterima, 'diterima', $user, 'Diterima '.$data['penerima'].' pada '.tgl($data['tanggal_diterima']));
            }));
        });
    }

    public function catatTindak(int $id, array $data, User $user): SuratMasuk
    {
        $data = Validator::make($this->rapikan($data), [
            'ditindak_pada' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'tindak_catatan' => ['required', 'string', 'max:1000'],
        ], ['ditindak_pada.before_or_equal' => 'Tanggal selesai tidak boleh setelah hari ini.'])->validate();

        return $this->ubah($id, function (SuratMasuk $s) use ($data, $user) {
            if (! $s->perlu_tindak) {
                $this->tolak('Surat ini tidak menunggu tindak lanjut.');
            }
            if ($s->ditindak_pada) {
                $this->tolak('Tindak lanjut surat ini sudah dicatat selesai.');
            }
            if (Carbon::parse($data['ditindak_pada'])->lt($s->tanggal_keputusan)) {
                throw ValidationException::withMessages(['ditindak_pada' => 'Tanggal selesai tidak boleh sebelum keputusan ('.tgl($s->tanggal_keputusan).').']);
            }
            $s->fill($data);
            $this->log($s, 'tindak', $user, keterangan: 'Selesai '.tgl($data['ditindak_pada']).': '.$data['tindak_catatan']);
        });
    }

    /** Jadwal undangan dan siapa yang mewakili. */
    public function aturAcara(int $id, array $data, User $user): SuratMasuk
    {
        $data = $this->rapikan($data);

        return $this->ubah($id, function (SuratMasuk $s) use ($data, $user) {
            if (! $s->terlihat($user)) {
                throw new AuthorizationException('Surat Rahasia hanya dapat diubah oleh Admin dan petugas yang mencatatnya.');
            }
            $lama = $this->potret($s);
            $s->fill(Validator::make($data, ['acara_tanggal' => ['required', 'date_format:Y-m-d', 'after_or_equal:1990-01-01']] + self::ACARA)->validate());
            $this->log($s, 'acara', $user, lama: $lama, keterangan: 'Acara '.tgl($s->acara_tanggal).($s->acara_jam ? " pukul $s->acara_jam" : '').($s->acara_petugas ? ", dihadiri $s->acara_petugas" : ''));
        });
    }

    public function aturArsip(int $id, array $data, User $user): SuratMasuk
    {
        $data = self::validasiArsip($data);

        return $this->ubah($id, function (SuratMasuk $s) use ($data, $user) {
            $lama = $this->potret($s);
            $s->fill($data);
            $this->log($s, 'arsip', $user, keterangan: self::uraianArsip($data), lama: $lama);
        });
    }

    /* ---------- Khusus Admin ---------- */

    public function bukaTindak(int $id, string $alasan, User $user): SuratMasuk
    {
        $alasan = $this->hanyaAdmin($user, $alasan);

        return $this->ubah($id, function (SuratMasuk $s) use ($alasan, $user) {
            if (! $s->ditindak_pada) {
                $this->tolak('Tindak lanjut surat ini belum dicatat selesai.');
            }
            $lama = $this->potret($s);
            $s->fill(self::TINDAK_KOSONG);
            $this->log($s, 'buka_tindak', $user, keterangan: 'Kembali menunggu tindak lanjut', alasan: $alasan, lama: $lama);
        });
    }

    public function batalkanLangkah(int $id, string $alasan, User $user): SuratMasuk
    {
        $alasan = $this->hanyaAdmin($user, $alasan);

        return $this->ubah($id, function (SuratMasuk $s) use ($alasan, $user) {
            $lama = $this->potret($s);
            $dari = $s->status;
            $uraian = 'Kembali ke status sebelumnya';
            switch ($s->status) {
                case Status::Diterima:
                    $s->fill(self::PENERIMA_KOSONG);
                    $s->status = Status::Turun;
                    break;
                case Status::Turun:
                    if ($s->diantar_pada) {
                        $s->diantar_pada = null;
                        $uraian = 'Tanda sudah diantar dibatalkan';
                        break;
                    }
                    // no break: belum diantar, jadi yang dibatalkan adalah hasilnya
                case Status::Arsip:
                    $s->fill(self::HASIL_KOSONG);
                    $s->status = Status::Naik;
                    break;
                case Status::Naik:
                    $s->status = Status::Dicatat;
                    break;
                case Status::Dicatat:
                    $this->tolak('Surat ini masih di langkah pertama sehingga tidak ada yang dapat dibatalkan.');
            }
            $s->selesai_pada = null;
            $s->langkah_terakhir_pada = now();
            $this->log($s, 'batal', $user, $dari, $s->status, $uraian, $alasan, $lama);
        });
    }

    public function koreksiHasil(int $id, array $data, string $alasan, User $user, $scan = null): SuratMasuk
    {
        $alasan = $this->hanyaAdmin($user, $alasan);
        Berkas::periksa($scan, 'scan');

        return $this->ubah($id, function (SuratMasuk $s) use ($data, $alasan, $user, $scan) {
            if (! $s->hasil) {
                $this->tolak('Surat ini belum punya hasil untuk dikoreksi.');
            }
            $lama = $this->potret($s);
            $dari = $s->status;
            [$isi, $tujuan] = $this->validasiHasil($s, $data);
            $tetapArsip = $s->arsip_umum && $isi['arsip_umum'];
            $unitSama = $isi['unit_id'] && $isi['unit_id'] === $s->unit_id;
            if ($unitSama && $s->tanggal_diterima && Carbon::parse($isi['tanggal_keputusan'])->gt($s->tanggal_diterima)) {
                throw ValidationException::withMessages(['tanggal_keputusan' => 'Tanggal keputusan tidak boleh setelah surat diterima ('.tgl($s->tanggal_diterima).').']);
            }
            $s->fill($isi);
            $s->setRelation('unit', $s->unit_id ? Unit::find($s->unit_id) : null);
            if ($scan) {
                $s->scan_disposisi = Berkas::simpan($scan, 'disposisi');
            }
            if (! $unitSama && ! $tetapArsip) {
                $s->fill(self::TINDAK_KOSONG);
            }
            if (! $unitSama) {
                // Tujuan berubah: pengantaran dan penerima lama tidak berlaku lagi.
                $s->fill(self::PENERIMA_KOSONG);
                $s->diantar_pada = null;
                $s->status = $tujuan;
                $s->selesai_pada = $tujuan->selesai() ? now() : null;
                $s->langkah_terakhir_pada = now();
            }
            $this->log($s, 'koreksi_hasil', $user, $dari, $s->status, $this->uraianHasil($s), $alasan, $lama);
        });
    }

    public function koreksiData(int $id, array $data, string $alasan, User $user): SuratMasuk
    {
        $alasan = $this->hanyaAdmin($user, $alasan);
        $data = $this->validasiData($data);

        return $this->ubah($id, function (SuratMasuk $s) use ($data, $alasan, $user) {
            $masuk = Carbon::parse($data['tanggal_masuk']);
            if ($masuk->year !== $s->tahun) {
                throw ValidationException::withMessages(['tanggal_masuk' => "Tahun tidak dapat diubah karena nomor urut {$s->nomor_urut} milik tahun {$s->tahun}."]);
            }
            $batas = $s->tanggal_keputusan ?? $s->tanggal_diterima;
            if ($batas && $masuk->gt($batas)) {
                throw ValidationException::withMessages(['tanggal_masuk' => 'Tanggal masuk tidak boleh setelah '.tgl($batas).'.']);
            }
            $lama = $this->potret($s);
            $s->fill($data);
            $this->log($s, 'koreksi_data', $user, keterangan: 'Data surat dikoreksi', alasan: $alasan, lama: $lama);
        });
    }

    public function hapus(int $id, string $alasan, User $user): SuratMasuk
    {
        $alasan = $this->hanyaAdmin($user, $alasan);

        return DB::transaction(function () use ($id, $alasan, $user) {
            $s = $this->ubah($id, fn (SuratMasuk $s) => $this->log($s, 'hapus', $user, keterangan: 'Surat dihapus', alasan: $alasan, lama: $this->potret($s)));
            $s->delete();

            return $s;
        });
    }

    /** Menghapus tidak mengubah isi surat, jadi nomor urut, status, scan, dan riwayatnya kembali seperti semula. */
    public function pulihkan(int $id, string $alasan, User $user): SuratMasuk
    {
        $alasan = $this->hanyaAdmin($user, $alasan);

        return DB::transaction(function () use ($id, $alasan, $user) {
            $s = SuratMasuk::onlyTrashed()->lockForUpdate()->findOrFail($id);
            $s->restore();
            $this->log($s, 'pulih', $user, keterangan: 'Surat dipulihkan', alasan: $alasan);

            return $s;
        });
    }

    /* ---------- Alat bantu ---------- */

    private function ubah(int $id, callable $kerja): SuratMasuk
    {
        return DB::transaction(function () use ($id, $kerja) {
            $s = SuratMasuk::lockForUpdate()->findOrFail($id);
            $kerja($s);
            $s->save();

            return $s;
        });
    }

    private function pastikanBoleh(SuratMasuk $s, Status $ke): void
    {
        if (! $s->status->bolehKe($ke)) {
            $this->tolak("Surat nomor urut {$s->nomor_urut} berstatus {$s->status->label()}, tidak dapat diubah menjadi {$ke->label()}.");
        }
    }

    private function pindah(SuratMasuk $s, Status $ke, string $aksi, User $user, string $keterangan): void
    {
        $this->pastikanBoleh($s, $ke);
        $dari = $s->status;
        $s->status = $ke;
        $s->langkah_terakhir_pada = now();
        $s->selesai_pada = $ke->selesai() ? now() : null;
        $this->log($s, $aksi, $user, $dari, $ke, $keterangan);
    }

    private function log(SuratMasuk $s, string $aksi, User $user, ?Status $dari = null, ?Status $ke = null, ?string $keterangan = null, ?string $alasan = null, ?array $lama = null): void
    {
        $s->riwayat()->create([
            'aksi' => $aksi, 'dari' => $dari?->value, 'ke' => $ke?->value,
            'keterangan' => $keterangan, 'alasan' => $alasan, 'data_lama' => $lama, 'user_id' => $user->id,
        ]);
    }

    private function potret(SuratMasuk $s): array
    {
        return collect($s->getRawOriginal())->except(['id', 'created_at', 'updated_at', 'deleted_at'])->all();
    }

    private function validasiData(array $data): array
    {
        $data = Validator::make($this->rapikan($data), [
            'pengirim' => ['required', 'string', 'max:200'],
            'tanggal_surat' => ['required', 'date_format:Y-m-d', 'after_or_equal:1990-01-01', 'before_or_equal:tanggal_masuk'],
            'nomor_surat' => ['nullable', 'string', 'max:150'],
            'perihal' => ['required', 'string', 'max:1000'],
            'tanggal_masuk' => ['required', 'date_format:Y-m-d', 'after_or_equal:1990-01-01', 'before_or_equal:today'],
            'sifat' => ['required', 'in:biasa,penting,segera,rahasia'],
            'catatan' => ['nullable', 'string', 'max:1000'],
            'lampiran' => ['nullable', 'string', 'max:100'],
            'tembusan' => ['nullable', 'string', 'max:1000'],
            'acara_tanggal' => ['nullable', 'required_with:acara_jam,acara_tempat', 'date_format:Y-m-d', 'after_or_equal:1990-01-01'],
        ] + self::ACARA, [
            'acara_tanggal.required_with' => 'Isi juga tanggal acaranya.',
            'acara_jam.date_format' => 'Tulis jam seperti 09:30.',
            'tanggal_surat.before_or_equal' => 'Tanggal surat tidak boleh setelah tanggal masuk.',
            'tanggal_masuk.before_or_equal' => 'Tanggal masuk tidak boleh setelah hari ini.',
        ])->validate();

        return ['nomor_surat' => self::nomorSurat($data['nomor_surat'] ?? null)] + $data;
    }

    /** Surat perorangan sering tanpa nomor. Kosong atau tanda hubung saja disimpan sebagai teks kosong. */
    public static function nomorSurat(?string $nomor): string
    {
        $nomor = trim((string) $nomor);

        return preg_match('/^[\s\-–—]*$/u', $nomor) ? '' : $nomor;
    }

    /** Peringatan bila surat yang sama sudah tercatat. Surat tanpa nomor dibandingkan dengan pengirim dan tanggal suratnya. */
    public static function kembar(string $pengirim, string $nomor, string $tanggal, ?int $kecuali = null): ?string
    {
        $nomor = self::nomorSurat($nomor);
        if (trim($pengirim) === '' || ($nomor === '' && ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal))) {
            return null;
        }
        $s = SuratMasuk::where('pengirim', trim($pengirim))->where('nomor_surat', $nomor)
            ->when($nomor === '', fn ($q) => $q->whereDate('tanggal_surat', $tanggal))
            ->when($kecuali, fn ($q, $id) => $q->where('id', '!=', $id))->first();

        return $s ? 'Surat dari pengirim dan '.($nomor === '' ? 'tanggal' : 'nomor')." yang sama sudah tercatat: nomor urut {$s->nomor_urut}/{$s->tahun}, masuk ".tgl($s->tanggal_masuk).'.' : null;
    }

    /** Isian kosong disimpan sebagai null. */
    private function rapikan(array $data): array
    {
        return array_map(fn ($v) => is_string($v) ? (trim($v) === '' ? null : trim($v)) : $v, $data);
    }

    public static function validasiArsip(array $data): array
    {
        $data = array_map(fn ($v) => trim((string) $v) ?: null, $data);

        return Validator::make($data, [
            'arsip_lokasi' => ['required', 'string', 'max:200'],
            'arsip_kode' => ['nullable', 'string', 'max:50'],
            'arsip_sampai' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:1990-01-01'],
        ])->validate();
    }

    public static function uraianArsip(array $data): string
    {
        return 'Disimpan di '.$data['arsip_lokasi'].(($data['arsip_kode'] ?? null) ? ", kode {$data['arsip_kode']}" : '').(($data['arsip_sampai'] ?? null) ? ', sampai '.tgl($data['arsip_sampai']) : '');
    }

    /** @return array{0: array, 1: Status} */
    private function validasiHasil(SuratMasuk $s, array $data): array
    {
        $data = array_map(fn ($v) => $v === '' ? null : $v, $data);
        $acc = ($data['hasil'] ?? null) === 'acc';
        $v = Validator::make($data, [
            'hasil' => ['required', 'in:acc,tidak_acc'],
            'tanggal_keputusan' => ['required', 'date_format:Y-m-d', 'after_or_equal:'.$s->tanggal_masuk->format('Y-m-d'), 'before_or_equal:today'],
            // Satu nilai saja: "arsip" atau id satu unit. Larik (dua tujuan) ditolak.
            'tujuan' => [$acc ? 'required' : 'nullable', function ($a, $nilai, $gagal) use ($s) {
                if (is_array($nilai)) {
                    $gagal('Pilih satu tujuan saja.');
                } elseif ($nilai !== 'arsip' && ! Unit::whereKey((int) $nilai)->where(fn ($q) => $q->where('aktif', true)->orWhere('id', $s->unit_id))->exists()) {
                    $gagal('Unit tujuan tidak ditemukan atau sudah nonaktif.');
                }
            }],
            'instruksi' => ['nullable', 'array'],
            'instruksi.*' => ['in:'.implode(',', SuratMasuk::INSTRUKSI)],
            'catatan_disposisi' => ['nullable', 'string', 'max:1000'],
            'tenggat' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:tanggal_keputusan'],
            'alasan_tolak' => ['nullable', 'string', 'max:1000'],
        ], [
            'hasil.required' => 'Pilih Disetujui atau Tidak Disetujui.',
            'tujuan.required' => 'Pilih satu tujuan surat.',
            'tanggal_keputusan.after_or_equal' => 'Tanggal keputusan tidak boleh sebelum surat masuk ('.tgl($s->tanggal_masuk).').',
            'tanggal_keputusan.before_or_equal' => 'Tanggal keputusan tidak boleh setelah hari ini.',
            'tenggat.after_or_equal' => 'Tenggat tidak boleh sebelum tanggal keputusan.',
        ])->validate();

        $arsip = $acc && $v['tujuan'] === 'arsip';
        $isi = [
            'hasil' => $v['hasil'],
            'tanggal_keputusan' => $v['tanggal_keputusan'],
            'arsip_umum' => $arsip,
            'unit_id' => $acc && ! $arsip ? (int) $v['tujuan'] : null,
            'instruksi' => $acc ? (array_values($v['instruksi'] ?? []) ?: null) : null,
            'catatan_disposisi' => $acc ? ($v['catatan_disposisi'] ?? null) : null,
            'tenggat' => $acc ? ($v['tenggat'] ?? null) : null,
            'alasan_tolak' => $acc ? null : ($v['alasan_tolak'] ?? null),
        ];

        // Dipantau sampai ada balasan atau tindak lanjutnya dicatat.
        $isi['perlu_tindak'] = $isi['tenggat'] !== null || array_diff($isi['instruksi'] ?? [], [SuratMasuk::TANPA_TINDAK]) !== [];

        return [$isi, $isi['unit_id'] ? Status::Turun : Status::Arsip];
    }

    private function uraianHasil(SuratMasuk $s): string
    {
        return match (true) {
            $s->hasil === 'tidak_acc' => 'Tidak Disetujui'.($s->alasan_tolak ? ': '.$s->alasan_tolak : ''),
            $s->arsip_umum => 'Disetujui, disimpan di Arsip Umum',
            default => 'Disetujui untuk '.$s->unit?->nama,
        };
    }

    private function hanyaAdmin(User $user, string $alasan): string
    {
        if (! $user->admin()) {
            throw new AuthorizationException('Langkah ini hanya untuk Admin.');
        }
        $alasan = trim($alasan);
        if (mb_strlen($alasan) < 5) {
            throw ValidationException::withMessages(['alasan' => 'Tulis alasannya, minimal 5 karakter.']);
        }

        return mb_substr($alasan, 0, 1000);
    }

    private function idUrut(array $daftar): array
    {
        $daftar = array_values(array_unique(array_map('intval', $daftar)));
        sort($daftar);
        if (! $daftar) {
            $this->tolak('Pilih minimal satu surat.');
        }

        return $daftar;
    }

    private function tolak(string $pesan): never
    {
        throw ValidationException::withMessages(['status' => $pesan]);
    }
}
