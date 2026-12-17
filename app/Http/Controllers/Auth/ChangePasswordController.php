<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ChangePasswordRequest;
use App\Services\ActivityLogService;
use App\Services\OtpThrottleService;
use App\Services\WhatsAppOtpService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Controller ganti password untuk pengguna yang sedang login (mendukung OTP WhatsApp atau fallback password saat ini).
 */
class ChangePasswordController extends Controller
{
    public function __construct(
        private readonly WhatsAppOtpService $otpService,
        private readonly OtpThrottleService $throttle,
        private readonly ActivityLogService $activityLogs,
    ) {}

    public function show(Request $request): View
    {
        $otpEnabled = $this->otpService->isConfigured();
        $phone = $this->otpService->normalizePhone($request->user()->phone);
        $cooldown = $phone ? $this->throttle->cooldownRemaining($phone) : 0;

        $sessionUntil = (int) session('otp_cooldown_until', 0);
        if ($sessionUntil > now()->timestamp) {
            $cooldown = max($cooldown, $sessionUntil - now()->timestamp);
        }

        return view('auth.change-password', [
            'otpEnabled' => $otpEnabled,
            'cooldown' => $cooldown,
            'maskedPhone' => $request->user()->maskedPhone(),
        ]);
    }

    public function sendOtp(Request $request): JsonResponse|RedirectResponse
    {
        if (! $this->otpService->isConfigured()) {
            $message = 'Layanan OTP WhatsApp belum aktif. Anda dapat langsung mengganti password dengan password saat ini.';

            return $request->expectsJson()
                ? response()->json(['message' => $message], 422)
                : back()->withErrors(['otp' => $message]);
        }

        $result = $this->otpService->issue(
            $request->user(),
            WhatsAppOtpService::PURPOSE_CHANGE,
            (string) $request->ip()
        );

        if (! $result['ok']) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $result['message'],
                    'retry_after' => $result['retry_after'] ?? 0,
                ], $result['status'] ?? 422);
            }

            $response = back()->withErrors(['otp' => $result['message']]);
            if (! empty($result['retry_after'])) {
                $response->with('otp_cooldown_until', now()->addSeconds((int) $result['retry_after'])->timestamp);
            }

            return $response;
        }

        $retryAfter = (int) ($result['retry_after'] ?? OtpThrottleService::COOLDOWN_SECONDS);
        $okMessage = 'Kode OTP 6 digit telah dikirim ke nomor WhatsApp Anda. Berlaku selama 5 menit.';

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'message' => $okMessage,
                'retry_after' => $retryAfter,
            ]);
        }

        return back()
            ->with('ok', $okMessage)
            ->with('otp_cooldown_until', now()->addSeconds($retryAfter)->timestamp);
    }

    public function update(ChangePasswordRequest $request): RedirectResponse
    {
        $otpEnabled = $this->otpService->isConfigured();
        $data = $request->validated();

        if ($otpEnabled) {
            $check = $this->otpService->verify(
                $request->user()->id,
                WhatsAppOtpService::PURPOSE_CHANGE,
                (string) $data['otp']
            );
            if (! $check['ok']) {
                return back()->withErrors(['otp' => $check['message']]);
            }
        }

        $user = $request->user();
        $user->forceFill([
            'password' => $data['password'],
            'remember_token' => Str::random(60),
        ])->save();

        $request->session()->regenerate();

        $this->activityLogs->record(
            'Mengganti password akun',
            $user,
            $otpEnabled ? 'Via verifikasi OTP WhatsApp' : 'Via verifikasi password saat ini',
            $user->id,
            $request
        );

        return redirect()->route('password.change')->with('ok', 'Password akun Anda berhasil diperbarui.');
    }
}
