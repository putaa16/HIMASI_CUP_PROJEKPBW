<?php

namespace App\Models;

use App\Enums\UserRole;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;

/**
 * Model pengguna sistem (Peserta, Admin, Bendahara, Ketua Pelaksana, dan Super Admin).
 * Kolom `role` dan `is_active` sengaja tidak dimasukkan ke `$fillable` demi keamanan mass-assignment.
 */
class User extends Authenticatable
{
    protected $fillable = [
        'name',
        'email',
        'institution',
        'phone',
        'username',
        'password',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function registrations(): HasMany
    {
        return $this->hasMany(Registration::class);
    }

    public function roleEnum(): UserRole
    {
        return UserRole::tryFrom((string) $this->role) ?? UserRole::Peserta;
    }

    public function hasRole(string ...$roles): bool
    {
        return in_array((string) $this->role, $roles, true);
    }

    public function dashboardRoute(): string
    {
        return $this->roleEnum()->dashboardRoute();
    }

    /**
     * Tampilkan nomor WhatsApp tersamar untuk halaman keamanan akun, misal 62812****890.
     */
    public function maskedPhone(): ?string
    {
        if (! $this->phone) {
            return null;
        }

        $maskLength = max(0, strlen($this->phone) - 8);

        return substr($this->phone, 0, 5).str_repeat('*', $maskLength).substr($this->phone, -3);
    }
}
