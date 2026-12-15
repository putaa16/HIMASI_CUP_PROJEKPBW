<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\Registration;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class FileAccessController extends Controller
{
    public function show(Request $r, Registration $registration, string $type)
    {
        $user = $r->user();
        abort_unless($user !== null, 403);

        $allowedRoles = [
            UserRole::Peserta->value,
            UserRole::Admin->value,
            UserRole::SuperAdmin->value,
            UserRole::Ketua->value,
        ];
        abort_unless(in_array($user->role, $allowedRoles, true), 403);

        if ($user->role === UserRole::Peserta->value) {
            abort_unless($registration->user_id === $user->id, 403);
        }

        if ($type === 'artwork') {
            $path = $registration->artwork_path;
        } else {
            $member = $registration->members()->findOrFail((int) $type);
            $path = $member->ktm_path;
        }

        if (!$path || !Storage::disk('local')->exists($path)) {
            abort(404, 'Berkas tidak ditemukan.');
        }

        if ($r->boolean('preview')) {
            return Storage::disk('local')->response($path);
        }

        return Storage::disk('local')->download($path);
    }
}
