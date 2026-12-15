<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class SettingSeeder extends Seeder
{
    public function run(): void
    {
        $settings = [
            'event_date' => now()->addDays(35)->toDateString(),
            'deadline' => now()->addDays(25)->toDateString(),
            'contacts' => implode("\n", [
                'Sekretariat HIMASI CUP — Kampus Gedung B Lt. 2',
                'Humas & Informasi Umum: Raka Pratama (0812-9000-1001)',
                'Pendaftaran & Verifikasi Berkas: Dimas Saputra (0812-9000-1003)',
                'Konfirmasi Pembayaran: Nadya Kusuma (0812-9000-1002)',
                'Email: himasicup@himasi.ac.id',
            ]),
            'whatsapp_group' => 'https://chat.whatsapp.com/HimasiCupOfficialGroup',
        ];

        foreach ($settings as $key => $value) {
            DB::table('settings')->updateOrInsert(
                ['key' => $key],
                ['value' => $value]
            );
        }
    }
}
