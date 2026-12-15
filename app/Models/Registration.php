<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Registration extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'verified_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Registration $registration) {
            if (!$registration->registration_code) {
                $registration->registration_code = 'HCUP-' . now()->format('Y') . '-' . strtoupper(Str::random(6));
            }
        });
    }

    public function competition() { return $this->belongsTo(Competition::class); }
    public function members() { return $this->hasMany(Member::class); }
    public function payments() { return $this->hasMany(Payment::class); }
    public function payment() { return $this->hasOne(Payment::class)->latestOfMany(); }
    public function paidPayment() { return $this->hasOne(Payment::class)->where('status', 'lunas'); }
    public function user() { return $this->belongsTo(User::class); }
    public function verifier() { return $this->belongsTo(User::class, 'verified_by'); }
}
