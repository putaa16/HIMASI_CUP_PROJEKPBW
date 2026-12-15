<?php

namespace App\Http\Controllers\Peserta;

use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\Registration;
use App\Services\MidtransService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PaymentController extends Controller
{
    public function __construct(private readonly MidtransService $midtrans) {}

    public function tagihan(Request $r, Registration $registration)
    {
        abort_unless($registration->user_id === $r->user()->id, 403);
        $registration->load(['competition', 'members', 'payment', 'paidPayment']);

        if (!$registration->paidPayment) {
            $this->midtrans->syncRegistrationPayments(
                $registration,
                $r->query('order_id'),
                $r->query('transaction_id'),
                $r->query('payment_type')
            );
            $latest = $registration->payment()->first();
            if ($latest && $latest->status === PaymentStatus::Menunggu->value && $latest->expires_at && now()->greaterThan($latest->expires_at)) {
                $latest->update(['status' => PaymentStatus::Kedaluwarsa->value]);
            }
            $registration->refresh()->load(['competition', 'members', 'payment', 'paidPayment']);
        }

        return view('peserta.tagihan', compact('registration'));
    }

    public function bayar(Request $r, Registration $registration)
    {
        abort_unless($registration->user_id === $r->user()->id, 403);
        $registration->load(['competition', 'payment', 'paidPayment']);

        if ($registration->paidPayment) {
            return $this->respondAlreadyPaid($r, $registration);
        }

        $payment = DB::transaction(function () use ($registration) {
            $lockedReg = Registration::with('competition')->lockForUpdate()->findOrFail($registration->id);
            if ($lockedReg->paidPayment()->exists()) {
                return $lockedReg->paidPayment()->first();
            }

            $latest = $lockedReg->payment()->lockForUpdate()->first();

            if ($latest && $latest->status === PaymentStatus::Menunggu->value && $latest->expires_at && now()->greaterThan($latest->expires_at)) {
                $latest->update(['status' => PaymentStatus::Kedaluwarsa->value]);
                $latest->refresh();
            }

            if (!$latest || in_array($latest->status, [PaymentStatus::Gagal->value, PaymentStatus::Kedaluwarsa->value], true)) {
                return $this->midtrans->createFreshPayment($lockedReg);
            }

            return $latest;
        });

        if ($payment->status === PaymentStatus::Lunas->value) {
            return $this->respondAlreadyPaid($r, $registration);
        }

        $snap = $this->midtrans->createSnapTransaction($registration, $payment, $r->user());

        if ($snap['ok']) {
            if ($r->expectsJson()) {
                return response()->json([
                    'token' => $snap['token'],
                    'redirect_url' => $snap['redirect_url'],
                    'order_id' => $snap['order_id'],
                ]);
            }

            return redirect()->away($snap['redirect_url']);
        }

        if (!empty($snap['unconfigured'])) {
            if ($r->expectsJson()) {
                return response()->json([
                    'message' => $snap['message'],
                    'order_id' => $snap['order_id'],
                ], 422);
            }

            return redirect()->route('peserta.tagihan', $registration)->with('ok', $snap['message']);
        }

        if ($r->expectsJson()) {
            return response()->json(['message' => $snap['message']], $snap['status']);
        }

        return redirect()->route('peserta.tagihan', $registration)->withErrors(['pembayaran' => $snap['message']]);
    }

    public function status(Request $r, Registration $registration)
    {
        abort_unless($registration->user_id === $r->user()->id, 403);

        if ($paid = $registration->paidPayment()->first()) {
            return response()->json([
                'status' => PaymentStatus::Lunas->value,
                'order_id' => $paid->order_id,
                'message' => 'Pembayaran sudah lunas.',
            ])->header('Cache-Control', 'no-store, no-cache, must-revalidate');
        }

        $syncNote = $this->midtrans->syncRegistrationPayments(
            $registration,
            $r->query('order_id'),
            $r->query('transaction_id'),
            $r->query('payment_type')
        );

        if ($paid = $registration->paidPayment()->first()) {
            return response()->json([
                'status' => PaymentStatus::Lunas->value,
                'order_id' => $paid->order_id,
                'message' => 'Pembayaran berhasil dikonfirmasi lunas.',
            ])->header('Cache-Control', 'no-store, no-cache, must-revalidate');
        }

        $payment = $registration->payment()->first();
        if ($payment && $payment->status === PaymentStatus::Menunggu->value && $payment->expires_at && now()->greaterThan($payment->expires_at)) {
            $payment->update(['status' => PaymentStatus::Kedaluwarsa->value]);
            $payment->refresh();
        }

        $status = $payment->status ?? PaymentStatus::Menunggu->value;
        $message = match ($status) {
            PaymentStatus::Lunas->value => 'Pembayaran berhasil dikonfirmasi lunas.',
            PaymentStatus::Kedaluwarsa->value => 'Tagihan telah kedaluwarsa. Klik Bayar Ulang untuk membuat tagihan baru.',
            PaymentStatus::Gagal->value => 'Pembayaran gagal atau dibatalkan. Klik Bayar Ulang untuk mencoba lagi.',
            default => $syncNote ?: 'Masih menunggu pembayaran diselesaikan di Midtrans.',
        };

        return response()->json([
            'status' => $status,
            'order_id' => $payment?->order_id,
            'message' => $message,
        ])->header('Cache-Control', 'no-store, no-cache, must-revalidate');
    }

    private function respondAlreadyPaid(Request $r, Registration $registration)
    {
        if ($r->expectsJson()) {
            return response()->json([
                'already_paid' => true,
                'status' => PaymentStatus::Lunas->value,
                'message' => 'Pembayaran untuk pendaftaran ini sudah lunas.',
            ]);
        }

        return redirect()->route('peserta.tagihan', $registration)
            ->with('ok', 'Pembayaran untuk pendaftaran ini sudah lunas.');
    }
}
