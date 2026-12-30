<?php

namespace App\Models;

use App\Enums\FileVerificationStatus;
use App\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

/**
 * Model pendaftaran lomba milik peserta/tim (tabel `registrations`).
 */
class Registration extends Model
{
    protected $fillable = [
        'registration_code',
        'user_id',
        'competition_id',
        'team_name',
        'artwork_path',
        'file_status',
        'note',
        'verified_by',
        'verified_at',
    ];

    protected function casts(): array
    {
        return [
            'verified_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Registration $registration): void {
            if (! $registration->registration_code) {
                $registration->registration_code = 'HCUP-'.now()->format('Y').'-'.strtoupper(Str::random(6));
            }
        });
    }

    public function competition(): BelongsTo
    {
        return $this->belongsTo(Competition::class)->withTrashed();
    }

    public function members(): HasMany
    {
        return $this->hasMany(Member::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    /**
     * Transaksi pembayaran paling akhir yang dibuat untuk pendaftaran ini.
     */
    public function payment(): HasOne
    {
        return $this->hasOne(Payment::class)->latestOfMany();
    }

    /**
     * Transaksi pembayaran berstatus lunas (jika sudah dibayar).
     */
    public function paidPayment(): HasOne
    {
        return $this->hasOne(Payment::class)->where('status', PaymentStatus::Lunas->value);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    /**
     * Scope pendaftaran yang sedang mengisi slot kuota lomba
     * (pembayaran sudah lunas ATAU sedang menunggu dan belum melewati batas waktu).
     */
    public function scopeOccupyingQuota(Builder $query): Builder
    {
        return $query->whereHas('payments', function (Builder $paymentQuery): void {
            $paymentQuery->where('status', PaymentStatus::Lunas->value)
                ->orWhere(function (Builder $waitingQuery): void {
                    $waitingQuery->where('status', PaymentStatus::Menunggu->value)
                        ->where(function (Builder $expiryQuery): void {
                            $expiryQuery->whereNull('expires_at')
                                ->orWhere('expires_at', '>', now());
                        });
                });
        });
    }

    /**
     * Pembayaran utama yang ditampilkan di UI (prioritaskan pembayaran lunas, lalu transaksi terbaru).
     */
    public function activePayment(): ?Payment
    {
        return $this->paidPayment ?: $this->payment;
    }

    /**
     * Status pembayaran efektif untuk ditampilkan pada badge.
     */
    public function latestPaymentStatus(): string
    {
        return $this->activePayment()?->status ?? PaymentStatus::Menunggu->value;
    }

    public function isFileApproved(): bool
    {
        return $this->file_status === FileVerificationStatus::Disetujui->value;
    }

    public function isFileRejected(): bool
    {
        return $this->file_status === FileVerificationStatus::Ditolak->value;
    }
}
