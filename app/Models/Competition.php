<?php

namespace App\Models;

use App\Support\Aturan;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Model cabang perlombaan HIMASI-Cup (tabel `competitions`).
 */
class Competition extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'name',
        'slug',
        'description',
        'rules',
        'min_members',
        'max_members',
        'fee',
        'quota',
        'whatsapp_group_link',
        'registration_start',
        'registration_end',
        'needs_artwork',
        'active',
    ];

    protected function casts(): array
    {
        return [
            'active' => 'boolean',
            'needs_artwork' => 'boolean',
            'registration_start' => 'date',
            'registration_end' => 'date',
        ];
    }

    public function registrations(): HasMany
    {
        return $this->hasMany(Registration::class);
    }

    public function scopeWithOccupiedQuotaCount(Builder $query): Builder
    {
        return $query->withCount([
            'registrations as occupied_quota_count' => fn (Builder $registrations) => $registrations->occupyingQuota(),
        ]);
    }

    /**
     * Shortcut kompatibel untuk membaca pengaturan global acara (mendelegasikan ke Model Setting).
     */
    public static function setting(string $key): ?string
    {
        return Setting::getValue($key);
    }

    /**
     * Tautan grup WhatsApp khusus cabang lomba ini, atau jatuh ke tautan global acara.
     */
    public function whatsappGroupUrl(): ?string
    {
        return $this->whatsapp_group_link ?: Setting::getValue('whatsapp_group');
    }

    /**
     * Periksa apakah cabang lomba ini boleh didaftari saat ini.
     * Mengembalikan `null` jika terbuka, atau string alasan penolakan jika ditutup.
     */
    public function alasanTutup(): ?string
    {
        $terisi = $this->registrations()
            ->occupyingQuota()
            ->count();

        $tanggalMulai = Setting::getValue('registration_open');
        $tanggalBatas = Setting::getValue('deadline');

        return Aturan::tolak(
            (bool) $this->active,
            $tanggalBatas,
            now('Asia/Jakarta')->toDateString(),
            $this->quota,
            $terisi,
            $tanggalMulai
        );
    }
}
