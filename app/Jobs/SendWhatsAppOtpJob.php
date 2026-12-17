<?php

namespace App\Jobs;

use App\Services\Whatsapp;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/**
 * Job antrean terenkripsi untuk mengirim kode OTP ke WhatsApp peserta tanpa memblokir request web.
 */
class SendWhatsAppOtpJob implements ShouldBeEncrypted, ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 15;

    public int $tries = 2;

    public array $backoff = [2, 5];

    public function __construct(
        public string $phone,
        public string $message
    ) {}

    public function handle(Whatsapp $whatsapp): void
    {
        $whatsapp->send($this->phone, $this->message);
    }
}
