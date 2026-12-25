<?php

namespace App\Livewire;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.tamu', ['judul' => 'Buat Akun Admin Pertama'])]
class AkunPertama extends Component
{
    public string $nama = '';

    public string $username = '';

    public string $password = '';

    public string $password_confirmation = '';

    public function mount(): void
    {
        abort_if(User::exists(), 404);
    }

    public function buat()
    {
        abort_if(User::exists(), 403, 'Akun pertama sudah dibuat.');
        $data = $this->validate(HalamanPengaturan::aturanAkun() + ['password' => HalamanPengaturan::ATURAN_PASSWORD]);
        // Kunci mencegah dua akun "pertama" bila tombol terkirim bersamaan.
        $user = Cache::lock('akun-pertama', 10)->block(5, function () use ($data) {
            abort_if(User::exists(), 403, 'Akun pertama sudah dibuat.');

            return User::create(['role' => 'admin', 'aktif' => true] + $data);
        });
        Auth::login($user);
        session()->regenerate();
        session()->flash('notif', ['pesan' => 'Akun Admin dibuat. Lengkapi kop dan nama pejabat di Pengaturan.']);

        return $this->redirectRoute('dashboard');
    }

    public function render()
    {
        return view('livewire.akun-pertama');
    }
}
