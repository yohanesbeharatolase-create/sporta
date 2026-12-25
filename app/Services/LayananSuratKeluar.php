<?php

namespace App\Services;

use App\Models\LogAktivitas;
use App\Models\Pengaturan;
use App\Models\PesananNomor;
use App\Models\SuratKeluar;
use App\Models\SuratMasuk;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/** Semua perubahan surat keluar lewat kelas ini dan tercatat di riwayatnya. */
class LayananSuratKeluar
{
    public static function saran(string $kode, int $nomor, int $tahun): string
    {
        return (trim($kode) !== '' ? trim($kode).' / ' : '')."$nomor / DISPORA / $tahun";
    }

    /** Cari surat masuk dari tulisan "12/2026" atau "12" (tahun berjalan). */
    public static function cariMasuk(string $tulisan): ?SuratMasuk
    {
        if (! preg_match('#^\s*(\d{1,9})(?:\s*/\s*(\d{4}))?\s*$#', $tulisan, $m)) {
            return null;
        }

        return SuratMasuk::where('nomor_urut', (int) $m[1])->where('tahun', (int) ($m[2] ?? now()->year))->first();
    }

    /** Nomor terbit sekarang, data suratnya menyusul. Nomor pesanan tidak pernah dipakai surat lain. */
    public function pesan(array $data, string $kode, bool $pakaiSaran, User $user): PesananNomor
    {
        $data = Validator::make($this->rapikan($data), [
            'nomor_surat' => ['required', 'string', 'max:150'],
            'tanggal_surat' => $this->aturanTanggal(),
            'keperluan' => ['required', 'string', 'max:200'],
        ])->validate();

        $pesanan = DB::transaction(function () use ($data, $kode, $pakaiSaran, $user) {
            $tahun = Carbon::parse($data['tanggal_surat'])->year;
            $nomor = NomorUrut::terbitkan('keluar', $tahun);
            if ($pakaiSaran) {
                $data['nomor_surat'] = self::saran($kode, $nomor, $tahun);
            }
            $p = PesananNomor::create($data + [
                'kunci_nomor' => $this->pastikanUnik($data['nomor_surat']),
                'tahun' => $tahun, 'nomor_urut' => $nomor, 'dipesan_oleh' => $user->id,
            ]);
            LogAktivitas::catat('nomor', 'pesan', "{$p->nomor_surat} (nomor urut $nomor/$tahun) untuk {$p->keperluan}", $user);

            return $p;
        }, 5);
        Pengaturan::simpan(['kode_keluar' => trim($kode)]);

        return $pesanan;
    }

    public function batalkanPesanan(int $id, string $alasan, User $user): PesananNomor
    {
        $alasan = $this->hanyaAdmin($user, $alasan);

        return DB::transaction(function () use ($id, $alasan, $user) {
            $p = $this->kunciPesanan($id);
            $p->update(['dibatalkan_pada' => now(), 'kunci_nomor' => null]);
            LogAktivitas::catat('nomor', 'batal_pesan', "{$p->nomor_surat} (nomor urut {$p->nomor_urut}/{$p->tahun}) untuk {$p->keperluan}", $user, $alasan);

            return $p;
        });
    }

    /** Dengan $pesananId, surat memakai nomor yang sudah dipesan. */
    public function catat(array $data, string $kode, bool $pakaiSaran, User $user, $scan = null, ?int $pesananId = null): SuratKeluar
    {
        if ($pesananId) {
            $data['nomor_surat'] = PesananNomor::findOrFail($pesananId)->nomor_surat;
            $pakaiSaran = false;
        }
        $data = $this->validasi($data);
        Berkas::periksa($scan, 'scan');
        $path = Berkas::simpan($scan, 'keluar');

        try {
            $surat = DB::transaction(function () use ($data, $kode, $pakaiSaran, $user, $path, $pesananId) {
                $tahun = Carbon::parse($data['tanggal_surat'])->year;
                $pesanan = $pesananId ? $this->kunciPesanan($pesananId) : null;
                if ($pesanan && $pesanan->tahun !== $tahun) {
                    throw ValidationException::withMessages(['tanggal_surat' => "Nomor ini dipesan untuk tahun {$pesanan->tahun}, jadi tanggal suratnya harus di tahun itu."]);
                }
                $pesanan?->update(['kunci_nomor' => null]);
                $nomor = $pesanan ? $pesanan->nomor_urut : NomorUrut::terbitkan('keluar', $tahun);
                if ($pakaiSaran) {
                    $data['nomor_surat'] = self::saran($kode, $nomor, $tahun);
                }
                $s = SuratKeluar::create($data + [
                    'kunci_nomor' => $this->pastikanUnik($data['nomor_surat']),
                    'tahun' => $tahun, 'nomor_urut' => $nomor, 'scan_surat' => $path, 'dicatat_oleh' => $user->id,
                ]);
                $pesanan?->update(['surat_keluar_id' => $s->id]);
                $this->log($s, 'dicatat', $user, $pesanan ? 'Memakai nomor yang dipesan '.tgl($pesanan->created_at) : null);

                return $s;
            }, 5);
            if (! $pesananId) {
                Pengaturan::simpan(['kode_keluar' => trim($kode)]);
            }
            $path && PengindeksScan::picu();

            return $surat;
        } catch (\Throwable $e) {
            Berkas::buang($path);
            throw $e;
        }
    }

    public function susulkanScan(int $id, $scan, User $user): SuratKeluar
    {
        if (! $scan) {
            throw ValidationException::withMessages(['scan' => 'Pilih berkas pindaian terlebih dahulu.']);
        }
        Berkas::periksa($scan, 'scan');

        $surat = $this->ubah($id, function (SuratKeluar $s) use ($scan, $user) {
            if ($s->scan_surat && ! $user->admin()) {
                throw new AuthorizationException('Hanya Admin yang dapat mengganti pindaian yang sudah ada.');
            }
            $lama = $s->scan_surat;
            $s->scan_surat = Berkas::simpan($scan, 'keluar');
            $this->log($s, 'scan', $user, $lama ? 'Pindaian surat diganti' : 'Pindaian surat ditambahkan', lama: $lama ? ['scan_surat' => $lama] : null);
        });
        PengindeksScan::picu();

        return $surat;
    }

    public function tandaiDikirim(int $id, array $data, User $user): SuratKeluar
    {
        $data = Validator::make($data, [
            'dikirim_pada' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'cara_kirim' => ['required', 'in:'.implode(',', SuratKeluar::CARA_KIRIM)],
        ], ['dikirim_pada.before_or_equal' => 'Tanggal pengiriman tidak boleh setelah hari ini.'])->validate();

        return $this->ubah($id, function (SuratKeluar $s) use ($data, $user) {
            if ($s->dikirim_pada) {
                $this->tolak('Surat ini sudah ditandai dikirim.');
            }
            $this->tidakSebelum('dikirim_pada', $data['dikirim_pada'], $s->tanggal_surat, 'tanggal surat');
            $s->fill($data);
            $this->log($s, 'dikirim', $user, $data['cara_kirim'].', '.tgl($data['dikirim_pada']));
        });
    }

    public function catatPenerima(int $id, array $data, User $user, $scan = null): SuratKeluar
    {
        $data = Validator::make(array_map(fn ($v) => is_string($v) ? trim($v) : $v, $data), [
            'penerima' => ['required', 'string', 'max:150'],
            'tanggal_diterima' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
        ], ['tanggal_diterima.before_or_equal' => 'Tanggal diterima tidak boleh setelah hari ini.'])->validate();
        Berkas::periksa($scan, 'scan');

        return $this->ubah($id, function (SuratKeluar $s) use ($data, $user, $scan) {
            if (! $s->dikirim_pada || $s->tanggal_diterima) {
                $this->tolak($s->tanggal_diterima ? 'Penerima surat ini sudah dicatat.' : 'Tandai surat sudah dikirim sebelum mencatat penerimanya.');
            }
            $this->tidakSebelum('tanggal_diterima', $data['tanggal_diterima'], $s->dikirim_pada, 'tanggal pengiriman');
            $s->fill($data);
            $s->scan_tanda_terima = Berkas::simpan($scan, 'tanda-terima');
            $this->log($s, 'diterima', $user, 'Diterima '.$data['penerima'].' pada '.tgl($data['tanggal_diterima']));
        });
    }

    public function aturArsip(int $id, array $data, User $user): SuratKeluar
    {
        $data = LayananSurat::validasiArsip($data);

        return $this->ubah($id, function (SuratKeluar $s) use ($data, $user) {
            $lama = $this->potret($s);
            $s->fill($data);
            $this->log($s, 'arsip', $user, LayananSurat::uraianArsip($data), lama: $lama);
        });
    }

    /* ---------- Khusus Admin ---------- */

    public function koreksi(int $id, array $data, string $alasan, User $user): SuratKeluar
    {
        $alasan = $this->hanyaAdmin($user, $alasan);
        $data = $this->validasi($data);

        return $this->ubah($id, function (SuratKeluar $s) use ($data, $alasan, $user) {
            $tanggal = Carbon::parse($data['tanggal_surat']);
            if ($tanggal->year !== $s->tahun) {
                throw ValidationException::withMessages(['tanggal_surat' => "Tahun tidak dapat diubah karena nomor urut {$s->nomor_urut} milik tahun {$s->tahun}."]);
            }
            if ($s->dikirim_pada && $tanggal->gt($s->dikirim_pada)) {
                throw ValidationException::withMessages(['tanggal_surat' => 'Tanggal surat tidak boleh setelah surat dikirim ('.tgl($s->dikirim_pada).').']);
            }
            $lama = $this->potret($s);
            $s->fill($data + ['kunci_nomor' => $this->pastikanUnik($data['nomor_surat'], $s->id)]);
            $this->log($s, 'koreksi', $user, 'Data surat dikoreksi', $alasan, $lama);
        });
    }

    public function batalkanKirim(int $id, string $alasan, User $user): SuratKeluar
    {
        $alasan = $this->hanyaAdmin($user, $alasan);

        return $this->ubah($id, function (SuratKeluar $s) use ($alasan, $user) {
            $lama = $this->potret($s);
            if ($s->tanggal_diterima) {
                $s->fill(['penerima' => null, 'tanggal_diterima' => null, 'scan_tanda_terima' => null]);
                $uraian = 'Catatan penerima dibatalkan';
            } elseif ($s->dikirim_pada) {
                $s->fill(['dikirim_pada' => null, 'cara_kirim' => null]);
                $uraian = 'Tanda sudah dikirim dibatalkan';
            } else {
                $this->tolak('Surat ini belum dikirim sehingga tidak ada yang dapat dibatalkan.');
            }
            $this->log($s, 'batal', $user, $uraian, $alasan, $lama);
        });
    }

    public function hapus(int $id, string $alasan, User $user): SuratKeluar
    {
        $alasan = $this->hanyaAdmin($user, $alasan);

        return DB::transaction(function () use ($id, $alasan, $user) {
            $s = $this->ubah($id, function (SuratKeluar $s) use ($alasan, $user) {
                $this->log($s, 'hapus', $user, 'Surat dihapus', $alasan, $this->potret($s));
                $s->fill(['kunci_nomor' => null, 'alasan_hapus' => $alasan, 'dihapus_oleh' => $user->id]);
            });
            $s->delete();

            return $s;
        });
    }

    /** Ditolak bila selama terhapus nomornya sudah dipakai surat atau pesanan lain. */
    public function pulihkan(int $id, string $alasan, User $user): SuratKeluar
    {
        $alasan = $this->hanyaAdmin($user, $alasan);

        return DB::transaction(function () use ($id, $alasan, $user) {
            $s = SuratKeluar::onlyTrashed()->lockForUpdate()->findOrFail($id);
            try {
                $kunci = $this->pastikanUnik($s->nomor_surat);
            } catch (ValidationException $e) {
                $this->tolak("Surat ini tidak dapat dipulihkan. Nomor {$s->nomor_surat}: ".lcfirst($e->validator->errors()->first()));
            }
            $s->fill(['kunci_nomor' => $kunci, 'alasan_hapus' => null, 'dihapus_oleh' => null]);
            $s->restore();
            $this->log($s, 'pulih', $user, 'Surat dipulihkan', $alasan);

            return $s;
        });
    }

    /* ---------- Alat bantu ---------- */

    private function kunciPesanan(int $id): PesananNomor
    {
        $p = PesananNomor::lockForUpdate()->findOrFail($id);
        if ($p->surat_keluar_id || $p->dibatalkan_pada) {
            $this->tolak($p->dibatalkan_pada ? 'Pesanan nomor ini sudah dibatalkan.' : 'Nomor ini sudah dipakai surat keluar.');
        }

        return $p;
    }

    private function ubah(int $id, callable $kerja): SuratKeluar
    {
        return DB::transaction(function () use ($id, $kerja) {
            $s = SuratKeluar::lockForUpdate()->findOrFail($id);
            $kerja($s);
            $s->save();

            return $s;
        });
    }

    private function log(SuratKeluar $s, string $aksi, User $user, ?string $keterangan = null, ?string $alasan = null, ?array $lama = null): void
    {
        $s->riwayat()->create(['aksi' => $aksi, 'keterangan' => $keterangan, 'alasan' => $alasan, 'data_lama' => $lama, 'user_id' => $user->id]);
    }

    private function potret(SuratKeluar $s): array
    {
        return collect($s->getRawOriginal())->except(['id', 'created_at', 'updated_at', 'deleted_at'])->all();
    }

    private function hanyaAdmin(User $user, string $alasan): string
    {
        if (! $user->admin()) {
            throw new AuthorizationException('Langkah ini hanya untuk Admin.');
        }
        if (mb_strlen(trim($alasan)) < 5) {
            throw ValidationException::withMessages(['alasan' => 'Tulis alasannya, minimal 5 karakter.']);
        }

        return mb_substr(trim($alasan), 0, 1000);
    }

    private function tidakSebelum(string $isian, string $tanggal, Carbon $batas, string $sebutan): void
    {
        if (Carbon::parse($tanggal)->lt($batas)) {
            throw ValidationException::withMessages([$isian => "Tidak boleh sebelum $sebutan (".tgl($batas).').']);
        }
    }

    private function tolak(string $pesan): never
    {
        throw ValidationException::withMessages(['status' => $pesan]);
    }

    private function pastikanUnik(string $nomor, ?int $kecuali = null): string
    {
        $kunci = SuratKeluar::kunci($nomor);
        if ($ada = SuratKeluar::where('kunci_nomor', $kunci)->when($kecuali, fn ($q) => $q->where('id', '!=', $kecuali))->first()) {
            throw ValidationException::withMessages(['nomor_surat' => "Nomor ini sudah dipakai surat keluar nomor urut {$ada->nomor_urut}/{$ada->tahun}".($ada->terlihat() ? " untuk {$ada->tujuan}" : '').'.']);
        }

        if ($p = PesananNomor::where('kunci_nomor', $kunci)->first()) {
            throw ValidationException::withMessages(['nomor_surat' => "Nomor ini sudah dipesan untuk {$p->keperluan} (nomor urut {$p->nomor_urut}/{$p->tahun})."]);
        }

        return $kunci;
    }

    private function rapikan(array $data): array
    {
        return array_map(fn ($v) => is_string($v) ? (trim($v) === '' ? null : trim($v)) : $v, $data);
    }

    private function aturanTanggal(): array
    {
        return ['required', 'date_format:Y-m-d', 'after_or_equal:1990-01-01', 'before_or_equal:'.now()->addYear()->format('Y-m-d')];
    }

    private function validasi(array $data): array
    {
        $data = $this->rapikan($data);
        // Isian "membalas" berupa nomor urut surat masuk; yang disimpan adalah id-nya.
        if (array_key_exists('membalas', $data)) {
            $asal = $data['membalas'] ? self::cariMasuk($data['membalas']) : null;
            if ($data['membalas'] && ! $asal) {
                throw ValidationException::withMessages(['membalas' => 'Surat masuk dengan nomor urut ini tidak ditemukan. Tulis seperti 12/'.now()->year.'.']);
            }
            unset($data['membalas']);
            $data['membalas_id'] = $asal?->id;
        }

        return Validator::make($data, [
            'nomor_surat' => ['required', 'string', 'max:150'],
            'tanggal_surat' => $this->aturanTanggal(),
            'tujuan' => ['required', 'string', 'max:200'],
            'perihal' => ['required', 'string', 'max:1000'],
            'penandatangan' => ['nullable', 'string', 'max:150'],
            'sifat' => ['sometimes', 'required', 'in:biasa,penting,segera,rahasia'],
            'lampiran' => ['nullable', 'string', 'max:100'],
            'tembusan' => ['nullable', 'string', 'max:1000'],
            'unit_id' => ['nullable', function ($a, $nilai, $gagal) {
                if (! Unit::whereKey((int) $nilai)->exists()) {
                    $gagal('Unit pembuat tidak ditemukan.');
                }
            }],
            'membalas_id' => ['nullable', 'integer'],
        ])->validate();
    }
}
