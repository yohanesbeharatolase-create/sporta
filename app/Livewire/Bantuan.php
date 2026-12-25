<?php

namespace App\Livewire;

use App\Models\SuratMasuk;
use App\Models\User;
use App\Services\LayananSurat;
use Illuminate\Validation\ValidationException;

/** Dipakai bersama oleh halaman yang punya tombol langkah surat. */
trait Bantuan
{
    protected function petugas(): User
    {
        return auth()->user();
    }

    protected function notif(string $pesan, string $jenis = 'sukses'): void
    {
        $this->dispatch('notif', pesan: $pesan, jenis: $jenis);
    }

    protected function berubah(int ...$id): void
    {
        $this->dispatch('surat-berubah', id: $id);
    }

    /** Mencetak tanda terima berarti surat dibawa: penandanya menjadi "Menunggu tanda terima". */
    public function cetakTandaTerima(array $id): void
    {
        $this->antar($id, true);
    }

    public function tandaiDiantar(array $id): void
    {
        $this->antar($id, false);
    }

    private function antar(array $id, bool $cetak): void
    {
        try {
            $id = array_map('intval', $id);
            $belum = SuratMasuk::whereIn('id', $id)->where('status', 'turun')->whereNull('diantar_pada')->pluck('id')->all();
            if (! $cetak || ! $id) {
                app(LayananSurat::class)->tandaiDiantar($id, $this->petugas());
            } elseif ($belum) {
                app(LayananSurat::class)->tandaiDiantar($belum, $this->petugas());
            }
            if ($belum) {
                $this->notif(count($belum).' surat ditandai sudah diantar, menunggu tanda terima.');
            }
            if (property_exists($this, 'pilih')) {
                $this->pilih = [];
            }
            $this->berubah(...$id);
            if ($cetak) {
                $this->dispatch('buka-tab', url: route('cetak.tanda-terima', ['surat' => implode(',', $id)]));
            }
        } catch (ValidationException $e) {
            $this->notif($e->validator->errors()->first(), 'bahaya');
        }
    }
}
