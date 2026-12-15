<?php

namespace App\Console\Commands;

use App\Models\Payment;
use Illuminate\Console\Command;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;

class SimulateMidtransWebhook extends Command
{
    protected $signature = 'midtrans:webhook
        {order_id? : Order ID transaksi (kosongkan untuk melihat daftar transaksi menunggu)}
        {--status=settlement : Status Midtrans (settlement|capture|pending|expire|cancel|deny)}
        {--type=qris : Jenis pembayaran (qris|gopay|bank_transfer|shopeepay|credit_card)}
        {--fraud=accept : Nilai fraud_status (accept|deny|challenge)}';

    protected $description = 'Simulasikan pengiriman webhook Midtrans bertanda tangan SHA-512 secara lokal (khusus APP_ENV=local)';

    public function handle(Kernel $kernel): int
    {
        if (!app()->isLocal()) {
            $this->error('Perintah ini hanya boleh dijalankan pada lingkungan lokal (APP_ENV=local).');
            return self::FAILURE;
        }

        $orderId = $this->argument('order_id');
        if (!$orderId) {
            $pending = Payment::with('registration.competition', 'registration.user')
                ->where('status', 'menunggu')
                ->latest('id')
                ->get();

            if ($pending->isEmpty()) {
                $this->info('Tidak ada transaksi berstatus "menunggu".');
                return self::SUCCESS;
            }

            $this->table(
                ['Order ID', 'Peserta', 'Lomba', 'Nominal', 'Status'],
                $pending->map(fn ($p) => [
                    $p->order_id,
                    $p->registration?->user?->name ?? '-',
                    $p->registration?->competition?->name ?? '-',
                    'Rp' . number_format($p->amount, 0, ',', '.'),
                    $p->status,
                ])->all()
            );

            $this->line('Jalankan contoh: php artisan midtrans:webhook <ORDER_ID> --status=settlement');
            return self::SUCCESS;
        }

        $payment = Payment::where('order_id', $orderId)->first();
        if (!$payment) {
            $this->error("Transaksi dengan order_id '{$orderId}' tidak ditemukan.");
            return self::FAILURE;
        }

        $txStatus = (string) $this->option('status');
        $paymentType = (string) $this->option('type');
        $fraudStatus = (string) $this->option('fraud');
        $statusCode = match ($txStatus) {
            'settlement', 'capture' => '200',
            'pending' => '201',
            default => '202',
        };
        $grossAmount = number_format((float) $payment->amount, 2, '.', '');
        $signatureSecret = (string) (config('himasi.midtrans_signature_secret_key') ?: config('himasi.midtrans_server_key'));
        $signatureKey = hash('sha512', $payment->order_id . $statusCode . $grossAmount . $signatureSecret);

        $payload = [
            'order_id' => $payment->order_id,
            'status_code' => $statusCode,
            'gross_amount' => $grossAmount,
            'signature_key' => $signatureKey,
            'transaction_status' => $txStatus,
            'transaction_id' => 'LOCAL-SIM-' . now()->format('His') . '-' . $payment->id,
            'payment_type' => $paymentType,
            'fraud_status' => $fraudStatus,
            'transaction_time' => now('Asia/Jakarta')->format('Y-m-d H:i:s'),
        ];

        $request = Request::create(
            '/midtrans/webhook',
            'POST',
            [],
            [],
            [],
            ['CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json'],
            json_encode($payload, JSON_THROW_ON_ERROR)
        );

        $response = $kernel->handle($request);
        $kernel->terminate($request, $response);

        if ($response->getStatusCode() >= 200 && $response->getStatusCode() < 300) {
            $payment->refresh();
            $this->info("Webhook simulasi sukses (HTTP {$response->getStatusCode()})!");
            $this->line("Order ID : {$payment->order_id}");
            $this->line("Status DB: {$payment->status}");
            $this->line("Paid At  : " . ($payment->paid_at ?: '-'));
            return self::SUCCESS;
        }

        $this->error("Webhook gagal (HTTP {$response->getStatusCode()}): " . $response->getContent());
        return self::FAILURE;
    }
}
