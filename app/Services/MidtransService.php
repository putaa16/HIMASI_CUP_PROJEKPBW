<?php

namespace App\Services;

use App\Enums\PaymentStatus;
use App\Models\Payment;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Service integrasi pembayaran Midtrans (Snap API, verifikasi signature webhook, dan sinkronisasi status).
 */
class MidtransService
{
    public function __construct(private readonly ActivityLogService $activityLogs) {}

    public function createFreshPayment(Registration $registration): Payment
    {
        return Payment::create([
            'registration_id' => $registration->id,
            'order_id' => 'HC-'.now()->format('YmdHis').'-'.str_pad((string) $registration->id, 5, '0', STR_PAD_LEFT).'-'.strtoupper(Str::random(4)),
            'amount' => $registration->competition->fee,
            'status' => PaymentStatus::Menunggu->value,
            'expires_at' => now()->addHours(24),
        ]);
    }

    /**
     * Buat atau kembalikan Snap transaction token & redirect URL (timeout 15d + try-catch).
     *
     * @return array{ok: bool, status: int, token?: string, redirect_url?: string, order_id?: string, message?: string, unconfigured?: bool}
     */
    public function createSnapTransaction(Registration $registration, Payment $payment, User $customer): array
    {
        if ($payment->snap_token && $payment->snap_url) {
            return [
                'ok' => true,
                'status' => 200,
                'token' => $payment->snap_token,
                'redirect_url' => $payment->snap_url,
                'order_id' => $payment->order_id,
            ];
        }

        $serverKey = config('himasi.midtrans_server_key');
        if (! $serverKey) {
            return [
                'ok' => false,
                'unconfigured' => true,
                'status' => 422,
                'order_id' => $payment->order_id,
                'message' => 'Tagihan siap dibayar ('.$payment->order_id.'). Layanan pembayaran daring sedang disiapkan oleh panitia.',
            ];
        }

        try {
            $response = Http::timeout(15)
                ->withBasicAuth($serverKey, '')
                ->post(config('himasi.midtrans_snap_url'), [
                    'transaction_details' => [
                        'order_id' => $payment->order_id,
                        'gross_amount' => (int) $payment->amount,
                    ],
                    'customer_details' => array_filter([
                        'first_name' => $customer->name,
                        'email' => $customer->email,
                        'phone' => $customer->phone,
                    ], static fn ($value): bool => filled($value)),
                    'item_details' => [[
                        'id' => (string) $registration->competition_id,
                        'price' => (int) $payment->amount,
                        'quantity' => 1,
                        'name' => $registration->competition->name,
                    ]],
                    'callbacks' => [
                        'finish' => route('peserta.tagihan', $registration),
                    ],
                ]);

            if ($response->successful() && $response->json('token')) {
                $payment->update([
                    'snap_token' => $response->json('token'),
                    'snap_url' => $response->json('redirect_url'),
                ]);

                return [
                    'ok' => true,
                    'status' => 200,
                    'token' => $payment->snap_token,
                    'redirect_url' => $payment->snap_url,
                    'order_id' => $payment->order_id,
                ];
            }

            Log::warning('Midtrans Snap gagal membuat transaksi', [
                'order_id' => $payment->order_id,
                'http_status' => $response->status(),
            ]);

            return [
                'ok' => false,
                'status' => 502,
                'message' => 'Layanan pembayaran sedang mengalami kendala. Silakan coba beberapa saat lagi.',
            ];
        } catch (\Throwable $e) {
            report($e);

            return [
                'ok' => false,
                'status' => 502,
                'message' => 'Tidak dapat terhubung ke gateway pembayaran. Silakan coba lagi.',
            ];
        }
    }

    public function verifyWebhookSignature(string $orderId, string $statusCode, string $rawGrossAmount, string $signatureKey): bool
    {
        $signatureSecret = (string) (config('himasi.midtrans_signature_secret_key') ?: config('himasi.midtrans_server_key'));
        $expected = hash('sha512', $orderId.$statusCode.$rawGrossAmount.$signatureSecret);

        return hash_equals($expected, $signatureKey);
    }

    public function mapStatus(string $transactionStatus, ?string $fraudStatus = null): PaymentStatus
    {
        $fraud = $fraudStatus !== null ? strtolower($fraudStatus) : null;

        return match ($transactionStatus) {
            'settlement' => PaymentStatus::Lunas,
            'capture' => ($fraud === null || $fraud === 'accept') ? PaymentStatus::Lunas : PaymentStatus::Gagal,
            'expire' => PaymentStatus::Kedaluwarsa,
            'deny', 'cancel', 'failure' => PaymentStatus::Gagal,
            default => PaymentStatus::Menunggu,
        };
    }

    /**
     * Sinkronisasi status pembayaran milik pendaftaran ini melalui Midtrans GET Status API.
     */
    public function syncRegistrationPayments(
        Registration $registration,
        ?string $preferredOrderId = null,
        ?string $hintTransactionId = null,
        ?string $hintPaymentType = null
    ): ?string {
        $candidates = $registration->payments()
            ->whereNotNull('snap_token')
            ->where('status', '!=', PaymentStatus::Lunas->value)
            ->where('created_at', '>=', now()->subHours(24))
            ->latest('id')
            ->limit(4)
            ->get();

        if ($preferredOrderId) {
            $preferred = $candidates->firstWhere('order_id', $preferredOrderId);
            if ($preferred) {
                $candidates = collect([$preferred])->merge($candidates->reject(fn ($p) => $p->id === $preferred->id));
            }
        }

        $latestNote = null;
        $latestId = $registration->payment()->value('id');

        foreach ($candidates as $candidate) {
            $allowTransitionFromNonWaiting = $candidate->status !== PaymentStatus::Menunggu->value;
            $useHint = ! $preferredOrderId || $candidate->order_id === $preferredOrderId;
            $note = $this->syncFromMidtrans(
                $candidate,
                $allowTransitionFromNonWaiting,
                $useHint ? $hintTransactionId : null,
                $useHint ? $hintPaymentType : null
            );
            if ($candidate->id === $latestId) {
                $latestNote = $note;
            }
            if ($candidate->status === PaymentStatus::Lunas->value) {
                return null;
            }
        }

        return $latestNote;
    }

    private function syncFromMidtrans(
        Payment $payment,
        bool $onlyIfSettled = false,
        ?string $hintTransactionId = null,
        ?string $hintPaymentType = null
    ): ?string {
        $serverKey = config('himasi.midtrans_server_key');
        if ($payment->status === PaymentStatus::Lunas->value || ! $payment->snap_token || ! $serverKey) {
            return null;
        }
        if (! $onlyIfSettled && $payment->status !== PaymentStatus::Menunggu->value) {
            return null;
        }

        $apiBase = rtrim((string) config('himasi.midtrans_api_url'), '/');
        if (! $apiBase) {
            return null;
        }

        try {
            $identifiers = array_values(array_unique(array_filter([$payment->order_id, $hintTransactionId])));
            $res = null;

            foreach ($identifiers as $identifier) {
                $candidateRes = Http::timeout(8)
                    ->withBasicAuth($serverKey, '')
                    ->get($apiBase.'/'.urlencode($identifier).'/status');

                $res = $candidateRes;
                if ($candidateRes->successful() && $candidateRes->json('status_code') !== '404') {
                    break;
                }
            }

            if (! $res) {
                return null;
            }

            if ($res->status() === 404 || $res->json('status_code') === '404') {
                if (! config('himasi.midtrans_is_production') && $this->checkSandboxSnapSucceeded($payment, $serverKey, $hintTransactionId, $hintPaymentType)) {
                    return null;
                }

                return 'Belum ada metode pembayaran yang dipilih. Klik Bayar Sekarang untuk memilih metode.';
            }

            if (! $res->successful()) {
                return 'Status pembayaran belum dapat diperbarui saat ini. Silakan coba beberapa saat lagi.';
            }

            $txStatus = $res->json('transaction_status');
            $grossAmount = $res->json('gross_amount');
            if (! $txStatus || $grossAmount === null) {
                return null;
            }
            if ((int) round((float) $grossAmount, 0) !== (int) $payment->amount) {
                return null;
            }

            $mapped = $this->mapStatus((string) $txStatus, $res->json('fraud_status'));
            if ($onlyIfSettled && $mapped !== PaymentStatus::Lunas) {
                return null;
            }
            if ($mapped === PaymentStatus::Menunggu) {
                return 'Pembayaran masih menunggu diselesaikan. Segera selesaikan transfer atau pembayaran sesuai instruksi.';
            }

            DB::transaction(function () use ($payment, $mapped, $res, $txStatus) {
                $locked = Payment::lockForUpdate()->find($payment->id);
                if (! $locked || $locked->status === PaymentStatus::Lunas->value) {
                    return;
                }
                $locked->update([
                    'status' => $mapped->value,
                    'paid_at' => $mapped === PaymentStatus::Lunas ? now() : $locked->paid_at,
                    'transaction_id' => $res->json('transaction_id') ?? $locked->transaction_id,
                    'payment_type' => $res->json('payment_type') ?? $locked->payment_type,
                    'gateway_payload' => $res->json(),
                ]);

                $this->activityLogs->record(
                    'Sinkronisasi status pembayaran Midtrans',
                    $locked,
                    $locked->order_id.' — '.$mapped->value.' ('.$txStatus.')',
                    $locked->registration?->user_id
                );
            });

            $payment->refresh();

            return null;
        } catch (\Throwable $e) {
            report($e);

            return 'Status pembayaran tidak dapat diperiksa saat ini. Periksa koneksi internet Anda lalu coba lagi.';
        }
    }

    private function checkSandboxSnapSucceeded(
        Payment $payment,
        string $serverKey,
        ?string $hintTransactionId = null,
        ?string $hintPaymentType = null
    ): bool {
        $snapBase = rtrim((string) config('himasi.midtrans_snap_url'), '/');
        if (! $snapBase || ! $payment->snap_token) {
            return false;
        }

        try {
            $snapRes = Http::timeout(8)
                ->withBasicAuth($serverKey, '')
                ->get($snapBase.'/'.urlencode($payment->snap_token));

            $messages = $snapRes->json('error_messages');
            $succeeded = $snapRes->status() === 409
                && is_array($messages)
                && collect($messages)->contains(fn ($m) => is_string($m) && str_contains(strtolower($m), 'transaction has been succeed'));

            if (! $succeeded) {
                return false;
            }

            DB::transaction(function () use ($payment, $snapRes, $hintTransactionId, $hintPaymentType) {
                $locked = Payment::lockForUpdate()->find($payment->id);
                if (! $locked || $locked->status === PaymentStatus::Lunas->value) {
                    return;
                }
                $locked->update([
                    'status' => PaymentStatus::Lunas->value,
                    'paid_at' => now(),
                    'transaction_id' => $hintTransactionId ?: ($locked->transaction_id ?: 'SNAP-'.substr($locked->snap_token, 0, 12)),
                    'payment_type' => $hintPaymentType ?: ($locked->payment_type ?: 'snap_sandbox'),
                    'gateway_payload' => [
                        'source' => 'midtrans_snap_sandbox_status',
                        'http_status' => $snapRes->status(),
                        'response' => $snapRes->json(),
                    ],
                ]);

                $this->activityLogs->record(
                    'Sinkronisasi status pembayaran Midtrans',
                    $locked,
                    $locked->order_id.' — lunas (snap_sandbox_409)',
                    $locked->registration?->user_id
                );
            });

            $payment->refresh();

            return true;
        } catch (\Throwable $e) {
            report($e);

            return false;
        }
    }
}
