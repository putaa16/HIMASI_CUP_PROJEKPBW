<?php

namespace App\Services;

use App\Models\ActivityLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

/**
 * Service pencatatan log aktivitas penting (audit trail) ke tabel `activity_logs`.
 */
class ActivityLogService
{
    public function record(
        string $action,
        ?Model $subject = null,
        ?string $description = null,
        ?int $userId = null,
        ?Request $request = null,
    ): ActivityLog {
        $req = $request ?? (app()->bound('request') ? request() : null);
        $resolvedUserId = $userId ?? $req?->user()?->id;

        return ActivityLog::create([
            'user_id' => $resolvedUserId,
            'action' => $action,
            'subject_type' => $subject ? $subject::class : null,
            'subject_id' => $subject?->getKey(),
            'description' => $description,
            'ip_address' => $req?->ip(),
            'user_agent' => $req ? substr((string) $req->userAgent(), 0, 500) : null,
        ]);
    }
}
