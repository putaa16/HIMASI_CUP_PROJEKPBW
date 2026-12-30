<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\User;
use App\Services\ActivityLogService;
use App\Services\OtpThrottleService;
use App\Services\WhatsAppOtpService;
use App\Support\Phone;
use App\Support\ValidationMessages;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Controller autentikasi dasar pengguna (registrasi akun peserta, login, dan logout).
 */
class AuthController extends Controller
{
    public const MESSAGES = ValidationMessages::AUTH;

    public const REGISTER_OTP_SESSION_KEY = 'register_otp_verified';

    public const REGISTER_OTP_VERIFIED_TTL = 180;

    public function __construct(
        private readonly ActivityLogService $activityLogs,
        private readonly WhatsAppOtpService $otpService,
        private readonly OtpThrottleService $throttle,
    ) {}

    public function showRegister(Request $request): View
    {
        $otpEnabled = $this->otpService->isConfigured();
        $verifiedPhone = $this->verifiedRegistrationOtp($request);
        $oldPhone = Phone::normalize((string) old('phone', ''));
        $cooldown = $oldPhone ? $this->throttle->cooldownRemaining($oldPhone) : 0;

        $sessionUntil = (int) $request->session()->get('register_otp_cooldown_until', 0);
        if ($sessionUntil > now()->timestamp) {
            $cooldown = max($cooldown, $sessionUntil - now()->timestamp);
        }

        return view('auth.register', [
            'otpEnabled' => $otpEnabled,
            'verifiedPhone' => $verifiedPhone,
            'cooldown' => $cooldown,
        ]);
    }

    public function sendRegisterOtp(Request $request): JsonResponse
    {
        if (! $this->otpService->isConfigured()) {
            return response()->json([
                'ok' => false,
                'message' => 'Layanan OTP WhatsApp belum aktif.',
            ], 422);
        }

        if ($ipLimit = $this->throttle->checkIp((string) $request->ip())) {
            return response()->json([
                'ok' => false,
                'message' => $ipLimit['message'],
                'retry_after' => $ipLimit['retry_after'],
            ], 429);
        }

        $phone = Phone::normalize((string) $request->input('phone'));
        if (! $phone) {
            return response()->json([
                'ok' => false,
                'message' => 'Masukkan nomor WhatsApp yang valid (contoh: 081234567890).',
            ], 422);
        }

        if (User::where('phone', $phone)->exists()) {
            return response()->json([
                'ok' => false,
                'message' => 'Nomor WhatsApp ini sudah terdaftar pada akun lain.',
            ], 422);
        }

        $result = $this->otpService->issueForRegistration(
            $phone,
            $this->sessionHash($request),
            (string) $request->ip()
        );

        if (! $result['ok']) {
            return response()->json([
                'ok' => false,
                'message' => $result['message'],
                'retry_after' => $result['retry_after'] ?? 0,
            ], $result['status'] ?? 422);
        }

        if ($this->verifiedRegistrationOtp($request) !== $phone) {
            $request->session()->forget(self::REGISTER_OTP_SESSION_KEY);
        }

        $retryAfter = (int) ($result['retry_after'] ?? OtpThrottleService::COOLDOWN_SECONDS);
        $request->session()->put('register_otp_cooldown_until', now()->addSeconds($retryAfter)->timestamp);

        return response()->json([
            'ok' => true,
            'message' => 'Kode OTP 6 digit telah dikirim ke WhatsApp Anda. Berlaku selama 5 menit.',
            'retry_after' => $retryAfter,
            'phone' => $phone,
        ]);
    }

    public function verifyRegisterOtp(Request $request): JsonResponse
    {
        if (! $this->otpService->isConfigured()) {
            return response()->json([
                'ok' => false,
                'message' => 'Layanan OTP WhatsApp belum aktif.',
            ], 422);
        }

        $phone = Phone::normalize((string) $request->input('phone'));
        $otp = trim((string) $request->input('otp'));

        if (! $phone) {
            return response()->json([
                'ok' => false,
                'message' => 'Masukkan nomor WhatsApp yang valid terlebih dahulu.',
            ], 422);
        }

        if (! preg_match('/^\d{6}$/', $otp)) {
            return response()->json([
                'ok' => false,
                'message' => 'Kode OTP harus terdiri dari 6 digit angka.',
            ], 422);
        }

        if (User::where('phone', $phone)->exists()) {
            return response()->json([
                'ok' => false,
                'message' => 'Nomor WhatsApp ini sudah terdaftar pada akun lain.',
            ], 422);
        }

        $check = $this->otpService->verifyForRegistration($phone, $this->sessionHash($request), $otp);
        if (! $check['ok']) {
            return response()->json([
                'ok' => false,
                'message' => $check['message'],
            ], 422);
        }

        $request->session()->put(self::REGISTER_OTP_SESSION_KEY, [
            'phone' => $phone,
            'verified_at' => now()->timestamp,
            'expires_at' => now()->timestamp + self::REGISTER_OTP_VERIFIED_TTL,
        ]);

        return response()->json([
            'ok' => true,
            'message' => 'Nomor WhatsApp berhasil diverifikasi. Silakan klik Daftar untuk menyelesaikan registrasi.',
            'phone' => $phone,
        ]);
    }

    public function register(RegisterRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        if ($this->otpService->isConfigured() && $this->verifiedRegistrationOtp($request) !== $validated['phone']) {
            return back()
                ->withErrors(['otp' => 'Silakan verifikasi kode OTP WhatsApp terlebih dahulu sebelum mendaftar.'])
                ->withInput($request->except('password', 'password_confirmation', 'otp'));
        }

        $user = User::create($validated);
        $request->session()->forget([self::REGISTER_OTP_SESSION_KEY, 'register_otp_cooldown_until']);

        $this->activityLogs->record(
            'Registrasi akun peserta',
            $user,
            $user->username.' ('.$user->phone.')',
            $user->id,
            $request
        );

        return redirect()->route('login')->with('ok', 'Akun berhasil dibuat. Silakan login.');
    }

    public function login(LoginRequest $request): RedirectResponse
    {
        if (! Auth::attempt($request->validated())) {
            return back()
                ->withErrors(['username' => 'Username atau password salah.'])
                ->onlyInput('username');
        }

        $user = $request->user();
        if ($user->is_active === false) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return back()
                ->withErrors(['username' => 'Akun Anda sedang dinonaktifkan oleh panitia.'])
                ->onlyInput('username');
        }

        $request->session()->regenerate();

        $this->activityLogs->record(
            'Login ke sistem',
            $user,
            $user->username.' ('.$user->role.')',
            $user->id,
            $request
        );

        return redirect()->route($user->dashboardRoute())
            ->with('ok', 'Login berhasil. Selamat datang kembali, '.$user->name.'!');
    }

    public function logout(Request $request): RedirectResponse
    {
        $user = $request->user();
        if ($user) {
            $this->activityLogs->record(
                'Logout dari sistem',
                $user,
                $user->username.' ('.$user->role.')',
                $user->id,
                $request
            );
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')
            ->with('ok', 'Anda telah berhasil keluar dari sistem.');
    }

    private function verifiedRegistrationOtp(Request $request): ?string
    {
        $verified = $request->session()->get(self::REGISTER_OTP_SESSION_KEY);
        if (! is_array($verified)) {
            return null;
        }

        $phone = isset($verified['phone']) ? Phone::normalize((string) $verified['phone']) : null;
        $expiresAt = (int) ($verified['expires_at'] ?? 0);

        if (! $phone || now()->timestamp > $expiresAt) {
            $request->session()->forget(self::REGISTER_OTP_SESSION_KEY);

            return null;
        }

        return $phone;
    }

    private function sessionHash(Request $request): string
    {
        return hash_hmac('sha256', $request->session()->getId(), (string) config('app.key'));
    }
}
