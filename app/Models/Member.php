<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Model data anggota beserta lokasi berkas KTM milik suatu pendaftaran (tabel `members`).
 */
class Member extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'registration_id',
        'name',
        'ktm_path',
    ];

    public function registration(): BelongsTo
    {
        return $this->belongsTo(Registration::class);
    }
}
