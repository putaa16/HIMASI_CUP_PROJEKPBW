<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Model catatan audit trail aktivitas penting pada sistem (tabel `activity_logs`).
 */
class ActivityLog extends Model
{
    protected $fillable = [
        'user_id',
        'action',
        'subject_type',
        'subject_id',
        'description',
        'ip_address',
        'user_agent',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Ringkasan label objek target yang dipengaruhi aktivitas ini, misal `Registration #12`.
     */
    public function subjectLabel(): string
    {
        if (! $this->subject_type) {
            return '-';
        }

        $base = class_basename($this->subject_type);

        return $this->subject_id ? "{$base} #{$this->subject_id}" : $base;
    }
}
