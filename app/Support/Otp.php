<?php

namespace App\Support;

/**
 * Helper pembuatan dan validasi kode OTP 6 digit.
 */
class Otp
{
    public const TTL = 300;

    public const COOLDOWN = 60;

    public const MAX_TRIES = 5;

    /**
     * Hasilkan kode OTP acak 6 digit angka (dengan leading zero jika perlu).
     */
    public static function make(): string
    {
        return str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    }

    /**
     * Cek apakah cooldown pengiriman OTP sudah berakhir.
     */
    public static function canSend(?int $sentAt, int $now): bool
    {
        return $sentAt === null || ($now - $sentAt) >= self::COOLDOWN;
    }

    /**
     * Cek apakah kode OTP cocok dengan hash, belum kedaluwarsa, dan belum melebihi batas percobaan.
     */
    public static function valid(string $code, string $hash, int $expires, int $tries, int $now): bool
    {
        return $now <= $expires
            && $tries < self::MAX_TRIES
            && password_verify($code, $hash);
    }
}
