<?php

namespace App\Http\Controllers\Admin;

use App\Enums\FileVerificationStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\VerifyRegistrationRequest;
use App\Models\Competition;
use App\Models\Registration;
use App\Services\ActivityLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Controller daftar pendaftar dan verifikasi berkas KTM/karya oleh Admin.
 */
class VerificationController extends Controller
{
    public function __construct(private readonly ActivityLogService $activityLogs) {}

    public function index(Request $request): View
    {
        $query = Registration::with('competition', 'user', 'members', 'payment', 'paidPayment', 'verifier');

        if ($request->filled('q')) {
            $term = addcslashes(trim((string) $request->query('q')), '%_\\');
            $query->where(function ($subQuery) use ($term): void {
                $subQuery->where('registration_code', 'like', '%'.$term.'%')
                    ->orWhere('team_name', 'like', '%'.$term.'%')
                    ->orWhereHas('user', fn ($userQuery) => $userQuery->where('name', 'like', '%'.$term.'%'));
            });
        }

        if ($request->filled('lomba')) {
            $query->where('competition_id', (int) $request->query('lomba'));
        }

        if ($request->filled('status') && in_array((string) $request->query('status'), FileVerificationStatus::values(), true)) {
            $query->where('file_status', (string) $request->query('status'));
        }

        $pendaftar = $query->latest()->paginate(20)->withQueryString();
        $competitions = Competition::orderBy('name')->get();

        return view('admin.pendaftar', compact('pendaftar', 'competitions'));
    }

    public function verify(VerifyRegistrationRequest $request, Registration $registration): RedirectResponse
    {
        $data = $request->validated();
        $note = $data['note'] ?? null;

        $registration->update([
            'file_status' => $data['file_status'],
            'note' => $data['file_status'] === FileVerificationStatus::Disetujui->value ? ($note ?: null) : $note,
            'verified_by' => $request->user()->id,
            'verified_at' => now(),
        ]);

        $this->activityLogs->record(
            'Memverifikasi berkas pendaftaran',
            $registration,
            ($registration->registration_code ?: '#'.$registration->id).' — '.$data['file_status'],
            $request->user()->id,
            $request
        );

        return back()->with('ok', 'Status berkas diperbarui.');
    }
}
