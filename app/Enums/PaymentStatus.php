<?php

namespace App\Enums;

/**
 * Daftar status transaksi pembayaran lomba (sinkron dengan Midtrans).
 */
enum PaymentStatus: string
{
    case Menunggu = 'menunggu';
    case Lunas = 'lunas';
    case Gagal = 'gagal';
    case Kedaluwarsa = 'kedaluwarsa';

    public function label(): string
    {
        return match ($this) {
            self::Menunggu => 'Menunggu',
            self::Lunas => 'Lunas',
            self::Gagal => 'Gagal',
            self::Kedaluwarsa => 'Kedaluwarsa',
        };
    }

    public function isRetryable(): bool
    {
        return $this === self::Gagal || $this === self::Kedaluwarsa;
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_map(static fn (self $status): string => $status->value, self::cases());
    }
}
