<?php

namespace Database\Seeders;

use App\Models\Competition;
use App\Models\Payment;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

class RegistrationSeeder extends Seeder
{
    public function run(): void
    {
        // Minimal valid 1x1 PNG sebagai berkas contoh agar fitur unduh KTM & karya berjalan
        $dummyPng = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=');

        $users = User::where('role', 'peserta')->get()->keyBy('username');
        $verifier = User::where('username', 'admin_lomba')->first();
        $competitions = Competition::all()->keyBy('slug');

        $entries = [
            // Futsal (2 tim, masing-masing 10 anggota)
            [
                'username' => 'budi_santoso',
                'slug' => 'futsal',
                'team_name' => 'SI United FC',
                'file_status' => 'disetujui',
                'note' => null,
                'payment_status' => 'lunas',
                'payment_type' => 'qris',
                'paid_days_ago' => 4,
                'members' => [
                    'Budi Santoso', 'Agus Setiawan', 'Hendra Gunawan', 'Rizky Febrian', 'Taufik Hidayat',
                    'Yoga Pratama', 'Dedi Kurniawan', 'Wahyu Hidayat', 'Farhan Hakim', 'Galih Ramadhan',
                ],
            ],
            [
                'username' => 'andi_wijaya',
                'slug' => 'futsal',
                'team_name' => 'Garuda Sistem FC',
                'file_status' => 'menunggu',
                'note' => null,
                'payment_status' => 'lunas',
                'payment_type' => 'bank_transfer',
                'paid_days_ago' => 2,
                'members' => [
                    'Andi Wijaya', 'Bayu Saputra', 'Candra Wibowo', 'Eko Prasetyo', 'Ferry Irawan',
                    'Gilang Permana', 'Haris Munandar', 'Irfan Bachdim', 'Joko Susilo', 'Kevin Sanjaya',
                ],
            ],

            // Mobile Legends (3 tim, masing-masing 6 anggota)
            [
                'username' => 'fajar_nugroho',
                'slug' => 'mobile-legends',
                'team_name' => 'HIMASI Esport',
                'file_status' => 'disetujui',
                'note' => null,
                'payment_status' => 'lunas',
                'payment_type' => 'gopay',
                'paid_days_ago' => 5,
                'members' => [
                    'Fajar Nugroho', 'Rama Aditya', 'Zaki Alfarizi', 'Naufal Azhar', 'Rafi Akbar', 'Alvin Kurnia',
                ],
            ],
            [
                'username' => 'reza_ramadhan',
                'slug' => 'mobile-legends',
                'team_name' => 'Byte Breakers',
                'file_status' => 'disetujui',
                'note' => null,
                'payment_status' => 'lunas',
                'payment_type' => 'qris',
                'paid_days_ago' => 3,
                'members' => [
                    'Reza Ramadhan', 'Daffa Pratama', 'Iqbal Fauzan', 'Rian Ardianto', 'Surya Mahendra', 'Tegar Wibisono',
                ],
            ],
            [
                'username' => 'ilham_maulana',
                'slug' => 'mobile-legends',
                'team_name' => 'Algo Legends',
                'file_status' => 'ditolak',
                'note' => 'Foto KTM anggota ke-4 buram dan tidak terbaca. Mohon unggah ulang yang lebih jelas.',
                'payment_status' => 'menunggu',
                'payment_type' => null,
                'paid_days_ago' => null,
                'members' => [
                    'Ilham Maulana', 'Bima Sakti', 'Danu Erlangga', 'Fikri Haikal', 'Haikal Firdaus', 'Luthfi Hakim',
                ],
            ],

            // Badminton Ganda (2 tim, masing-masing 2 anggota)
            [
                'username' => 'bagas_permana',
                'slug' => 'badminton-ganda',
                'team_name' => 'Smashers SI',
                'file_status' => 'disetujui',
                'note' => null,
                'payment_status' => 'lunas',
                'payment_type' => 'shopeepay',
                'paid_days_ago' => 4,
                'members' => ['Bagas Permana', 'Arif Budiman'],
            ],
            [
                'username' => 'siti_aisyah',
                'slug' => 'badminton-ganda',
                'team_name' => 'Shuttle Force',
                'file_status' => 'menunggu',
                'note' => null,
                'payment_status' => 'menunggu',
                'payment_type' => null,
                'paid_days_ago' => null,
                'members' => ['Siti Aisyah', 'Rina Oktaviani'],
            ],

            // Badminton Tunggal (2 peserta tunggal)
            [
                'username' => 'dewi_lestari',
                'slug' => 'badminton-tunggal',
                'team_name' => null,
                'file_status' => 'disetujui',
                'note' => null,
                'payment_status' => 'lunas',
                'payment_type' => 'qris',
                'paid_days_ago' => 3,
                'members' => ['Dewi Lestari'],
            ],
            [
                'username' => 'budi_santoso',
                'slug' => 'badminton-tunggal',
                'team_name' => null,
                'file_status' => 'menunggu',
                'note' => null,
                'payment_status' => 'kedaluwarsa',
                'payment_type' => 'bank_transfer',
                'paid_days_ago' => null,
                'members' => ['Budi Santoso'],
            ],

            // Catur (2 peserta tunggal)
            [
                'username' => 'putri_maharani',
                'slug' => 'catur',
                'team_name' => null,
                'file_status' => 'disetujui',
                'note' => null,
                'payment_status' => 'lunas',
                'payment_type' => 'gopay',
                'paid_days_ago' => 6,
                'members' => ['Putri Maharani'],
            ],
            [
                'username' => 'aulia_rahma',
                'slug' => 'catur',
                'team_name' => null,
                'file_status' => 'disetujui',
                'note' => null,
                'payment_status' => 'lunas',
                'payment_type' => 'qris',
                'paid_days_ago' => 1,
                'members' => ['Aulia Rahma'],
            ],

            // Desain (3 peserta tunggal dengan karya)
            [
                'username' => 'citra_kirana',
                'slug' => 'desain',
                'team_name' => null,
                'file_status' => 'disetujui',
                'note' => null,
                'payment_status' => 'lunas',
                'payment_type' => 'qris',
                'paid_days_ago' => 2,
                'members' => ['Citra Kirana'],
            ],
            [
                'username' => 'nabila_safitri',
                'slug' => 'desain',
                'team_name' => null,
                'file_status' => 'menunggu',
                'note' => null,
                'payment_status' => 'menunggu',
                'payment_type' => null,
                'paid_days_ago' => null,
                'members' => ['Nabila Safitri'],
            ],
            [
                'username' => 'dewi_lestari',
                'slug' => 'desain',
                'team_name' => null,
                'file_status' => 'ditolak',
                'note' => 'Resolusi poster terlalu kecil dan belum mencantumkan logo HIMASI CUP.',
                'payment_status' => 'gagal',
                'payment_type' => 'gopay',
                'paid_days_ago' => null,
                'members' => ['Dewi Lestari'],
            ],
        ];

        $sequence = 1;
        foreach ($entries as $entry) {
            $user = $users->get($entry['username']);
            $comp = $competitions->get($entry['slug']);
            if (! $user || ! $comp) {
                continue;
            }

            $artworkPath = null;
            if ($comp->needs_artwork) {
                $artworkPath = sprintf('karya/seed-%s-%s.png', $comp->slug, $user->username);
                if (! Storage::disk('local')->exists($artworkPath)) {
                    Storage::disk('local')->put($artworkPath, $dummyPng);
                }
            }

            $isReviewed = in_array($entry['file_status'], ['disetujui', 'ditolak'], true);
            $registration = Registration::updateOrCreate(
                [
                    'user_id' => $user->id,
                    'competition_id' => $comp->id,
                ],
                [
                    'team_name' => $entry['team_name'],
                    'artwork_path' => $artworkPath,
                    'file_status' => $entry['file_status'],
                    'note' => $entry['note'],
                    'verified_by' => $isReviewed ? $verifier?->id : null,
                    'verified_at' => $isReviewed ? now()->subDays(2) : null,
                ]
            );

            // Isi anggota jika belum ada
            if ($registration->members()->count() === 0) {
                foreach ($entry['members'] as $idx => $memberName) {
                    $ktmPath = sprintf('ktm/seed-reg%d-m%d.png', $registration->id, $idx + 1);
                    if (! Storage::disk('local')->exists($ktmPath)) {
                        Storage::disk('local')->put($ktmPath, $dummyPng);
                    }
                    $registration->members()->create([
                        'name' => $memberName,
                        'ktm_path' => $ktmPath,
                    ]);
                }
            }

            $orderId = sprintf('HC-20261214000000-%05d', $sequence++);
            $status = $entry['payment_status'];
            $paidAt = $status === 'lunas' ? now()->subDays($entry['paid_days_ago'] ?? 1) : null;
            $expiresAt = match ($status) {
                'lunas' => $paidAt->copy()->addHours(24),
                'menunggu' => now()->addHours(18),
                default => now()->subHours(6),
            };

            Payment::updateOrCreate(
                ['registration_id' => $registration->id],
                [
                    'order_id' => $orderId,
                    'amount' => $comp->fee,
                    'status' => $status,
                    'paid_at' => $paidAt,
                    'expires_at' => $expiresAt,
                    'transaction_id' => $status === 'lunas' ? 'TXN-'.strtoupper(substr(md5($orderId), 0, 12)) : null,
                    'payment_type' => $entry['payment_type'],
                ]
            );
        }
    }
}
