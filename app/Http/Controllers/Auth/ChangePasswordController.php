<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\ChangePasswordRequest;
use App\Services\{ActivityLogService, OtpThrottleService, WhatsAppOtpService};
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ChangePasswordController extends Controller
{
    public function __construct(
        private readonly WhatsAppOtpService $otpService,
        private readonly OtpThrottleService $throttle,
        private readonly ActivityLogService $activityLogs,
    ) {}

    public function show(Request $r)
    {
        $otpEnabled = $this->otpService->isConfigured();
        $phone = $this->otpService->normalizePhone($r->user()->phone);
        $cooldown = $phone ? $this->throttle->cooldownRemaining($phone) : 0;

        $sessionUntil = (int) session('otp_cooldown_until', 0);
        if ($sessionUntil > now()->timestamp) {
            $cooldown = max($cooldown, $sessionUntil - now()->timestamp);
        }

        return view('auth.change-password', compact('otpEnabled', 'cooldown'));
    }

    public function sendOtp(Request $r)
    {
        if (!$this->otpService->isConfigured()) {
            $msg = 'Layanan OTP WhatsApp belum aktif. Anda dapat langsung mengganti password dengan password saat ini.';
            if ($r->expectsJson()) {
                return response()->json(['message' => $msg], 422);
            }
            return back()->withErrors(['otp' => $msg]);
        }

        $result = $this->otpService->issue($r->user(), WhatsAppOtpService::PURPOSE_CHANGE, (string) $r->ip());

        if (!$result['ok']) {
            if ($r->expectsJson()) {
                return response()->json([
                    'message' => $result['message'],
                    'retry_after' => $result['retry_after'] ?? 0,
                ], $result['status'] ?? 422);
            }

            $resp = back()->withErrors(['otp' => $result['message']]);
            if (!empty($result['retry_after'])) {
                $resp->with('otp_cooldown_until', now()->addSeconds((int) $result['retry_after'])->timestamp);
            }
            return $resp;
        }

        $retryAfter = (int) ($result['retry_after'] ?? OtpThrottleService::COOLDOWN_SECONDS);
        $okMsg = 'Kode OTP 6 digit telah dikirim ke nomor WhatsApp Anda. Berlaku selama 5 menit.';

        if ($r->expectsJson()) {
            return response()->json([
                'ok' => true,
                'message' => $okMsg,
                'retry_after' => $retryAfter,
            ]);
        }

        return back()
            ->with('ok', $okMsg)
            ->with('otp_cooldown_until', now()->addSeconds($retryAfter)->timestamp);
    }

    public function update(ChangePasswordRequest $r)
    {
        $otpEnabled = $this->otpService->isConfigured();
        $data = $r->validated();

        if ($otpEnabled) {
            $check = $this->otpService->verify($r->user()->id, WhatsAppOtpService::PURPOSE_CHANGE, (string) $data['otp']);
            if (!$check['ok']) {
                return back()->withErrors(['otp' => $check['message']]);
            }
        }

        $user = $r->user();
        $user->forceFill([
            'password' => $data['password'],
            'remember_token' => Str::random(60),
        ])->save();

        $r->session()->regenerate();

        $this->activityLogs->record(
            'Mengganti password akun',
            $user,
            $otpEnabled ? 'Via verifikasi OTP WhatsApp' : 'Via verifikasi password saat ini',
            $user->id,
            $r
        );

        return redirect()->route('password.change')->with('ok', 'Password akun Anda berhasil diperbarui.');
    }
}
