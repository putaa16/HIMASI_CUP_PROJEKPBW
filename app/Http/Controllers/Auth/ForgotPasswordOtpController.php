<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\PasswordResetRequest;
use App\Models\User;
use App\Services\ActivityLogService;
use App\Services\OtpThrottleService;
use App\Services\WhatsAppOtpService;
use App\Support\Phone;
use App\Support\ValidationMessages;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

/**
 * Controller pemulihan lupa password dengan 2 jalur:
 * 1) Jalur OTP WhatsApp (aktif otomatis jika Fonnte terkonfigurasi),
 * 2) Jalur persetujuan manual Super Admin terikat sesi browser (fallback).
 */
class ForgotPasswordOtpController extends Controller
{
    public function __construct(
        private readonly WhatsAppOtpService $otpService,
        private readonly OtpThrottleService $throttle,
        private readonly ActivityLogService $activityLogs,
    ) {}

    public function showForgot(Request $request): View
    {
        return view('auth.forgot', $this->recoveryViewData($request));
    }

    public function showReset(Request $request): View
    {
        return view('auth.reset', $this->recoveryViewData($request));
    }

    public function send(Request $request): RedirectResponse
    {
        if ($this->shouldUseOtp($request)) {
            return $this->sendOtpReset($request);
        }

        return $this->submitApprovalReset($request);
    }

    public function update(Request $request): RedirectResponse
    {
        if ($this->shouldUseOtp($request)) {
            return $this->resetWithOtp($request);
        }

        return $this->resetWithApproval($request);
    }

    /**
     * Kirim kode OTP 6 digit ke WhatsApp terdaftar (dengan anti-enumerasi akun & rate limiting).
     */
    private function sendOtpReset(Request $request): RedirectResponse
    {
        $rawIdentifier = trim((string) ($request->input('identifier') ?? $request->input('username')));
        $request->merge(['identifier' => $rawIdentifier]);

        $request->validate([
            'identifier' => ['required', 'string', 'max:50'],
        ], [
            'identifier.required' => 'Masukkan username atau nomor WhatsApp yang terdaftar.',
        ]);

        if ($ipLimit = $this->throttle->checkIp((string) $request->ip())) {
            return back()
                ->withErrors(['identifier' => $ipLimit['message']])
                ->withInput($request->only('identifier', 'username'));
        }

        $user = $this->findUserByIdentifier($rawIdentifier);

        if ($user && $user->is_active !== false && $this->otpService->normalizePhone($user->phone)) {
            $result = $this->otpService->issue($user, WhatsAppOtpService::PURPOSE_FORGOT, (string) $request->ip());

            if (! $result['ok'] && ($result['status'] ?? 0) === 429) {
                $response = back()
                    ->withErrors(['identifier' => $result['message']])
                    ->withInput($request->only('identifier', 'username'));

                if (! empty($result['retry_after'])) {
                    $response->with('otp_cooldown_until', now()->addSeconds((int) $result['retry_after'])->timestamp);
                }

                return $response;
            }
        } else {
            // Tetap terapkan throttle pada akun yang tidak dikenal agar tidak membocorkan status akun
            $unknownKey = 'unknown:'.hash('sha256', strtolower($rawIdentifier));
            if ($limit = $this->throttle->checkSend($unknownKey, null, (string) $request->ip())) {
                return back()
                    ->withErrors(['identifier' => $limit['message']])
                    ->with('otp_cooldown_until', now()->addSeconds((int) $limit['retry_after'])->timestamp)
                    ->withInput($request->only('identifier', 'username'));
            }
            $this->throttle->hit($unknownKey, null, (string) $request->ip());
        }

        return redirect()->route('password.reset')
            ->with('ok', 'Jika akun terdaftar dan aktif, kode OTP 6 digit telah dikirim ke WhatsApp Anda. Berlaku 5 menit.')
            ->with('otp_identifier', $rawIdentifier)
            ->with('otp_cooldown_until', now()->addSeconds(OtpThrottleService::COOLDOWN_SECONDS)->timestamp);
    }

    /**
     * Ajukan permohonan reset password manual untuk ditinjau Super Admin (terikat sesi browser pemohon).
     */
    private function submitApprovalReset(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'username' => ['required', 'string', 'max:30'],
        ], [
            'username.required' => 'Masukkan username akun Anda.',
            'username.max' => 'Username maksimal terdiri dari 30 karakter.',
        ]);
        $username = trim($data['username']);

        if ($user = User::where('username', $username)->first()) {
            $sessionHash = $this->sessionHash($request);

            DB::transaction(function () use ($user, $sessionHash): void {
                User::whereKey($user->id)->lockForUpdate()->firstOrFail();

                $activeRequest = PasswordResetRequest::where('user_id', $user->id)
                    ->where('session_hash', $sessionHash)
                    ->where(function ($query): void {
                        $query->where('status', PasswordResetRequest::STATUS_PENDING)
                            ->orWhere(function ($approvedQuery): void {
                                $approvedQuery->where('status', PasswordResetRequest::STATUS_APPROVED)
                                    ->where('expires_at', '>', now());
                            });
                    })
                    ->lockForUpdate()
                    ->first();

                if (! $activeRequest) {
                    PasswordResetRequest::create([
                        'user_id' => $user->id,
                        'session_hash' => $sessionHash,
                        'status' => PasswordResetRequest::STATUS_PENDING,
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

    /**
     * Verifikasi OTP 6 digit lalu simpan password baru dan putuskan seluruh sesi aktif.
     */
    private function resetWithOtp(Request $request): RedirectResponse
    {
        $rawIdentifier = trim((string) ($request->input('identifier') ?? $request->input('username')));
        $request->merge(['identifier' => $rawIdentifier]);

        $data = $request->validate([
            'identifier' => ['required', 'string', 'max:50'],
            'otp' => ['required', 'digits:6'],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ], array_merge(ValidationMessages::AUTH, [
            'identifier.required' => 'Masukkan username atau nomor WhatsApp Anda.',
            'otp.required' => 'Kode OTP wajib diisi.',
            'otp.digits' => 'Kode OTP harus terdiri dari 6 digit angka.',
        ]));

        $user = $this->findUserByIdentifier($rawIdentifier);

        if (! $user || $user->is_active === false) {
            return back()
                ->withErrors(['otp' => 'Kode OTP tidak valid atau sudah kedaluwarsa.'])
                ->withInput($request->only('identifier', 'username'));
        }

        $check = $this->otpService->verify($user->id, WhatsAppOtpService::PURPOSE_FORGOT, (string) $data['otp']);
        if (! $check['ok']) {
            return back()
                ->withErrors(['otp' => $check['message']])
                ->withInput($request->only('identifier', 'username'));
        }

        DB::transaction(function () use ($request, $user, $data): void {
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
                $request
            );
        });

        return redirect()->route('login')->with('ok', 'Password berhasil diganti. Silakan masuk dengan password baru.');
    }

    /**
     * Simpan password baru menggunakan persetujuan aktif dari Super Admin pada sesi browser yang sama.
     */
    private function resetWithApproval(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'username' => ['required', 'string', 'max:30'],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ], ValidationMessages::AUTH);

        $user = User::where('username', trim($data['username']))->first();

        $updated = $user && DB::transaction(function () use ($request, $user, $data): bool {
            $resetRequest = PasswordResetRequest::where('user_id', $user->id)
                ->where('session_hash', $this->sessionHash($request))
                ->where('status', PasswordResetRequest::STATUS_APPROVED)
                ->where('expires_at', '>', now())
                ->lockForUpdate()
                ->first();

            if (! $resetRequest) {
                return false;
            }

            $lockedUser = User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            $lockedUser->forceFill([
                'password' => $data['password'],
                'remember_token' => null,
            ])->save();

            DB::table('sessions')->where('user_id', $lockedUser->id)->delete();

            $resetRequest->update([
                'status' => PasswordResetRequest::STATUS_COMPLETED,
                'completed_at' => now(),
            ]);

            $this->activityLogs->record(
                'Reset password via persetujuan Super Admin',
                $lockedUser,
                $lockedUser->username,
                $lockedUser->id,
                $request
            );

            return true;
        });

        if (! $updated) {
            return back()->withErrors([
                'username' => 'Belum ada persetujuan yang masih berlaku untuk sesi ini. Pastikan permohonan disetujui dan gunakan browser yang sama.',
            ])->withInput($request->only('username'));
        }

        return redirect()->route('login')->with('ok', 'Password berhasil diganti. Silakan masuk dengan password baru.');
    }

    private function shouldUseOtp(Request $request): bool
    {
        return $this->otpService->isConfigured() && $request->input('mode') !== 'approval';
    }

    /**
     * @return array{otpEnabled: bool, cooldown: int, fonnteConfigured: bool}
     */
    private function recoveryViewData(Request $request): array
    {
        $fonnteConfigured = $this->otpService->isConfigured();
        $otpEnabled = $fonnteConfigured && $request->query('mode') !== 'approval';
        $cooldownUntil = (int) session('otp_cooldown_until', 0);
        $cooldown = max(0, $cooldownUntil - now()->timestamp);

        return compact('otpEnabled', 'cooldown', 'fonnteConfigured');
    }

    private function findUserByIdentifier(string $identifier): ?User
    {
        $normalizedPhone = Phone::normalize($identifier);
        if ($normalizedPhone) {
            $userByPhone = User::where('phone', $normalizedPhone)->first();
            if ($userByPhone) {
                return $userByPhone;
            }
        }

        return User::where('username', $identifier)->first();
    }

    private function sessionHash(Request $request): string
    {
        return hash_hmac('sha256', $request->session()->getId(), (string) config('app.key'));
    }
}
