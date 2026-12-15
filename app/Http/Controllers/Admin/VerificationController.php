<?php

namespace App\Http\Controllers\Admin;

use App\Enums\FileVerificationStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\VerifyRegistrationRequest;
use App\Models\{Competition, Registration};
use App\Services\ActivityLogService;
use Illuminate\Http\Request;

class VerificationController extends Controller
{
    public function __construct(private readonly ActivityLogService $activityLogs) {}

    public function index(Request $r)
    {
        $query = Registration::with('competition', 'user', 'members', 'payment', 'paidPayment', 'verifier');

        if ($r->filled('q')) {
            $term = trim((string) $r->query('q'));
            $query->where(function ($sub) use ($term) {
                $sub->where('registration_code', 'like', '%' . $term . '%')
                    ->orWhere('team_name', 'like', '%' . $term . '%')
                    ->orWhereHas('user', fn ($q) => $q->where('name', 'like', '%' . $term . '%'));
            });
        }

        if ($r->filled('lomba')) {
            $query->where('competition_id', (int) $r->query('lomba'));
        }

        if ($r->filled('status') && in_array((string) $r->query('status'), FileVerificationStatus::values(), true)) {
            $query->where('file_status', (string) $r->query('status'));
        }

        $pendaftar = $query->latest()->paginate(20)->withQueryString();
        $competitions = Competition::orderBy('name')->get();

        return view('pengelola.pendaftar', compact('pendaftar', 'competitions'));
    }

    public function verify(VerifyRegistrationRequest $r, Registration $registration)
    {
        $data = $r->validated();
        $note = $data['note'] ?? null;

        $registration->update([
            'file_status' => $data['file_status'],
            'note' => $data['file_status'] === FileVerificationStatus::Disetujui->value ? ($note ?: null) : $note,
            'verified_by' => $r->user()->id,
            'verified_at' => now(),
        ]);

        $this->activityLogs->record(
            'Memverifikasi berkas pendaftaran',
            $registration,
            ($registration->registration_code ?: '#' . $registration->id) . ' — ' . $data['file_status'],
            $r->user()->id,
            $r
        );

        return back()->with('ok', 'Status berkas diperbarui.');
    }
}
