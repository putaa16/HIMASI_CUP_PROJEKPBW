<?php

namespace Tests\Feature;

use App\Http\Controllers\Auth\AuthController;
use App\Jobs\SendWhatsAppOtpJob;
use App\Models\User;
use App\Services\OtpThrottleService;
use App\Services\WhatsAppOtpService;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Tests\TestCase;

class RegisterOtpTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        config(['himasi.fonnte_token' => 'test-fonnte-token']);
        Cache::flush();
        RateLimiter::clear('otp:ip:127.0.0.1');
        $this->withCredentials();
    }

    public function test_register_page_disables_submit_button_until_otp_verified(): void
    {
        $this->get(route('register'))
            ->assertOk()
            ->assertSee('data-register-otp="1"', false)
            ->assertSee('id="btn-register-send-otp"', false)
            ->assertSee('id="btn-register-verify-otp"', false)
            ->assertSee('id="btn-register-submit"', false)
            ->assertSee('disabled aria-describedby="register-otp-gate-note"', false);
    }

    public function test_bot_cannot_register_without_verifying_otp_first(): void
    {
        $username = 'bot_user_'.Str::lower(Str::random(5));

        $this->from(route('register'))
            ->post(route('register'), [
                'name' => 'Bot Pendaftar',
                'email' => $username.'@example.com',
                'phone' => '0812'.random_int(10000000, 99999999),
                'username' => $username,
                'password' => 'Rahasia123',
                'password_confirmation' => 'Rahasia123',
            ])
            ->assertRedirect(route('register'))
            ->assertSessionHasErrors('otp');

        $this->assertDatabaseMissing('users', ['username' => $username]);
    }

    public function test_send_otp_rejects_invalid_and_already_registered_phone(): void
    {
        Queue::fake();

        $this->postJson(route('register.otp.send'), ['phone' => '12345'])
            ->assertStatus(422)
            ->assertJson(['ok' => false]);

        $existingPhone = '62812'.random_int(10000000, 99999999);
        User::create([
            'name' => 'Akun Lama',
            'phone' => $existingPhone,
            'username' => 'lama_'.Str::lower(Str::random(5)),
            'password' => 'Rahasia123',
            'role' => 'peserta',
        ]);

        $this->postJson(route('register.otp.send'), ['phone' => '0'.substr($existingPhone, 2)])
            ->assertStatus(422)
            ->assertJson([
                'ok' => false,
                'message' => 'Nomor WhatsApp ini sudah terdaftar pada akun lain.',
            ]);

        Queue::assertNothingPushed();
    }

    public function test_full_registration_otp_flow_throttling_and_replay_protection(): void
    {
        Queue::fake();

        $rawPhone = '0813'.random_int(10000000, 99999999);
        $normalizedPhone = '62'.substr($rawPhone, 1);

        // Mulai sesi browser seperti pengguna nyata membuka halaman /daftar-akun
        $this->get(route('register'))->assertOk();
        $sessionId = session()->getId();
        $sessionCookie = [config('session.cookie') => $sessionId];
        $sessionHash = hash_hmac('sha256', $sessionId, (string) config('app.key'));
        $cacheKey = app(WhatsAppOtpService::class)->registrationCacheKey($normalizedPhone, $sessionHash);

        // 1. Kirim OTP -> job terenkripsi diantrekan & hash tersimpan di Cache
        $sendResponse = $this->withCookies($sessionCookie)
            ->postJson(route('register.otp.send'), ['phone' => $rawPhone]);
        $sendResponse->assertOk()
            ->assertJson([
                'ok' => true,
                'retry_after' => OtpThrottleService::COOLDOWN_SECONDS,
                'phone' => $normalizedPhone,
            ]);

        $sentCode = null;
        Queue::assertPushed(SendWhatsAppOtpJob::class, function (SendWhatsAppOtpJob $job) use ($normalizedPhone, &$sentCode): bool {
            $this->assertInstanceOf(ShouldQueue::class, $job);
            $this->assertInstanceOf(ShouldBeEncrypted::class, $job);
            $this->assertSame($normalizedPhone, $job->phone);
            if (preg_match('/\*(\d{6})\*/', $job->message, $matches)) {
                $sentCode = $matches[1];
            }

            return true;
        });
        $this->assertNotNull($sentCode);

        $cached = Cache::get($cacheKey);
        $this->assertIsArray($cached);
        $this->assertNotSame($sentCode, $cached['hash']);
        $this->assertTrue(Hash::check($sentCode, $cached['hash']));

        // 2. Minta ulang dalam cooldown 60 detik -> 429
        $this->withCookies($sessionCookie)
            ->postJson(route('register.otp.send'), ['phone' => $rawPhone])
            ->assertStatus(429)
            ->assertJson(['ok' => false]);

        // 3. Sesi browser lain tidak dapat memverifikasi OTP milik sesi ini
        $otherCookie = [config('session.cookie') => Str::random(40)];
        $this->withCookies($otherCookie)
            ->postJson(route('register.otp.verify'), [
                'phone' => $rawPhone,
                'otp' => $sentCode,
            ])->assertStatus(422)
            ->assertJson(['ok' => false]);

        // 4. OTP salah pada sesi yang benar -> tries bertambah tanpa memperpanjang expires_at
        $originalExpiresAt = $cached['expires_at'];
        $wrongCode = $sentCode === '000000' ? '111111' : '000000';
        $this->withCookies($sessionCookie)
            ->postJson(route('register.otp.verify'), [
                'phone' => $rawPhone,
                'otp' => $wrongCode,
            ])->assertStatus(422)
            ->assertJson(['ok' => false]);

        $afterWrong = Cache::get($cacheKey);
        $this->assertSame(1, $afterWrong['tries']);
        $this->assertSame($originalExpiresAt, $afterWrong['expires_at']);

        // 5. OTP benar -> verifikasi sukses & cache OTP dihapus (sekali pakai)
        $this->withCookies($sessionCookie)
            ->postJson(route('register.otp.verify'), [
                'phone' => $rawPhone,
                'otp' => $sentCode,
            ])->assertOk()
            ->assertJson(['ok' => true, 'phone' => $normalizedPhone]);

        $this->assertNull(Cache::get($cacheKey));
        $this->assertSame($normalizedPhone, session(AuthController::REGISTER_OTP_SESSION_KEY.'.phone'));

        // 6. Mengganti nomor WhatsApp saat submit registrasi -> ditolak
        $otherPhone = '0815'.random_int(10000000, 99999999);
        $this->withCookies($sessionCookie)
            ->from(route('register'))
            ->post(route('register'), [
                'name' => 'Peserta Ganti Nomor',
                'email' => 'ganti.'.Str::lower(Str::random(6)).'@example.com',
                'phone' => $otherPhone,
                'username' => 'ganti_'.Str::lower(Str::random(5)),
                'password' => 'Rahasia123',
                'password_confirmation' => 'Rahasia123',
            ])
            ->assertRedirect(route('register'))
            ->assertSessionHasErrors('otp');

        // 7. Jika validasi field lain gagal (mis. password tidak cocok), status verifikasi OTP tetap terjaga
        $username = 'peserta_otp_'.Str::lower(Str::random(5));
        $email = $username.'@example.com';
        $this->withCookies($sessionCookie)
            ->from(route('register'))
            ->post(route('register'), [
                'name' => 'Peserta Valid OTP',
                'email' => $email,
                'phone' => $rawPhone,
                'username' => $username,
                'password' => 'Rahasia123',
                'password_confirmation' => 'BedaPassword9',
            ])
            ->assertRedirect(route('register'))
            ->assertSessionHasErrors('password');

        $this->assertSame($normalizedPhone, session(AuthController::REGISTER_OTP_SESSION_KEY.'.phone'));

        // 8. Submit registrasi dengan nomor terverifikasi -> sukses & proof dihapus (anti-replay)
        $this->withCookies($sessionCookie)
            ->post(route('register'), [
                'name' => 'Peserta Valid OTP',
                'email' => strtoupper($email),
                'phone' => $rawPhone,
                'username' => $username,
                'password' => 'Rahasia123',
                'password_confirmation' => 'Rahasia123',
            ])->assertRedirect(route('login'))
            ->assertSessionHas('ok');

        $this->assertDatabaseHas('users', [
            'username' => $username,
            'email' => $email,
            'phone' => $normalizedPhone,
        ]);
        $this->assertNull(session(AuthController::REGISTER_OTP_SESSION_KEY));
    }

    public function test_otp_is_invalidated_after_five_wrong_attempts(): void
    {
        Queue::fake();

        $rawPhone = '0814'.random_int(10000000, 99999999);
        $normalizedPhone = '62'.substr($rawPhone, 1);

        $this->get(route('register'))->assertOk();
        $sessionId = session()->getId();
        $sessionCookie = [config('session.cookie') => $sessionId];
        $sessionHash = hash_hmac('sha256', $sessionId, (string) config('app.key'));
        $cacheKey = app(WhatsAppOtpService::class)->registrationCacheKey($normalizedPhone, $sessionHash);

        $this->withCookies($sessionCookie)
            ->postJson(route('register.otp.send'), ['phone' => $rawPhone])
            ->assertOk();

        $sentCode = null;
        Queue::assertPushed(SendWhatsAppOtpJob::class, function (SendWhatsAppOtpJob $job) use (&$sentCode): bool {
            if (preg_match('/\*(\d{6})\*/', $job->message, $matches)) {
                $sentCode = $matches[1];
            }

            return true;
        });

        $wrongCode = $sentCode === '999999' ? '888888' : '999999';
        for ($i = 0; $i < 5; $i++) {
            $this->withCookies($sessionCookie)
                ->postJson(route('register.otp.verify'), [
                    'phone' => $rawPhone,
                    'otp' => $wrongCode,
                ])->assertStatus(422);
        }

        // Setelah 5 kali salah, cache OTP hangus dan kode yang sebenarnya pun ditolak
        $this->assertNull(Cache::get($cacheKey));

        $this->withCookies($sessionCookie)
            ->postJson(route('register.otp.verify'), [
                'phone' => $rawPhone,
                'otp' => $sentCode,
            ])->assertStatus(422);
    }
}
