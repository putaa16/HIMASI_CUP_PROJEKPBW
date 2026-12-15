<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\PasswordResetRequest;
use App\Services\ActivityLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PasswordResetApprovalController extends Controller
{
    public function __construct(private readonly ActivityLogService $activityLogs) {}

    public function index()
    {
        $requests = PasswordResetRequest::with('user')
            ->where('status', 'pending')
            ->latest()
            ->paginate(20);

        return view('pengelola.password-resets', compact('requests'));
    }

    public function approve(Request $r, PasswordResetRequest $passwordResetRequest)
    {
        $approved = DB::transaction(function () use ($r, $passwordResetRequest) {
            $request = PasswordResetRequest::whereKey($passwordResetRequest->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($request->status !== 'pending') {
                return false;
            }

            $request->update([
                'status' => 'approved',
                'reviewed_by' => $r->user()->id,
                'reviewed_at' => now(),
                'expires_at' => now()->addHours(6),
            ]);

            return true;
        });

        if (!$approved) {
            return back()->withErrors(['permohonan' => 'Permohonan ini sudah diproses. Muat ulang daftar.']);
        }

        $this->activityLogs->record(
            'Menyetujui permohonan reset password',
            $passwordResetRequest,
            'Permohonan #' . $passwordResetRequest->id,
            $r->user()->id,
            $r
        );

        return back()->with('ok', 'Permohonan disetujui. Hak reset berlaku 6 jam dan hanya pada browser pemohon.');
    }

    public function reject(Request $r, PasswordResetRequest $passwordResetRequest)
    {
        $rejected = DB::transaction(function () use ($r, $passwordResetRequest) {
            $request = PasswordResetRequest::whereKey($passwordResetRequest->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($request->status !== 'pending') {
                return false;
            }

            $request->update([
                'status' => 'rejected',
                'reviewed_by' => $r->user()->id,
                'reviewed_at' => now(),
            ]);

            return true;
        });

        if (!$rejected) {
            return back()->withErrors(['permohonan' => 'Permohonan ini sudah diproses. Muat ulang daftar.']);
        }

        $this->activityLogs->record(
            'Menolak permohonan reset password',
            $passwordResetRequest,
            'Permohonan #' . $passwordResetRequest->id,
            $r->user()->id,
            $r
        );

        return back()->with('ok', 'Permohonan ditolak.');
    }
}
