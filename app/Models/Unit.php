<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Unit extends Model
{
    use TercatatDiLog;

    private const JENIS_LOG = 'unit';

    private const KOLOM_LOG = ['nama' => 'nama', 'singkat' => 'nama singkat', 'aktif' => 'keadaan'];

    protected $fillable = ['nama', 'singkat', 'urutan', 'aktif'];

    protected $casts = ['aktif' => 'boolean'];

    private function sebutanLog(): string
    {
        return "Unit {$this->nama}";
    }

    public function scopeUrut(Builder $q): void
    {
        $q->orderBy('urutan')->orderBy('id');
    }

    public function scopeAktif(Builder $q): void
    {
        $q->where('aktif', true);
    }
}
