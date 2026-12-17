<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\PasswordResetRequest;
use App\Services\ActivityLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Controller pemeriksaan dan persetujuan/penolakan permohonan reset password oleh Super Admin.
 */
class PasswordResetApprovalController extends Controller
{
    public function __construct(private readonly ActivityLogService $activityLogs) {}

    public function index(): View
    {
        $requests = PasswordResetRequest::with('user')
            ->pending()
            ->latest()
            ->paginate(20);

        return view('superadmin.password-resets', compact('requests'));
    }

    public function approve(Request $request, PasswordResetRequest $passwordResetRequest): RedirectResponse
    {
        $approved = DB::transaction(function () use ($request, $passwordResetRequest): bool {
            $locked = PasswordResetRequest::whereKey($passwordResetRequest->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status !== PasswordResetRequest::STATUS_PENDING) {
                return false;
            }

            $locked->update([
                'status' => PasswordResetRequest::STATUS_APPROVED,
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
                'expires_at' => now()->addHours(6),
            ]);

            return true;
        });

        if (! $approved) {
            return back()->withErrors(['permohonan' => 'Permohonan ini sudah diproses. Muat ulang daftar.']);
        }

        $this->activityLogs->record(
            'Menyetujui permohonan reset password',
            $passwordResetRequest,
            'Permohonan #'.$passwordResetRequest->id,
            $request->user()->id,
            $request
        );

        return back()->with('ok', 'Permohonan disetujui. Hak reset berlaku 6 jam dan hanya pada browser pemohon.');
    }

    public function reject(Request $request, PasswordResetRequest $passwordResetRequest): RedirectResponse
    {
        $rejected = DB::transaction(function () use ($request, $passwordResetRequest): bool {
            $locked = PasswordResetRequest::whereKey($passwordResetRequest->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status !== PasswordResetRequest::STATUS_PENDING) {
                return false;
            }

            $locked->update([
                'status' => PasswordResetRequest::STATUS_REJECTED,
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
            ]);

            return true;
        });

        if (! $rejected) {
            return back()->withErrors(['permohonan' => 'Permohonan ini sudah diproses. Muat ulang daftar.']);
        }

        $this->activityLogs->record(
            'Menolak permohonan reset password',
            $passwordResetRequest,
            'Permohonan #'.$passwordResetRequest->id,
            $request->user()->id,
            $request
        );

        return back()->with('ok', 'Permohonan ditolak.');
    }
}
