<?php

namespace App\Support;

/**
 * Helper aturan kelayakan pendaftaran cabang lomba (status aktif, jadwal, dan kuota).
 */
class Aturan
{
    /**
     * Periksa apakah pendaftaran ditolak.
     * Mengembalikan `null` jika peserta boleh mendaftar, atau pesan alasan jika ditolak.
     */
    public static function tolak(
        bool $aktif,
        ?string $batas,
        string $hariIni,
        ?int $kuota,
        int $terisi,
        ?string $mulai = null,
    ): ?string {
        if (! $aktif) {
            return 'Lomba ini tidak dibuka.';
        }

        if ($mulai && $hariIni < $mulai) {
            return 'Pendaftaran belum dibuka.';
        }

        if ($batas && $hariIni > $batas) {
            return 'Pendaftaran sudah ditutup.';
        }

        if ($kuota !== null && $terisi >= $kuota) {
            return 'Kuota sudah penuh.';
        }

        return null;
    }
}
