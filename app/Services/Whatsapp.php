<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Client HTTP pengiriman pesan WhatsApp melalui gateway Fonnte.
 */
class Whatsapp
{
    public function send(string $phone, string $message): bool
    {
        $token = (string) config('himasi.fonnte_token');
        if ($token === '') {
            return false;
        }

        try {
            $res = Http::timeout(10)
                ->retry(2, 200, throw: false)
                ->withHeaders(['Authorization' => $token])
                ->asForm()
                ->post('https://api.fonnte.com/send', [
                    'target' => $phone,
                    'message' => $message,
                ]);

            if ($res->successful() && (bool) $res->json('status')) {
                return true;
            }

            // SRS-NF-013: Jangan pernah mencatat isi pesan, kode OTP, atau body mentah provider ke log
            Log::warning('Fonnte gagal mengirim pesan WhatsApp', [
                'http_status' => $res->status(),
                'error_code' => $res->successful() ? 'provider_rejected' : 'http_error',
            ]);
        } catch (\Throwable $e) {
            Log::warning('Fonnte mengalami kesalahan koneksi', [
                'exception' => $e::class,
            ]);
        }

        return false;
    }
}
