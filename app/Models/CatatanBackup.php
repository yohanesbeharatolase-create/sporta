<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CatatanBackup extends Model
{
    protected $table = 'catatan_backup';

    public $timestamps = false;

    protected $guarded = ['id'];

    protected $casts = ['mulai' => 'datetime', 'selesai' => 'datetime', 'otomatis' => 'boolean'];
}
