<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use App\Support\Phone;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        // Super Admin utama dari .env
        $password = config('himasi.admin_password');
        $phone = Phone::normalize(config('himasi.admin_phone'));
        if (! $password || ! $phone) {
            throw new \RuntimeException('Isi ADMIN_PASSWORD dan ADMIN_PHONE di .env');
        }

        $superAdmin = User::firstOrNew(['username' => config('himasi.admin_username')]);
        $superAdmin->fill([
            'name' => 'Super Admin',
            'phone' => $phone,
            'password' => $password,
        ]);
        $superAdmin->role = UserRole::SuperAdmin->value;
        $superAdmin->save();

        // Akun pengelola (Ketua Pelaksana, Bendahara, Admin)
        $staff = [
            ['Raka Pratama', '081290001001', 'ketua_himasi', 'Ketua1234', UserRole::Ketua->value],
            ['Nadya Kusuma', '081290001002', 'bendahara_himasi', 'Bendahara123', UserRole::Bendahara->value],
            ['Dimas Saputra', '081290001003', 'admin_lomba', 'AdminLomba123', UserRole::Admin->value],
        ];

        foreach ($staff as [$name, $rawPhone, $username, $staffPassword, $role]) {
            $user = User::firstOrNew(['username' => $username]);
            $user->fill([
                'name' => $name,
                'phone' => Phone::normalize($rawPhone),
                'password' => $staffPassword,
            ]);
            $user->role = $role;
            $user->save();
        }

        // Akun peserta contoh
        $participants = [
            ['Budi Santoso', '081310002001', 'budi_santoso'],
            ['Siti Aisyah', '081310002002', 'siti_aisyah'],
            ['Andi Wijaya', '081310002003', 'andi_wijaya'],
            ['Dewi Lestari', '081310002004', 'dewi_lestari'],
            ['Fajar Nugroho', '081310002005', 'fajar_nugroho'],
            ['Putri Maharani', '081310002006', 'putri_maharani'],
            ['Reza Ramadhan', '081310002007', 'reza_ramadhan'],
            ['Citra Kirana', '081310002008', 'citra_kirana'],
            ['Bagas Permana', '081310002009', 'bagas_permana'],
            ['Aulia Rahma', '081310002010', 'aulia_rahma'],
            ['Ilham Maulana', '081310002011', 'ilham_maulana'],
            ['Nabila Safitri', '081310002012', 'nabila_safitri'],
        ];

        foreach ($participants as [$name, $rawPhone, $username]) {
            $user = User::firstOrNew(['username' => $username]);
            $user->fill([
                'name' => $name,
                'phone' => Phone::normalize($rawPhone),
                'password' => 'Peserta123',
            ]);
            $user->role = UserRole::Peserta->value;
            $user->save();
        }
    }
}
