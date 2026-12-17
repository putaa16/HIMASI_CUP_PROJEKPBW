<?php

namespace App\Models;

use App\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Model transaksi pembayaran Midtrans untuk pendaftaran lomba (tabel `payments`).
 */
class Payment extends Model
{
    protected $fillable = [
        'registration_id',
        'order_id',
        'amount',
        'status',
        'paid_at',
        'expires_at',
        'snap_token',
        'snap_url',
        'transaction_id',
        'payment_type',
        'gateway_payload',
    ];

    protected function casts(): array
    {
        return [
            'paid_at' => 'datetime',
            'expires_at' => 'datetime',
            'gateway_payload' => 'array',
        ];
    }

    public function registration(): BelongsTo
    {
        return $this->belongsTo(Registration::class);
    }

    public function isPaid(): bool
    {
        return $this->status === PaymentStatus::Lunas->value;
    }

    public function isPending(): bool
    {
        return $this->status === PaymentStatus::Menunggu->value;
    }

    public function isRetryable(): bool
    {
        return in_array($this->status, [
            PaymentStatus::Gagal->value,
            PaymentStatus::Kedaluwarsa->value,
        ], true);
    }

    public function isPastDue(): bool
    {
        return $this->isPending()
            && $this->expires_at !== null
            && now()->greaterThan($this->expires_at);
    }

    /**
     * Tandai tagihan sebagai kedaluwarsa jika masih berstatus menunggu dan sudah melewati `expires_at`.
     */
    public function markExpiredIfPastDue(): bool
    {
        if (! $this->isPastDue()) {
            return false;
        }

        $this->update(['status' => PaymentStatus::Kedaluwarsa->value]);
        $this->refresh();

        return true;
    }
}
