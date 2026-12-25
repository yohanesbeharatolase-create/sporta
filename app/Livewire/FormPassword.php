<?php

namespace App\Livewire;

use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\On;
use Livewire\Component;

/** Setiap petugas mengganti passwordnya sendiri. Akunnya selalu akun yang sedang masuk. */
class FormPassword extends Component
{
    use Bantuan;

    public bool $buka = false;

    public string $password_lama = '';

    public string $password_baru = '';

    public string $password_baru_confirmation = '';

    #[On('buka-form-password')]
    public function mulai(): void
    {
        $this->reset();
        $this->resetValidation();
        $this->buka = true;
    }

    public function simpan(): void
    {
        $this->resetValidation();
        $this->validate(
            ['password_lama' => 'required|string|max:200', 'password_baru' => HalamanPengaturan::ATURAN_PASSWORD.'|different:password_lama'],
            ['password_baru.different' => 'Kata sandi baru harus berbeda dari kata sandi saat ini.'],
        );
        $u = $this->petugas();
        // Layar yang ditinggal terbuka tidak boleh dipakai menebak password.
        $kunci = 'ganti-password|'.$u->id;
        if (RateLimiter::tooManyAttempts($kunci, 5)) {
            throw ValidationException::withMessages(['password_lama' => 'Terlalu banyak percobaan. Coba lagi dalam '.RateLimiter::availableIn($kunci).' detik.']);
        }
        if (! Hash::check($this->password_lama, $u->getAuthPassword())) {
            RateLimiter::hit($kunci, 60);
            throw ValidationException::withMessages(['password_lama' => 'Kata sandi saat ini salah.']);
        }
        RateLimiter::clear($kunci);
        $u->update(['password' => $this->password_baru]);
        // Sesi ini tetap masuk; sesi lain dengan password lama keluar sendiri.
        session()->put('password_hash_'.auth()->getDefaultDriver(), $u->getAuthPassword());
        $this->reset();
        $this->notif('Kata sandi Anda sudah diganti.');
    }

    public function render()
    {
        return view('livewire.form-password');
    }
}
