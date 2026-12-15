<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\{PasswordResetRequest, User};
use App\Services\{ActivityLogService, OtpThrottleService, WhatsAppOtpService};
use App\Support\Phone;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class ForgotPasswordOtpController extends Controller
{
    public function __construct(
        private readonly WhatsAppOtpService $otpService,
        private readonly OtpThrottleService $throttle,
        private readonly ActivityLogService $activityLogs,
    ) {}

    public function showForgot(Request $r)
    {
        $otpEnabled = $this->otpService->isConfigured() && $r->query('mode') !== 'approval';
        $cooldownUntil = (int) session('otp_cooldown_until', 0);
        $cooldown = max(0, $cooldownUntil - now()->timestamp);
        $fonnteConfigured = $this->otpService->isConfigured();

        return view('auth.forgot', compact('otpEnabled', 'cooldown', 'fonnteConfigured'));
    }

    public function showReset(Request $r)
    {
        $otpEnabled = $this->otpService->isConfigured() && $r->query('mode') !== 'approval';
        $cooldownUntil = (int) session('otp_cooldown_until', 0);
        $cooldown = max(0, $cooldownUntil - now()->timestamp);
        $fonnteConfigured = $this->otpService->isConfigured();

        return view('auth.reset', compact('otpEnabled', 'cooldown', 'fonnteConfigured'));
    }

    public function send(Request $r)
    {
        $useOtp = $this->otpService->isConfigured() && $r->input('mode') !== 'approval';

        if ($useOtp) {
            $rawIdentifier = trim((string) ($r->input('identifier') ?? $r->input('username')));
            $r->merge(['identifier' => $rawIdentifier]);

            $r->validate([
                'identifier' => 'required|string|max:50',
            ], [
                'identifier.required' => 'Masukkan username atau nomor WhatsApp yang terdaftar.',
            ]);

            if ($ipLimit = $this->throttle->checkIp((string) $r->ip())) {
                return back()
                    ->withErrors(['identifier' => $ipLimit['message']])
                    ->withInput($r->only('identifier', 'username'));
            }

            $user = $this->findUserByIdentifier($rawIdentifier);

            if ($user && $user->is_active !== false && $this->otpService->normalizePhone($user->phone)) {
                $res = $this->otpService->issue($user, WhatsAppOtpService::PURPOSE_FORGOT, (string) $r->ip());
                if (!$res['ok'] && ($res['status'] ?? 0) === 429) {
                    $resp = back()
                        ->withErrors(['identifier' => $res['message']])
                        ->withInput($r->only('identifier', 'username'));
                    if (!empty($res['retry_after'])) {
                        $resp->with('otp_cooldown_until', now()->addSeconds((int) $res['retry_after'])->timestamp);
                    }
                    return $resp;
                }
            } else {
                $unknownKey = 'unknown:' . hash('sha256', strtolower($rawIdentifier));
                if ($limit = $this->throttle->checkSend($unknownKey, null, (string) $r->ip())) {
                    return back()
                        ->withErrors(['identifier' => $limit['message']])
                        ->with('otp_cooldown_until', now()->addSeconds((int) $limit['retry_after'])->timestamp)
                        ->withInput($r->only('identifier', 'username'));
                }
                $this->throttle->hit($unknownKey, null, (string) $r->ip());
            }

            return redirect()->route('password.reset')
                ->with('ok', 'Jika akun terdaftar dan aktif, kode OTP 6 digit telah dikirim ke WhatsApp Anda. Berlaku 5 menit.')
                ->with('otp_identifier', $rawIdentifier)
                ->with('otp_cooldown_until', now()->addSeconds(OtpThrottleService::COOLDOWN_SECONDS)->timestamp);
        }

        $data = $r->validate(['username' => 'required|string|max:30']);
        $username = trim($data['username']);

        if ($user = User::where('username', $username)->first()) {
            $sessionHash = $this->sessionHash($r);
            DB::transaction(function () use ($user, $sessionHash) {
                User::whereKey($user->id)->lockForUpdate()->firstOrFail();

                $activeRequest = PasswordResetRequest::where('user_id', $user->id)
                    ->where('session_hash', $sessionHash)
                    ->where(function ($query) {
                        $query->where('status', 'pending')
                            ->orWhere(function ($query) {
                                $query->where('status', 'approved')
                                    ->where('expires_at', '>', now());
                            });
                    })
                    ->lockForUpdate()
                    ->first();

                if (!$activeRequest) {
                    PasswordResetRequest::create([
                        'user_id' => $user->id,
                        'session_hash' => $sessionHash,
                        'status' => 'pending',
                    ]);
                }
            });
        }

        $redirectUrl = $this->otpService->isConfigured()
            ? route('password.reset', ['mode' => 'approval'])
            : route('password.reset');

        return redirect($redirectUrl)->with(
            'ok',
            'Jika username terdaftar, permohonan akan ditinjau superadmin. Gunakan browser yang sama setelah disetujui.'
        );
    }

    public function update(Request $r)
    {
        $useOtp = $this->otpService->isConfigured() && $r->input('mode') !== 'approval';

        if ($useOtp) {
            $rawIdentifier = trim((string) ($r->input('identifier') ?? $r->input('username')));
            $r->merge(['identifier' => $rawIdentifier]);

            $data = $r->validate([
                'identifier' => 'required|string|max:50',
                'otp' => 'required|digits:6',
                'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
            ], array_merge(AuthController::MESSAGES, [
                'identifier.required' => 'Masukkan username atau nomor WhatsApp Anda.',
                'otp.required' => 'Kode OTP wajib diisi.',
                'otp.digits' => 'Kode OTP harus terdiri dari 6 digit angka.',
            ]));

            $user = $this->findUserByIdentifier($rawIdentifier);

            if (!$user || $user->is_active === false) {
                return back()
                    ->withErrors(['otp' => 'Kode OTP tidak valid atau sudah kedaluwarsa.'])
                    ->withInput($r->only('identifier', 'username'));
            }

            $check = $this->otpService->verify($user->id, WhatsAppOtpService::PURPOSE_FORGOT, (string) $data['otp']);
            if (!$check['ok']) {
                return back()
                    ->withErrors(['otp' => $check['message']])
                    ->withInput($r->only('identifier', 'username'));
            }

            DB::transaction(function () use ($r, $user, $data) {
                $lockedUser = User::whereKey($user->id)->lockForUpdate()->firstOrFail();
                $lockedUser->forceFill([
                    'password' => $data['password'],
                    'remember_token' => Str::random(60),
                ])->save();
                DB::table('sessions')->where('user_id', $lockedUser->id)->delete();

                $this->activityLogs->record(
                    'Reset password via OTP WhatsApp',
                    $lockedUser,
                    $lockedUser->username,
                    $lockedUser->id,
                    $r
                );
            });

            return redirect()->route('login')->with('ok', 'Password berhasil diganti. Silakan masuk dengan password baru.');
        }

        $data = $r->validate([
            'username' => 'required|string|max:30',
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ], AuthController::MESSAGES);

        $user = User::where('username', trim($data['username']))->first();
        $updated = $user && DB::transaction(function () use ($r, $user, $data) {
            $resetRequest = PasswordResetRequest::where('user_id', $user->id)
                ->where('session_hash', $this->sessionHash($r))
                ->where('status', 'approved')
                ->where('expires_at', '>', now())
                ->lockForUpdate()
                ->first();

            if (!$resetRequest) {
                return false;
            }

            $lockedUser = User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            $lockedUser->forceFill([
                'password' => $data['password'],
                'remember_token' => null,
            ])->save();
            DB::table('sessions')->where('user_id', $lockedUser->id)->delete();
            $resetRequest->update([
                'status' => 'completed',
                'completed_at' => now(),
            ]);

            $this->activityLogs->record(
                'Reset password via persetujuan Super Admin',
                $lockedUser,
                $lockedUser->username,
                $lockedUser->id,
                $r
            );

            return true;
        });

        if (!$updated) {
            return back()->withErrors([
                'username' => 'Belum ada persetujuan yang masih berlaku untuk sesi ini. Pastikan permohonan disetujui dan gunakan browser yang sama.',
            ])->withInput($r->only('username'));
        }

        return redirect()->route('login')->with('ok', 'Password berhasil diganti. Silakan masuk dengan password baru.');
    }

    private function findUserByIdentifier(string $identifier): ?User
    {
        $normalizedPhone = Phone::normalize($identifier);
        if ($normalizedPhone) {
            $byPhone = User::where('phone', $normalizedPhone)->first();
            if ($byPhone) {
                return $byPhone;
            }
        }

        return User::where('username', $identifier)->first();
    }

    private function sessionHash(Request $request): string
    {
        return hash_hmac('sha256', $request->session()->getId(), (string) config('app.key'));
    }
}
