<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    use TercatatDiLog;

    private const JENIS_LOG = 'akun';

    private const KOLOM_LOG = ['nama' => 'nama', 'username' => 'username', 'role' => 'role', 'aktif' => 'keadaan', 'password' => 'password'];

    protected $fillable = ['nama', 'username', 'password', 'role', 'aktif', 'menunggu'];

    protected $attributes = ['aktif' => true, 'menunggu' => false];

    protected $hidden = ['password', 'remember_token'];

    protected $casts = ['password' => 'hashed', 'aktif' => 'boolean', 'menunggu' => 'boolean'];

    private function sebutanLog(): string
    {
        return "Akun {$this->nama} ({$this->username}, {$this->namaRole()})";
    }

    public function admin(): bool
    {
        return $this->role === 'admin';
    }

    public function namaRole(): string
    {
        return $this->admin() ? 'Admin' : 'Umum';
    }
}
