<?php

namespace App\Services;

use App\Jobs\SendWhatsAppOtpJob;
use App\Models\User;
use App\Support\Otp;
use App\Support\Phone;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;

/**
 * Service pembuatan, penyimpanan hash ke Cache, pengiriman via antrean, dan verifikasi OTP WhatsApp.
 */
class WhatsAppOtpService
{
    public const PURPOSE_FORGOT = 'forgot_password_otp';

    public const PURPOSE_CHANGE = 'password_change_otp';

    public const PURPOSE_REGISTER = 'register_otp';

    public const TTL_SECONDS = 300;

    public const MAX_VERIFY_TRIES = 5;

    public function __construct(private readonly OtpThrottleService $throttle) {}

    public function isConfigured(): bool
    {
        return filled(config('himasi.fonnte_token'));
    }

    public function normalizePhone(?string $raw): ?string
    {
        return Phone::normalize($raw);
    }

    public function cacheKey(string $purpose, int $userId): string
    {
        return "{$purpose}:{$userId}";
    }

    public function registrationCacheKey(string $phone, string $sessionHash): string
    {
        return self::PURPOSE_REGISTER.":{$sessionHash}:{$phone}";
    }

    /**
     * Hasilkan OTP 6 digit, simpan hash ke Cache (TTL 5 menit), dan antrekan pengiriman via Fonnte.
     */
    public function issue(User $user, string $purpose, string $ip): array
    {
        $phone = $this->normalizePhone($user->phone);
        if (! $phone) {
            return [
                'ok' => false,
                'status' => 422,
                'message' => 'Nomor WhatsApp pada akun belum diisi atau tidak valid.',
            ];
        }

        if ($limit = $this->throttle->checkSend($phone, $user->id, $ip)) {
            return [
                'ok' => false,
                'status' => 429,
                'message' => $limit['message'],
                'retry_after' => $limit['retry_after'],
                'reason' => $limit['reason'],
            ];
        }

        $code = Otp::make();
        $expiresAt = now()->timestamp + self::TTL_SECONDS;

        Cache::put($this->cacheKey($purpose, $user->id), [
            'hash' => Hash::make($code),
            'expires_at' => $expiresAt,
            'tries' => 0,
        ], self::TTL_SECONDS);

        $this->throttle->hit($phone, $user->id, $ip);

        $label = $purpose === self::PURPOSE_CHANGE
            ? 'ganti password akun'
            : 'reset password akun';

        $message = "HIMASI-Cup: Kode OTP untuk {$label} Anda adalah *{$code}*. Berlaku 5 menit. Jangan bagikan kode ini kepada siapa pun.";

        SendWhatsAppOtpJob::dispatch($phone, $message);

        return [
            'ok' => true,
            'status' => 200,
            'retry_after' => OtpThrottleService::COOLDOWN_SECONDS,
        ];
    }

    /**
     * Hasilkan OTP 6 digit untuk registrasi akun baru, terikat ke nomor WhatsApp & sesi browser.
     */
    public function issueForRegistration(string $rawPhone, string $sessionHash, string $ip): array
    {
        $phone = $this->normalizePhone($rawPhone);
        if (! $phone) {
            return [
                'ok' => false,
                'status' => 422,
                'message' => 'Masukkan nomor WhatsApp yang valid (contoh: 081234567890).',
            ];
        }

        if ($limit = $this->throttle->checkSend($phone, null, $ip)) {
            return [
                'ok' => false,
                'status' => 429,
                'message' => $limit['message'],
                'retry_after' => $limit['retry_after'],
                'reason' => $limit['reason'],
            ];
        }

        $code = Otp::make();
        $expiresAt = now()->timestamp + self::TTL_SECONDS;

        Cache::put($this->registrationCacheKey($phone, $sessionHash), [
            'hash' => Hash::make($code),
            'expires_at' => $expiresAt,
            'tries' => 0,
        ], self::TTL_SECONDS);

        $this->throttle->hit($phone, null, $ip);

        $message = "HIMASI-Cup: Kode OTP untuk pendaftaran akun Anda adalah *{$code}*. Berlaku 5 menit. Jangan bagikan kode ini kepada siapa pun.";

        SendWhatsAppOtpJob::dispatch($phone, $message);

        return [
            'ok' => true,
            'status' => 200,
            'retry_after' => OtpThrottleService::COOLDOWN_SECONDS,
        ];
    }

    /**
     * Verifikasi OTP sekali pakai (maks. 5 percobaan, tanpa perpanjangan TTL).
     */
    public function verify(int $userId, string $purpose, string $code): array
    {
        return $this->verifyByKey($this->cacheKey($purpose, $userId), $code);
    }

    /**
     * Verifikasi OTP registrasi akun baru yang terikat pada nomor WhatsApp dan sesi browser.
     */
    public function verifyForRegistration(string $rawPhone, string $sessionHash, string $code): array
    {
        $phone = $this->normalizePhone($rawPhone);
        if (! $phone) {
            return [
                'ok' => false,
                'message' => 'Nomor WhatsApp tidak valid.',
            ];
        }

        return $this->verifyByKey($this->registrationCacheKey($phone, $sessionHash), $code);
    }

    private function verifyByKey(string $key, string $code): array
    {
        $entry = Cache::get($key);

        if (! is_array($entry) || now()->timestamp > (int) ($entry['expires_at'] ?? 0)) {
            Cache::forget($key);

            return [
                'ok' => false,
                'message' => 'Kode OTP tidak ditemukan atau sudah kedaluwarsa. Silakan minta kode baru.',
            ];
        }

        $tries = (int) ($entry['tries'] ?? 0);
        if ($tries >= self::MAX_VERIFY_TRIES) {
            Cache::forget($key);

            return [
                'ok' => false,
                'message' => 'Batas percobaan verifikasi OTP terlampaui. Silakan minta kode OTP baru.',
            ];
        }

        if (Hash::check(trim($code), (string) ($entry['hash'] ?? ''))) {
            Cache::forget($key);

            return ['ok' => true];
        }

        $tries++;
        if ($tries >= self::MAX_VERIFY_TRIES) {
            Cache::forget($key);

            return [
                'ok' => false,
                'message' => 'Kode OTP salah dan batas 5 kali percobaan telah tercapai. Silakan minta kode OTP baru.',
            ];
        }

        $remainingTtl = max(1, (int) $entry['expires_at'] - now()->timestamp);
        Cache::put($key, [
            'hash' => $entry['hash'],
            'expires_at' => $entry['expires_at'],
            'tries' => $tries,
        ], $remainingTtl);

        return [
            'ok' => false,
            'message' => 'Kode OTP tidak sesuai. Sisa percobaan: '.(self::MAX_VERIFY_TRIES - $tries).'.',
        ];
    }
}
