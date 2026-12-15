<?php
namespace App\Support;

class Otp
{
    public const TTL = 300, COOLDOWN = 60, MAX_TRIES = 5;

    public static function make(): string { return str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT); }

    public static function canSend(?int $sentAt, int $now): bool { return $sentAt === null || $now - $sentAt >= self::COOLDOWN; }

    public static function valid(string $code, string $hash, int $expires, int $tries, int $now): bool
    {
        return $now <= $expires && $tries < self::MAX_TRIES && password_verify($code, $hash);
    }
}
