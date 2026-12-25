<?php

namespace App\Livewire;

use App\Models\User;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Layout;
use Livewire\Component;

/** Pendaftaran petugas. Akunnya nonaktif sampai disetujui Admin, jadi mendaftar saja tidak membuka surat apa pun. */
#[Layout('layouts.masuk')]
class Daftar extends Component
{
    /** Paling banyak pendaftaran yang menunggu, supaya daftar akun tidak dibanjiri. */
    private const BATAS = 20;

    public string $nama = '';

    public string $username = '';

    public string $password = '';

    public string $password_confirmation = '';

    public function mount()
    {
        if (! User::exists()) {
            return $this->redirectRoute('akun-pertama');
        }
    }

    public function daftar()
    {
        abort_unless(User::exists(), 403);
        [$this->nama, $this->username] = [trim($this->nama), trim($this->username)];
        $kunci = 'daftar|'.request()->ip();
        if (RateLimiter::tooManyAttempts($kunci, 5) || User::where('menunggu', true)->count() >= self::BATAS) {
            $this->addError('nama', 'Terlalu banyak pendaftaran. Coba lagi nanti atau hubungi Admin.');

            return;
        }
        $data = $this->validate(HalamanPengaturan::aturanAkun() + ['password' => HalamanPengaturan::ATURAN_PASSWORD], ['username.regex' => HalamanPengaturan::PESAN_USERNAME]);
        RateLimiter::hit($kunci, 600);
        User::create($data + ['role' => 'umum', 'aktif' => false, 'menunggu' => true]);
        session()->flash('info', 'Pendaftaran terkirim. Anda dapat masuk setelah disetujui Admin.');

        return $this->redirectRoute('login');
    }

    public function render()
    {
        return view('livewire.daftar');
    }
}
