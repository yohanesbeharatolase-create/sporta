<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RiwayatSurat extends Model
{
    protected $table = 'riwayat_surat';

    public const UPDATED_AT = null;

    protected $guarded = ['id'];

    protected $casts = ['data_lama' => 'array', 'created_at' => 'datetime'];

    public function petugas(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
