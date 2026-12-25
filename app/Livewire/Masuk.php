<?php

namespace App\Livewire;

use App\Models\LogAktivitas;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.masuk')]
class Masuk extends Component
{
    public string $username = '';

    public string $password = '';

    public function mount()
    {
        if (! User::exists()) {
            return $this->redirectRoute('akun-pertama');
        }
    }

    public function masuk()
    {
        $this->validate(['username' => 'required|string|max:50', 'password' => 'required|string|max:200'], ['required' => 'Isi nama pengguna dan kata sandi terlebih dahulu.']);
        $kunci = 'login|'.request()->ip();
        if (RateLimiter::tooManyAttempts($kunci, 5)) {
            $this->password = '';
            $this->addError('username', 'Terlalu banyak percobaan. Coba lagi dalam '.RateLimiter::availableIn($kunci).' detik.');

            return;
        }
        if (! Auth::attempt(['username' => trim($this->username), 'password' => $this->password, 'aktif' => true])) {
            RateLimiter::hit($kunci, 60);
            // Username yang tidak dikenal tidak ditulis, karena bisa jadi itu password yang salah tempat.
            $akun = User::where('username', trim($this->username))->first();
            LogAktivitas::catat('akses', 'login_gagal', $akun ? "Nama pengguna {$akun->username}".($akun->aktif ? '' : ($akun->menunggu ? ', belum disetujui' : ', akun nonaktif')) : 'Nama pengguna tidak dikenal');
            // Hanya disebut bila passwordnya benar, supaya orang lain tidak dapat menebak siapa yang mendaftar.
            $menunggu = $akun?->menunggu && Hash::check($this->password, $akun->password);
            $this->password = '';
            $this->addError('username', $menunggu ? 'Akun Anda belum disetujui Admin.' : 'Nama pengguna atau kata sandi salah.');

            return;
        }
        RateLimiter::clear($kunci);
        session()->regenerate();

        return $this->redirectIntended(route('dashboard'));
    }

    public function render()
    {
        return view('livewire.masuk');
    }
}
