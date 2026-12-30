<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\Registration;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Controller akses berkas privat peserta (KTM anggota dan karya desain) dari storage lokal.
 * Hanya pemilik pendaftaran, Admin, Ketua Pelaksana, dan Super Admin yang diizinkan mengakses.
 */
class FileAccessController extends Controller
{
    public function show(Request $request, Registration $registration, string $type): StreamedResponse
    {
        $user = $request->user();
        abort_unless($user !== null, 403);

        abort_unless($user->hasRole(
            UserRole::Peserta->value,
            UserRole::Admin->value,
            UserRole::SuperAdmin->value,
            UserRole::Ketua->value,
        ), 403);

        if ($user->role === UserRole::Peserta->value) {
            abort_unless($registration->user_id === $user->id, 403);
        }

        if ($type === 'artwork') {
            $path = $registration->artwork_path;
        } else {
            $member = $registration->members()->findOrFail((int) $type);
            $path = $member->ktm_path;
        }

        if (! $path || ! Storage::disk('local')->exists($path)) {
            abort(404, 'Berkas tidak ditemukan.');
        }

        // Peserta hanya diizinkan melihat berkas secara langsung (pratinjau inline), bukan mengunduh.
        $isPeserta = $user->role === UserRole::Peserta->value;

        if ($isPeserta || $request->boolean('preview')) {
            return Storage::disk('local')->response($path, null, [
                'X-Content-Type-Options' => 'nosniff',
                'Content-Security-Policy' => "default-src 'none'; sandbox",
            ]);
        }

        return Storage::disk('local')->download($path);
    }
}
