<?php

namespace App\Enums;

/**
 * Daftar peran pengguna resmi pada sistem HIMASI-Cup beserta rute dashboard bawaannya.
 */
enum UserRole: string
{
    case Peserta = 'peserta';
    case Admin = 'admin';
    case Bendahara = 'bendahara';
    case Ketua = 'ketua';
    case SuperAdmin = 'super_admin';

    public function label(): string
    {
        return match ($this) {
            self::Peserta => 'Peserta',
            self::Admin => 'Admin',
            self::Bendahara => 'Bendahara',
            self::Ketua => 'Ketua Pelaksana',
            self::SuperAdmin => 'Super Admin',
        };
    }

    public function dashboardRoute(): string
    {
        return match ($this) {
            self::Admin => 'dashboard.admin',
            self::Bendahara => 'dashboard.bendahara',
            self::Ketua => 'dashboard.ketua',
            self::SuperAdmin => 'dashboard.superadmin',
            self::Peserta => 'riwayat',
        };
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_map(static fn (self $role): string => $role->value, self::cases());
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        $result = [];
        foreach (self::cases() as $role) {
            $result[$role->value] = $role->label();
        }

        return $result;
    }
}
