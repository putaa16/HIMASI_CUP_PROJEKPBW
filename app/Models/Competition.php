<?php
namespace App\Models;
use App\Support\Aturan;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Competition extends Model
{
    protected $guarded = [];
    protected function casts(): array
    {
        return [
            'active' => 'boolean',
            'needs_artwork' => 'boolean',
            'registration_start' => 'date',
            'registration_end' => 'date',
        ];
    }

    public function registrations() { return $this->hasMany(Registration::class); }

    public static function setting(string $key): ?string { return DB::table('settings')->where('key', $key)->value('value'); }

    public function whatsappGroupUrl(): ?string
    {
        return $this->whatsapp_group_link ?: self::setting('whatsapp_group');
    }

    public function alasanTutup(): ?string
    {
        $terisi = $this->registrations()
            ->whereHas('payments', function ($q) {
                $q->where('status', 'lunas')
                  ->orWhere(function ($waiting) {
                      $waiting->where('status', 'menunggu')
                              ->where(fn ($w) => $w->whereNull('expires_at')->orWhere('expires_at', '>', now()));
                  });
            })
            ->count();

        $mulai = $this->registration_start?->toDateString();
        $batas = $this->registration_end?->toDateString() ?: self::setting('deadline');

        return Aturan::tolak(
            $this->active,
            $batas,
            now('Asia/Jakarta')->toDateString(),
            $this->quota,
            $terisi,
            $mulai
        );
    }
}
