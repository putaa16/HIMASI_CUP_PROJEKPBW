<?php

namespace Tests\Feature;

use App\Jobs\SendWhatsAppOtpJob;
use App\Models\{Competition, Payment, Registration, User};
use App\Services\{OtpThrottleService, Whatsapp, WhatsAppOtpService};
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\{Cache, Hash, Http, Log, Queue, RateLimiter, Storage};
use Illuminate\Support\Str;
use Tests\TestCase;

class StageTwoOperationalTest extends TestCase
{
    use DatabaseTransactions;

    public function test_bendahara_filters_recap_and_csv_excel_export(): void
    {
        $bendahara = $this->makeUser('bendahara');
        $pesertaA = $this->makeUser('peserta', 'Andi Bendahara');
        $pesertaB = $this->makeUser('peserta', 'Budi Kedaluwarsa');

        $comps = Competition::orderBy('id')->take(2)->get();
        $compA = $comps[0];
        $compB = $comps[1] ?? $comps[0];

        $regA = Registration::create([
            'user_id' => $pesertaA->id,
            'competition_id' => $compA->id,
            'team_name' => 'Tim Alpha',
            'file_status' => 'menunggu',
        ]);
        $payA = Payment::create([
            'registration_id' => $regA->id,
            'order_id' => 'HC-BEND-LUNAS-' . Str::upper(Str::random(6)),
            'amount' => $compA->fee,
            'status' => 'lunas',
            'payment_type' => 'qris',
            'paid_at' => now(),
        ]);

        $regB = Registration::create([
            'user_id' => $pesertaB->id,
            'competition_id' => $compB->id,
            'team_name' => 'Tim Beta',
            'file_status' => 'menunggu',
        ]);
        $payB = Payment::create([
            'registration_id' => $regB->id,
            'order_id' => 'HC-BEND-EXP-' . Str::upper(Str::random(6)),
            'amount' => $compB->fee,
            'status' => 'kedaluwarsa',
            'expires_at' => now()->subHour(),
        ]);

        // Filter berdasarkan pencarian order_id & status
        $this->actingAs($bendahara)
            ->get(route('dashboard.bendahara', ['q' => $payA->order_id, 'status' => 'lunas']))
            ->assertOk()
            ->assertSee($payA->order_id)
            ->assertSee('Rekap Pemasukan per Cabang Lomba')
            ->assertDontSee($payB->order_id);

        // Ekspor CSV mengikuti filter aktif
        $csvRes = $this->actingAs($bendahara)
            ->get(route('dashboard.bendahara.export', ['q' => $payA->order_id, 'format' => 'csv']));
        $csvRes->assertOk();
        $this->assertStringContainsString('text/csv', (string) $csvRes->headers->get('content-type'));
        $csvContent = $csvRes->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csvContent);
        $this->assertStringContainsString($payA->order_id, $csvContent);
        $this->assertStringNotContainsString($payB->order_id, $csvContent);

        // Ekspor Excel (.xls) mengikuti filter aktif & memuat 2 worksheet
        $xlsRes = $this->actingAs($bendahara)
            ->get(route('dashboard.bendahara.export', ['q' => $payB->order_id, 'status' => 'kedaluwarsa', 'format' => 'xls']));
        $xlsRes->assertOk();
        $this->assertStringContainsString('application/vnd.ms-excel', (string) $xlsRes->headers->get('content-type'));
        $xlsContent = $xlsRes->streamedContent();
        $this->assertStringContainsString('ss:Name="Transaksi"', $xlsContent);
        $this->assertStringContainsString('ss:Name="Rekap per Cabang"', $xlsContent);
        $this->assertStringContainsString($payB->order_id, $xlsContent);
        $this->assertStringNotContainsString($payA->order_id, $xlsContent);

        // Peserta dilarang mengakses ekspor bendahara
        $this->actingAs($pesertaA)
            ->get(route('dashboard.bendahara.export'))
            ->assertForbidden();
    }

    public function test_admin_can_edit_competition_with_description_wa_link_and_schedule(): void
    {
        $admin = $this->makeUser('admin');
        $comp = Competition::create([
            'name' => 'Lomba Uji Tahap 2',
            'slug' => 'lomba-uji-' . Str::lower(Str::random(6)),
            'min_members' => 1,
            'max_members' => 1,
            'fee' => 25000,
            'active' => true,
        ]);

        // Validasi tanggal tutup < tanggal buka harus ditolak
        $this->actingAs($admin)
            ->put(route('pengelola.lomba.update', $comp), [
                'name' => $comp->name,
                'slug' => $comp->slug,
                'min_members' => 1,
                'max_members' => 1,
                'fee' => 25000,
                'registration_start' => '2026-12-20',
                'registration_end' => '2026-12-10',
                'active' => '1',
            ])
            ->assertSessionHasErrors('registration_end');

        // Edit sukses dengan deskripsi, link grup WA, dan jadwal pendaftaran di masa depan
        $futureStart = now('Asia/Jakarta')->addDays(5)->toDateString();
        $futureEnd = now('Asia/Jakarta')->addDays(15)->toDateString();
        $waLink = 'https://chat.whatsapp.com/PrivateGroupStage2Test';

        $this->actingAs($admin)
            ->put(route('pengelola.lomba.update', $comp), [
                'name' => 'Lomba Uji Diperbarui',
                'slug' => $comp->slug,
                'description' => 'Deskripsi khusus cabang lomba tahap 2.',
                'rules' => 'Aturan resmi lomba tahap 2.',
                'min_members' => 1,
                'max_members' => 2,
                'fee' => 35000,
                'quota' => 20,
                'whatsapp_group_link' => $waLink,
                'registration_start' => $futureStart,
                'registration_end' => $futureEnd,
                'active' => '1',
            ])
            ->assertRedirect();

        $comp->refresh();
        $this->assertSame('Lomba Uji Diperbarui', $comp->name);
        $this->assertSame('Deskripsi khusus cabang lomba tahap 2.', $comp->description);
        $this->assertSame($waLink, $comp->whatsapp_group_link);
        $this->assertSame($futureStart, $comp->registration_start->toDateString());
        $this->assertSame($futureEnd, $comp->registration_end->toDateString());
        $this->assertSame('Pendaftaran belum dibuka.', $comp->alasanTutup());

        // Halaman publik menampilkan deskripsi & jadwal, tetapi TIDAK pernah membocorkan link WA
        $this->get(route('lomba.show', $comp))
            ->assertOk()
            ->assertSee('Deskripsi khusus cabang lomba tahap 2.')
            ->assertSee('Pendaftaran belum dibuka.')
            ->assertDontSee($waLink);

        // Uji jadwal tutup di masa lalu (tanpa registration_start)
        $pastEnd = now('Asia/Jakarta')->subDay()->toDateString();
        $this->actingAs($admin)
            ->put(route('pengelola.lomba.update', $comp), [
                'name' => $comp->name,
                'slug' => $comp->slug,
                'min_members' => 1,
                'max_members' => 2,
                'fee' => 35000,
                'registration_start' => '',
                'registration_end' => $pastEnd,
                'active' => '1',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertSame('Pendaftaran sudah ditutup.', $comp->fresh()->alasanTutup());
    }

    public function test_peserta_riwayat_shows_badges_and_can_reupload_rejected_files(): void
    {
        $peserta = $this->makeUser('peserta');
        $otherPeserta = $this->makeUser('peserta');
        $admin = $this->makeUser('admin');
        $comp = Competition::where('needs_artwork', true)->first() ?? Competition::firstOrFail();

        $oldKtmPath = 'ktm/old-' . Str::random(8) . '.pdf';
        Storage::disk('local')->put($oldKtmPath, '%PDF-1.4 old ktm');

        $registration = Registration::create([
            'user_id' => $peserta->id,
            'competition_id' => $comp->id,
            'team_name' => $comp->max_members > 1 ? 'Tim Reupload' : null,
            'file_status' => 'ditolak',
            'note' => 'Foto KTM buram, mohon unggah ulang yang lebih jelas.',
            'verified_by' => $admin->id,
            'verified_at' => now(),
        ]);
        $member = $registration->members()->create([
            'name' => 'Anggota Satu',
            'ktm_path' => $oldKtmPath,
        ]);
        Payment::create([
            'registration_id' => $registration->id,
            'order_id' => 'HC-REUP-' . Str::upper(Str::random(6)),
            'amount' => $comp->fee,
            'status' => 'lunas',
            'paid_at' => now(),
        ]);

        // Riwayat menampilkan lencana berkas, lencana bayar, dan catatan penolakan
        $this->actingAs($peserta)
            ->get(route('riwayat'))
            ->assertOk()
            ->assertSee('Berkas: Ditolak')
            ->assertSee('Bayar: Lunas')
            ->assertSee('Foto KTM buram, mohon unggah ulang yang lebih jelas.')
            ->assertSee('Perbaiki berkas');

        // Halaman tagihan menampilkan form unggah ulang
        $this->actingAs($peserta)
            ->get(route('peserta.tagihan', $registration))
            ->assertOk()
            ->assertSee('Perbaikan &amp; Unggah Ulang Berkas', false);

        // Peserta lain tidak boleh unggah ulang
        $this->actingAs($otherPeserta)
            ->post(route('peserta.reupload', $registration), [])
            ->assertForbidden();

        // Kirim tanpa file ditolak
        $this->actingAs($peserta)
            ->post(route('peserta.reupload', $registration), [])
            ->assertSessionHasErrors('berkas');

        // Unggah ulang KTM valid -> hapus berkas lama, reset status ke menunggu
        $newFile = UploadedFile::fake()->create('ktm-baru.pdf', 120, 'application/pdf');
        $this->actingAs($peserta)
            ->post(route('peserta.reupload', $registration), [
                'ktm' => [$member->id => $newFile],
            ])
            ->assertRedirect(route('peserta.tagihan', $registration))
            ->assertSessionHas('ok');

        $registration->refresh();
        $member->refresh();
        $this->assertSame('menunggu', $registration->file_status);
        $this->assertNull($registration->note);
        $this->assertNull($registration->verified_by);
        $this->assertNull($registration->verified_at);
        $this->assertNotSame($oldKtmPath, $member->ktm_path);
        $this->assertFalse(Storage::disk('local')->exists($oldKtmPath));
        $this->assertTrue(Storage::disk('local')->exists($member->ktm_path));

        // Bersihkan berkas uji
        Storage::disk('local')->delete($member->ktm_path);

        // Saat status sudah bukan ditolak, reupload ditolak
        $this->actingAs($peserta)
            ->post(route('peserta.reupload', $registration), [
                'ktm' => [$member->id => UploadedFile::fake()->create('lagi.pdf', 50, 'application/pdf')],
            ])
            ->assertSessionHasErrors('berkas');
    }

    public function test_change_password_without_fonnte_uses_current_password_fallback(): void
    {
        config(['himasi.fonnte_token' => '']);
        $user = $this->makeUser('peserta');

        $this->actingAs($user)
            ->get(route('password.change'))
            ->assertOk()
            ->assertSee('Ganti password');

        // Password saat ini salah -> ditolak
        $this->actingAs($user)
            ->post(route('password.change.update'), [
                'current_password' => 'SalahBanget1',
                'password' => 'PasswordBaru99',
                'password_confirmation' => 'PasswordBaru99',
            ])
            ->assertSessionHasErrors('current_password');

        // Password saat ini benar -> berhasil diperbarui
        $this->actingAs($user)
            ->post(route('password.change.update'), [
                'current_password' => 'Password123',
                'password' => 'PasswordBaru99',
                'password_confirmation' => 'PasswordBaru99',
            ])
            ->assertRedirect(route('password.change'))
            ->assertSessionHas('ok');

        $this->assertTrue(Hash::check('PasswordBaru99', $user->fresh()->password));
    }

    public function test_change_password_and_forgot_password_with_fonnte_otp_and_throttling(): void
    {
        config(['himasi.fonnte_token' => 'test-fonnte-token']);
        Queue::fake();
        Cache::flush();

        $user = $this->makeUser('peserta');

        // 1. Minta OTP Ganti Password -> job terenkripsi diantrekan & OTP di-hash di Cache
        $this->actingAs($user)
            ->postJson(route('password.change.otp'))
            ->assertOk()
            ->assertJson(['ok' => true, 'retry_after' => OtpThrottleService::COOLDOWN_SECONDS]);

        $sentCode = null;
        Queue::assertPushed(SendWhatsAppOtpJob::class, function (SendWhatsAppOtpJob $job) use ($user, &$sentCode) {
            $this->assertInstanceOf(ShouldQueue::class, $job);
            $this->assertInstanceOf(ShouldBeEncrypted::class, $job);
            $this->assertSame($user->phone, $job->phone);
            if (preg_match('/\*(\d{6})\*/', $job->message, $m)) {
                $sentCode = $m[1];
            }
            return true;
        });
        $this->assertNotNull($sentCode);

        // Pastikan cache menyimpan hash, bukan kode plaintext
        $cached = Cache::get(WhatsAppOtpService::PURPOSE_CHANGE . ':' . $user->id);
        $this->assertIsArray($cached);
        $this->assertNotSame($sentCode, $cached['hash']);
        $this->assertTrue(Hash::check($sentCode, $cached['hash']));

        // 2. Permintaan ulang dalam cooldown 60 detik -> 429
        $this->actingAs($user)
            ->postJson(route('password.change.otp'))
            ->assertStatus(429);

        // 3. Salah 1 kali -> tries bertambah tanpa memperpanjang expires_at
        $originalExpiresAt = $cached['expires_at'];
        $wrongCode = $sentCode === '000000' ? '111111' : '000000';
        $this->actingAs($user)
            ->post(route('password.change.update'), [
                'current_password' => 'Password123',
                'otp' => $wrongCode,
                'password' => 'BaruAman2026',
                'password_confirmation' => 'BaruAman2026',
            ])
            ->assertSessionHasErrors('otp');

        $afterWrong = Cache::get(WhatsAppOtpService::PURPOSE_CHANGE . ':' . $user->id);
        $this->assertSame(1, $afterWrong['tries']);
        $this->assertSame($originalExpiresAt, $afterWrong['expires_at']);

        // 4. OTP benar -> ganti password sukses & cache OTP dihapus (sekali pakai)
        $this->actingAs($user)
            ->post(route('password.change.update'), [
                'current_password' => 'Password123',
                'otp' => $sentCode,
                'password' => 'BaruAman2026',
                'password_confirmation' => 'BaruAman2026',
            ])
            ->assertRedirect(route('password.change'))
            ->assertSessionHas('ok');

        $this->assertTrue(Hash::check('BaruAman2026', $user->fresh()->password));
        $this->assertNull(Cache::get(WhatsAppOtpService::PURPOSE_CHANGE . ':' . $user->id));

        // 5. Uji Guest Lupa Password via OTP WhatsApp (setelah logout & cooldown dibersihkan)
        auth()->logout();
        RateLimiter::clear('otp:cooldown:' . $user->phone);
        $forgotCode = null;
        Queue::fake();

        $this->post('/lupa-password', ['identifier' => $user->phone])
            ->assertRedirect(route('password.reset'))
            ->assertSessionHas('ok');

        Queue::assertPushed(SendWhatsAppOtpJob::class, function (SendWhatsAppOtpJob $job) use (&$forgotCode) {
            if (preg_match('/\*(\d{6})\*/', $job->message, $m)) {
                $forgotCode = $m[1];
            }
            return true;
        });
        $this->assertNotNull($forgotCode);

        // Salah 5 kali -> OTP hangus
        $badOtp = $forgotCode === '999999' ? '888888' : '999999';
        for ($i = 0; $i < 5; $i++) {
            $res = $this->from('/reset-password')->post('/reset-password', [
                'identifier' => $user->username,
                'otp' => $badOtp,
                'password' => 'ResetBaru2026',
                'password_confirmation' => 'ResetBaru2026',
            ]);
            $res->assertSessionHasErrors('otp');
            // SRS-NF-011: OTP tidak pernah dikembalikan ke old input
            $this->assertNull(session()->getOldInput('otp'));
        }
        $this->assertNull(Cache::get(WhatsAppOtpService::PURPOSE_FORGOT . ':' . $user->id));

        // Kirim ulang OTP lupa password & verifikasi sukses
        RateLimiter::clear('otp:cooldown:' . $user->phone);
        Queue::fake();
        $forgotCode2 = null;

        $this->post('/lupa-password', ['identifier' => $user->username])
            ->assertRedirect(route('password.reset'));

        Queue::assertPushed(SendWhatsAppOtpJob::class, function (SendWhatsAppOtpJob $job) use (&$forgotCode2) {
            if (preg_match('/\*(\d{6})\*/', $job->message, $m)) {
                $forgotCode2 = $m[1];
            }
            return true;
        });

        $this->post('/reset-password', [
            'identifier' => $user->username,
            'otp' => $forgotCode2,
            'password' => 'ResetBaru2026',
            'password_confirmation' => 'ResetBaru2026',
        ])->assertRedirect(route('login'))
          ->assertSessionHas('ok');

        $this->assertTrue(Hash::check('ResetBaru2026', $user->fresh()->password));
    }

    public function test_whatsapp_service_never_logs_otp_or_raw_provider_body(): void
    {
        config(['himasi.fonnte_token' => 'secret-token-test']);

        Http::fake([
            'https://api.fonnte.com/send' => Http::response([
                'status' => false,
                'reason' => 'SENSITIVE_BODY_ECHO_OTP_654321',
            ], 400),
        ]);

        Log::shouldReceive('warning')
            ->once()
            ->withArgs(function (string $message, array $context) {
                $serialized = $message . ' ' . json_encode($context);
                return ($context['http_status'] ?? null) === 400
                    && !str_contains($serialized, '654321')
                    && !str_contains($serialized, 'SENSITIVE_BODY_ECHO');
            });

        $wa = new Whatsapp();
        $this->assertFalse($wa->send('6281234567890', 'Kode OTP Anda 654321'));
    }

    private function makeUser(string $role = 'peserta', ?string $name = null): User
    {
        $user = User::create([
            'name' => $name ?: 'Test ' . ucfirst($role),
            'phone' => '628' . random_int(10000000000, 99999999999),
            'username' => 'st2_' . Str::lower(Str::random(10)),
            'password' => 'Password123',
        ]);
        $user->role = $role;
        $user->is_active = true;
        $user->save();
        return $user;
    }
}
