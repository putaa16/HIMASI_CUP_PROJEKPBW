<?php

namespace App\Services;

use Illuminate\Support\Facades\RateLimiter;

/**
 * Service pembatasan frekuensi permintaan OTP (cooldown 60 detik, limit per jam, per hari, dan per IP).
 */
class OtpThrottleService
{
    public const COOLDOWN_SECONDS = 60;

    public const MAX_PER_HOUR_USER = 5;

    public const MAX_PER_DAY_PHONE = 10;

    public const MAX_PER_MINUTE_IP = 15;

    public function checkIp(string $ip): ?array
    {
        $ipKey = $this->ipKey($ip);
        if (RateLimiter::tooManyAttempts($ipKey, self::MAX_PER_MINUTE_IP)) {
            $seconds = max(1, RateLimiter::availableIn($ipKey));

            return [
                'reason' => 'ip',
                'retry_after' => $seconds,
                'message' => "Terlalu banyak permintaan OTP dari perangkat Anda. Coba lagi dalam {$seconds} detik.",
            ];
        }

        return null;
    }

    public function checkSend(string $phoneOrKey, ?int $userId, string $ip): ?array
    {
        if ($ipLimit = $this->checkIp($ip)) {
            return $ipLimit;
        }

        $cooldownKey = $this->cooldownKey($phoneOrKey);
        if (RateLimiter::tooManyAttempts($cooldownKey, 1)) {
            $seconds = max(1, RateLimiter::availableIn($cooldownKey));

            return [
                'reason' => 'cooldown',
                'retry_after' => $seconds,
                'message' => "Tunggu {$seconds} detik sebelum meminta kode OTP baru.",
            ];
        }

        if ($userId !== null) {
            $hourKey = $this->hourKey($userId);
            if (RateLimiter::tooManyAttempts($hourKey, self::MAX_PER_HOUR_USER)) {
                $seconds = max(1, RateLimiter::availableIn($hourKey));
                $minutes = (int) ceil($seconds / 60);

                return [
                    'reason' => 'hour',
                    'retry_after' => $seconds,
                    'message' => "Batas maksimal 5 permintaan OTP per jam telah tercapai. Coba lagi dalam {$minutes} menit.",
                ];
            }
        }

        $dayKey = $this->dayKey($phoneOrKey);
        if (RateLimiter::tooManyAttempts($dayKey, self::MAX_PER_DAY_PHONE)) {
            $seconds = max(1, RateLimiter::availableIn($dayKey));

            return [
                'reason' => 'day',
                'retry_after' => $seconds,
                'message' => 'Batas maksimal 10 permintaan OTP per hari untuk nomor ini telah tercapai.',
            ];
        }

        return null;
    }

    public function hit(string $phoneOrKey, ?int $userId, string $ip): void
    {
        RateLimiter::hit($this->ipKey($ip), 60);
        RateLimiter::hit($this->cooldownKey($phoneOrKey), self::COOLDOWN_SECONDS);
        if ($userId !== null) {
            RateLimiter::hit($this->hourKey($userId), 3600);
        }
        RateLimiter::hit($this->dayKey($phoneOrKey), 86400);
    }

    public function cooldownRemaining(string $phoneOrKey): int
    {
        $key = $this->cooldownKey($phoneOrKey);

        return RateLimiter::tooManyAttempts($key, 1) ? max(1, RateLimiter::availableIn($key)) : 0;
    }

    private function ipKey(string $ip): string
    {
        return 'otp:ip:'.$ip;
    }

    private function cooldownKey(string $phoneOrKey): string
    {
        return 'otp:cooldown:'.$phoneOrKey;
    }

    private function hourKey(int $userId): string
    {
        return 'otp:hour:user:'.$userId;
    }

    private function dayKey(string $phoneOrKey): string
    {
        return 'otp:day:phone:'.$phoneOrKey;
    }
}
