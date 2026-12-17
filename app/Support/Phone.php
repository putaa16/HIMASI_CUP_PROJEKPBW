<?php

namespace App\Support;

/**
 * Helper normalisasi nomor WhatsApp Indonesia ke format internasional `628...`.
 */
class Phone
{
    /**
     * Ubah format nomor seperti `0812-...`, `+62 812...`, atau `812...` menjadi `62812...`.
     * Mengembalikan `null` jika nomor tidak valid.
     */
    public static function normalize(?string $raw): ?string
    {
        $digits = preg_replace('/\D/', '', (string) $raw);

        if (str_starts_with($digits, '0')) {
            $digits = '62'.substr($digits, 1);
        } elseif (str_starts_with($digits, '8')) {
            $digits = '62'.$digits;
        }

        return preg_match('/^628\d{7,12}$/', $digits) ? $digits : null;
    }
}
