<?php

namespace App\Http\Controllers\Webhook;

use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Services\{ActivityLogService, MidtransService};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MidtransWebhookController extends Controller
{
    public function __construct(
        private readonly MidtransService $midtrans,
        private readonly ActivityLogService $activityLogs,
    ) {}

    public function handle(Request $r)
    {
        $data = $r->validate([
            'order_id' => 'required|string',
            'status_code' => 'required|string',
            'gross_amount' => 'required',
            'signature_key' => 'required|string',
            'transaction_status' => 'required|string',
            'fraud_status' => 'nullable|string',
            'transaction_id' => 'nullable|string',
            'payment_type' => 'nullable|string',
        ]);

        $rawGrossAmount = (string) $r->input('gross_amount');
        if (!$this->midtrans->verifyWebhookSignature(
            $data['order_id'],
            $data['status_code'],
            $rawGrossAmount,
            $data['signature_key']
        )) {
            abort(403);
        }

        $status = $this->midtrans->mapStatus($data['transaction_status'], $data['fraud_status'] ?? null);

        DB::transaction(function () use ($data, $status, $r) {
            $payment = Payment::where('order_id', $data['order_id'])
                ->lockForUpdate()
                ->firstOrFail();

            if ((int) round((float) $data['gross_amount'], 0) !== (int) $payment->amount) {
                abort(400);
            }

            if ($payment->status === PaymentStatus::Lunas->value) {
                return;
            }

            $payment->update([
                'status' => $status->value,
                'paid_at' => $status === PaymentStatus::Lunas ? now() : $payment->paid_at,
                'transaction_id' => $data['transaction_id'] ?? $payment->transaction_id,
                'payment_type' => $data['payment_type'] ?? $payment->payment_type,
                'gateway_payload' => $r->all(),
            ]);

            $this->activityLogs->record(
                'Webhook pembayaran Midtrans',
                $payment,
                $payment->order_id . ' — ' . $status->value . ' (' . $data['transaction_status'] . ')',
                $payment->registration?->user_id,
                $r
            );
        });

        return response()->json(['ok' => true]);
    }
}
