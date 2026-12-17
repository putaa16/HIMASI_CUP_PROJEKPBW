<?php

namespace App\Http\Controllers\Webhook;

use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Services\ActivityLogService;
use App\Services\MidtransService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Controller penerima notifikasi webhook server-to-server dari Midtrans.
 * Memverifikasi signature SHA-512, validasi nominal, dan pembaruan status secara idempoten.
 */
class MidtransWebhookController extends Controller
{
    public function __construct(
        private readonly MidtransService $midtrans,
        private readonly ActivityLogService $activityLogs,
    ) {}

    public function handle(Request $request): JsonResponse
    {
        $data = $request->validate([
            'order_id' => ['required', 'string'],
            'status_code' => ['required', 'string'],
            'gross_amount' => ['required'],
            'signature_key' => ['required', 'string'],
            'transaction_status' => ['required', 'string'],
            'fraud_status' => ['nullable', 'string'],
            'transaction_id' => ['nullable', 'string'],
            'payment_type' => ['nullable', 'string'],
        ]);

        $rawGrossAmount = (string) $request->input('gross_amount');
        $isValidSignature = $this->midtrans->verifyWebhookSignature(
            $data['order_id'],
            $data['status_code'],
            $rawGrossAmount,
            $data['signature_key']
        );

        if (! $isValidSignature) {
            abort(403);
        }

        $status = $this->midtrans->mapStatus($data['transaction_status'], $data['fraud_status'] ?? null);

        DB::transaction(function () use ($data, $status, $request): void {
            $payment = Payment::where('order_id', $data['order_id'])
                ->lockForUpdate()
                ->firstOrFail();

            if ((int) round((float) $data['gross_amount'], 0) !== (int) $payment->amount) {
                abort(400);
            }

            // Idempotensi: transaksi yang sudah lunas tidak boleh diturunkan statusnya oleh replay webhook
            if ($payment->isPaid()) {
                return;
            }

            $payment->update([
                'status' => $status->value,
                'paid_at' => $status === PaymentStatus::Lunas ? now() : $payment->paid_at,
                'transaction_id' => $data['transaction_id'] ?? $payment->transaction_id,
                'payment_type' => $data['payment_type'] ?? $payment->payment_type,
                'gateway_payload' => $request->all(),
            ]);

            $this->activityLogs->record(
                'Webhook pembayaran Midtrans',
                $payment,
                $payment->order_id.' — '.$status->value.' ('.$data['transaction_status'].')',
                $payment->registration?->user_id,
                $request
            );
        });

        return response()->json(['ok' => true]);
    }
}
