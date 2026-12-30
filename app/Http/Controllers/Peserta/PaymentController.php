<?php

namespace App\Http\Controllers\Peserta;

use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\Registration;
use App\Services\MidtransService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Controller halaman tagihan, pemrosesan transaksi Midtrans Snap, dan pengecekan status pembayaran Peserta.
 */
class PaymentController extends Controller
{
    public function __construct(private readonly MidtransService $midtrans) {}

    public function tagihan(Request $request, Registration $registration): View
    {
        abort_unless($registration->user_id === $request->user()->id, 403);
        $registration->load(['competition', 'members', 'payment', 'paidPayment']);

        if (! $registration->paidPayment) {
            $this->midtrans->syncRegistrationPayments(
                $registration,
                $request->query('order_id'),
                $request->query('transaction_id'),
                $request->query('payment_type')
            );

            $registration->payment()->first()?->markExpiredIfPastDue();
            $registration->refresh()->load(['competition', 'members', 'payment', 'paidPayment']);
        }

        return view('peserta.tagihan', compact('registration'));
    }

    public function bayar(Request $request, Registration $registration): JsonResponse|RedirectResponse
    {
        abort_unless($registration->user_id === $request->user()->id, 403);
        $registration->load(['competition', 'payment', 'paidPayment']);

        if ($registration->paidPayment) {
            return $this->respondAlreadyPaid($request, $registration);
        }

        $payment = DB::transaction(function () use ($registration): Payment {
            $lockedRegistration = Registration::with('competition')->lockForUpdate()->findOrFail($registration->id);

            if ($lockedRegistration->paidPayment()->exists()) {
                return $lockedRegistration->paidPayment()->first();
            }

            $latest = $lockedRegistration->payment()->lockForUpdate()->first();
            $latest?->markExpiredIfPastDue();

            if (! $latest || $latest->isRetryable()) {
                return $this->midtrans->createFreshPayment($lockedRegistration);
            }

            return $latest;
        });

        if ($payment->isPaid()) {
            return $this->respondAlreadyPaid($request, $registration);
        }

        if ((int) $payment->amount <= 0) {
            $payment->update([
                'status' => PaymentStatus::Lunas->value,
                'payment_type' => 'gratis',
                'paid_at' => now(),
                'expires_at' => null,
            ]);

            return $this->respondAlreadyPaid($request, $registration);
        }

        $snap = $this->midtrans->createSnapTransaction($registration, $payment, $request->user());

        if ($snap['ok']) {
            if ($request->expectsJson()) {
                return response()->json([
                    'token' => $snap['token'],
                    'redirect_url' => $snap['redirect_url'],
                    'order_id' => $snap['order_id'],
                ]);
            }

            return redirect()->away($snap['redirect_url']);
        }

        if (! empty($snap['unconfigured'])) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $snap['message'],
                    'order_id' => $snap['order_id'],
                ], 422);
            }

            return redirect()->route('peserta.tagihan', $registration)->with('error', $snap['message']);
        }

        if ($request->expectsJson()) {
            return response()->json(['message' => $snap['message']], $snap['status']);
        }

        return redirect()->route('peserta.tagihan', $registration)->withErrors(['pembayaran' => $snap['message']]);
    }

    public function status(Request $request, Registration $registration): JsonResponse
    {
        abort_unless($registration->user_id === $request->user()->id, 403);

        if ($paid = $registration->paidPayment()->first()) {
            return $this->jsonNoCache([
                'status' => PaymentStatus::Lunas->value,
                'order_id' => $paid->order_id,
                'message' => 'Pembayaran sudah lunas.',
            ]);
        }

        $syncNote = $this->midtrans->syncRegistrationPayments(
            $registration,
            $request->query('order_id'),
            $request->query('transaction_id'),
            $request->query('payment_type')
        );

        if ($paid = $registration->paidPayment()->first()) {
            return $this->jsonNoCache([
                'status' => PaymentStatus::Lunas->value,
                'order_id' => $paid->order_id,
                'message' => 'Pembayaran berhasil dikonfirmasi lunas.',
            ]);
        }

        $payment = $registration->payment()->first();
        $payment?->markExpiredIfPastDue();

        $status = $payment->status ?? PaymentStatus::Menunggu->value;
        $message = match ($status) {
            PaymentStatus::Lunas->value => 'Pembayaran berhasil dikonfirmasi lunas.',
            PaymentStatus::Kedaluwarsa->value => 'Tagihan telah kedaluwarsa. Klik Bayar Ulang untuk membuat tagihan baru.',
            PaymentStatus::Gagal->value => 'Pembayaran gagal atau dibatalkan. Klik Bayar Ulang untuk mencoba lagi.',
            default => $syncNote ?: 'Pembayaran masih menunggu diselesaikan. Klik Bayar Sekarang untuk memilih metode pembayaran.',
        };

        return $this->jsonNoCache([
            'status' => $status,
            'order_id' => $payment?->order_id,
            'message' => $message,
        ]);
    }

    private function respondAlreadyPaid(Request $request, Registration $registration): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson()) {
            return response()->json([
                'already_paid' => true,
                'status' => PaymentStatus::Lunas->value,
                'message' => 'Pembayaran untuk pendaftaran ini sudah lunas.',
            ]);
        }

        return redirect()->route('peserta.tagihan', $registration)
            ->with('ok', 'Pembayaran untuk pendaftaran ini sudah lunas.');
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function jsonNoCache(array $payload): JsonResponse
    {
        return response()
            ->json($payload)
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate');
    }
}
