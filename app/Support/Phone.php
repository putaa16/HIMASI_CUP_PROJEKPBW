<?php
namespace App\Support;

class Phone
{
    /** 0812..., +62 812..., 812... menjadi 62812... ; null jika tidak valid */
    public static function normalize(?string $raw): ?string
    {
        $n = preg_replace('/\D/', '', (string) $raw);
        if (str_starts_with($n, '0')) $n = '62'.substr($n, 1);
        elseif (str_starts_with($n, '8')) $n = '62'.$n;
        return preg_match('/^628\d{7,12}$/', $n) ? $n : null;
    }
}
