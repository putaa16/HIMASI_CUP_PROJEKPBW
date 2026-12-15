<?php
namespace App\Support;

class Aturan
{
    /** null berarti boleh daftar, selain itu berisi alasan ditolak */
    public static function tolak(bool $aktif, ?string $batas, string $hariIni, ?int $kuota, int $terisi, ?string $mulai = null): ?string
    {
        if (!$aktif) return 'Lomba ini tidak dibuka.';
        if ($mulai && $hariIni < $mulai) return 'Pendaftaran belum dibuka.';
        if ($batas && $hariIni > $batas) return 'Pendaftaran sudah ditutup.';
        if ($kuota !== null && $terisi >= $kuota) return 'Kuota sudah penuh.';
        return null;
    }
}
