<?php

namespace Database\Seeders;

use App\Models\PasswordResetRequest;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ActivityAndResetSeeder extends Seeder
{
    public function run(): void
    {
        $superAdmin = User::where('role', 'super_admin')->first();
        $admin = User::where('username', 'admin_lomba')->first();
        $bendahara = User::where('username', 'bendahara_himasi')->first();
        $ketua = User::where('username', 'ketua_himasi')->first();

        if (DB::table('activity_logs')->count() === 0) {
            $logs = [
                [
                    'user_id' => $superAdmin?->id,
                    'action' => 'Memperbarui pengaturan acara',
                    'description' => 'Menetapkan tanggal acara, batas pendaftaran, kontak panitia, dan tautan grup WhatsApp.',
                    'created_at' => now()->subDays(5),
                    'updated_at' => now()->subDays(5),
                ],
                [
                    'user_id' => $admin?->id,
                    'action' => 'Memverifikasi berkas pendaftaran',
                    'description' => 'Menyetujui berkas KTM tim SI United FC (Futsal).',
                    'created_at' => now()->subDays(4),
                    'updated_at' => now()->subDays(4),
                ],
                [
                    'user_id' => $bendahara?->id,
                    'action' => 'Merekap pembayaran peserta',
                    'description' => 'Konfirmasi pembayaran lunas untuk HIMASI Esport dan Byte Breakers.',
                    'created_at' => now()->subDays(3),
                    'updated_at' => now()->subDays(3),
                ],
                [
                    'user_id' => $admin?->id,
                    'action' => 'Menolak berkas pendaftaran',
                    'description' => 'Menolak berkas tim Algo Legends karena foto KTM anggota ke-4 buram.',
                    'created_at' => now()->subDays(2),
                    'updated_at' => now()->subDays(2),
                ],
                [
                    'user_id' => $ketua?->id,
                    'action' => 'Meninjau rekap pendaftaran',
                    'description' => 'Memeriksa perkembangan kuota seluruh cabang lomba HIMASI CUP.',
                    'created_at' => now()->subDay(),
                    'updated_at' => now()->subDay(),
                ],
                [
                    'user_id' => $admin?->id,
                    'action' => 'Memverifikasi berkas pendaftaran',
                    'description' => 'Menyetujui berkas karya desain milik Citra Kirana.',
                    'created_at' => now()->subHours(6),
                    'updated_at' => now()->subHours(6),
                ],
                [
                    'user_id' => $bendahara?->id,
                    'action' => 'Memeriksa status pembayaran',
                    'description' => 'Memantau tagihan peserta yang kedaluwarsa dan menunggu konfirmasi.',
                    'created_at' => now()->subHours(2),
                    'updated_at' => now()->subHours(2),
                ],
            ];

            DB::table('activity_logs')->insert($logs);
        }

        // Contoh permohonan reset password (pending, approved, completed)
        $resetSamples = [
            [
                'username' => 'ilham_maulana',
                'session_hash' => hash('sha256', 'seed-reset-pending-ilham'),
                'status' => 'pending',
                'reviewed_by' => null,
                'reviewed_at' => null,
                'expires_at' => null,
                'completed_at' => null,
            ],
            [
                'username' => 'siti_aisyah',
                'session_hash' => hash('sha256', 'seed-reset-approved-siti'),
                'status' => 'approved',
                'reviewed_by' => $superAdmin?->id,
                'reviewed_at' => now()->subHour(),
                'expires_at' => now()->addHours(5),
                'completed_at' => null,
            ],
            [
                'username' => 'budi_santoso',
                'session_hash' => hash('sha256', 'seed-reset-completed-budi'),
                'status' => 'completed',
                'reviewed_by' => $superAdmin?->id,
                'reviewed_at' => now()->subDays(2),
                'expires_at' => now()->subDays(2)->addHours(6),
                'completed_at' => now()->subDays(2)->addMinutes(20),
            ],
        ];

        foreach ($resetSamples as $sample) {
            $user = User::where('username', $sample['username'])->first();
            if (! $user) {
                continue;
            }

            PasswordResetRequest::updateOrCreate(
                [
                    'user_id' => $user->id,
                    'session_hash' => $sample['session_hash'],
                ],
                [
                    'status' => $sample['status'],
                    'reviewed_by' => $sample['reviewed_by'],
                    'reviewed_at' => $sample['reviewed_at'],
                    'expires_at' => $sample['expires_at'],
                    'completed_at' => $sample['completed_at'],
                ]
            );
        }
    }
}
