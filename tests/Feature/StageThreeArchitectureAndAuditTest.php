<?php

namespace Tests\Feature;

use App\Enums\{FileVerificationStatus, PaymentStatus, UserRole};
use App\Models\{ActivityLog, Competition, Member, PasswordResetRequest, Payment, Registration, Setting, User};
use App\Services\{OtpThrottleService, WhatsAppOtpService};
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\{Cache, Hash, Http, Queue, RateLimiter, Storage};
use Illuminate\Support\Str;
use Tests\TestCase;

class StageThreeArchitectureAndAuditTest extends TestCase
{
    use DatabaseTransactions;

    public function test_full_competitions_remain_visible_with_quota_notice_on_public_and_admin_pages(): void
    {
        Setting::setValue('registration_open', null);
        Setting::setValue('deadline', now('Asia/Jakarta')->addDays(10)->toDateString());

        $fullCompetition = Competition::create([
            'name' => 'Lomba Kuota Terpenuhi',
            'slug' => 'lomba-penuh-' . Str::lower(Str::random(6)),
            'min_members' => 1,
            'max_members' => 1,
            'quota' => 1,
            'active' => true,
        ]);
        $availableCompetition = Competition::create([
            'name' => 'Lomba Kuota Tersedia',
            'slug' => 'lomba-tersedia-' . Str::lower(Str::random(6)),
            'min_members' => 1,
            'max_members' => 1,
            'quota' => 2,
            'active' => true,
        ]);

        $registration = $fullCompetition->registrations()->create([
            'user_id' => $this->makeUser(UserRole::Peserta->value)->id,
        ]);
        Payment::create([
            'registration_id' => $registration->id,
            'order_id' => 'HC-' . Str::upper(Str::random(12)),
            'amount' => 35000,
            'status' => PaymentStatus::Menunggu->value,
            'expires_at' => now()->addHour(),
        ]);

        foreach ([route('home'), route('lomba.index')] as $route) {
            $response = $this->get($route)->assertOk();
            $response->assertSee($fullCompetition->name)
                ->assertSee($availableCompetition->name)
                ->assertSeeInOrder([$availableCompetition->name, $fullCompetition->name])
                ->assertSee('status-kuota-penuh')
                ->assertSee('competition-row--full')
                ->assertSee('Kuota terpenuhi');
        }

        $this->get(route('lomba.show', $fullCompetition))
            ->assertOk()
            ->assertSee('Kuota terpenuhi')
            ->assertSee('Daftar ditutup');

        $admin = $this->makeUser(UserRole::Admin->value);
        $response = $this->actingAs($admin)->get(route('pengelola.lomba'))->assertOk();
        $response->assertSee($fullCompetition->name)
            ->assertSee($availableCompetition->name)
            ->assertSeeInOrder([$availableCompetition->name, $fullCompetition->name])
            ->assertSee('status-kuota-penuh')
            ->assertSee('competition-row--full')
            ->assertSee('Kuota terpenuhi');
    }

    public function test_registration_enforces_quota_and_prevents_duplicate_and_logs_activity(): void
    {
        Storage::fake('local');
        Setting::setValue('registration_open', null);
        Setting::setValue('deadline', now('Asia/Jakarta')->addDays(10)->toDateString());

        $comp = Competition::create([
            'name' => 'Lomba Kuota Ketat',
            'slug' => 'lomba-kuota-' . Str::lower(Str::random(6)),
            'min_members' => 1,
            'max_members' => 1,
            'fee' => 35000,
            'quota' => 1,
            'needs_artwork' => true,
            'active' => true,
        ]);

        $peserta1 = $this->makeUser(UserRole::Peserta->value);
        $peserta2 = $this->makeUser(UserRole::Peserta->value);

        // Pendaftar pertama berhasil (mengisi kuota 1/1)
        $res1 = $this->actingAs($peserta1)
            ->post('/lomba/' . $comp->slug . '/daftar', [
                'nama' => ['Peserta Pertama'],
                'ktm' => [UploadedFile::fake()->create('ktm1.pdf', 120, 'application/pdf')],
                'karya' => UploadedFile::fake()->create('poster.png', 200, 'image/png'),
            ]);
        $res1->assertRedirect();

        $reg1 = Registration::where('user_id', $peserta1->id)
            ->where('competition_id', $comp->id)
            ->firstOrFail();

        $this->assertNotNull($reg1->registration_code);
        $this->assertNotNull($reg1->artwork_path);
        Storage::disk('local')->assertExists($reg1->artwork_path);
        $this->assertSame(1, $reg1->members()->count());
        $this->assertSame(PaymentStatus::Menunggu->value, $reg1->payment()->value('status'));

        // Pastikan tercatat di ActivityLog
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $peserta1->id,
            'action' => 'Mendaftar cabang lomba',
            'subject_type' => Registration::class,
            'subject_id' => $reg1->id,
        ]);

        // Pendaftar kedua ditolak karena kuota penuh (1/1)
        $this->actingAs($peserta2)
            ->from('/lomba/' . $comp->slug . '/daftar')
            ->post('/lomba/' . $comp->slug . '/daftar', [
                'nama' => ['Peserta Kedua'],
                'ktm' => [UploadedFile::fake()->create('ktm2.pdf', 120, 'application/pdf')],
                'karya' => UploadedFile::fake()->create('poster2.png', 200, 'image/png'),
            ])
            ->assertSessionHasErrors('umum');

        $this->assertSame(1, $comp->registrations()->count());

        // Naikkan kuota ke 2 -> peserta1 tetap tidak boleh daftar dua kali di lomba yang sama
        $comp->update(['quota' => 2]);
        $this->actingAs($peserta1)
            ->from('/lomba/' . $comp->slug . '/daftar')
            ->post('/lomba/' . $comp->slug . '/daftar', [
                'nama' => ['Peserta Pertama Ulang'],
                'ktm' => [UploadedFile::fake()->create('ktm1b.pdf', 120, 'application/pdf')],
                'karya' => UploadedFile::fake()->create('poster1b.png', 200, 'image/png'),
            ])
            ->assertSessionHasErrors('umum');

        $this->assertSame(1, $comp->registrations()->count());
    }

    public function test_activity_log_service_covers_critical_events_and_superadmin_logs_page(): void
    {
        $superAdmin = $this->makeUser(UserRole::SuperAdmin->value);
        $admin = $this->makeUser(UserRole::Admin->value);
        $peserta = $this->makeUser(UserRole::Peserta->value);

        // 1. Registrasi akun publik tercatat di activity_logs
        $newUsername = 'peserta_reg_' . Str::lower(Str::random(5));
        $newEmail = 'pendaftar.' . Str::lower(Str::random(8)) . '@example.com';
        $this->post('/daftar-akun', [
            'name' => 'Pendaftar Baru Log',
            'email' => $newEmail,
            'phone' => '0813' . random_int(10000000, 99999999),
            'username' => $newUsername,
            'password' => 'Rahasia123',
            'password_confirmation' => 'Rahasia123',
        ])->assertRedirect(route('login'));

        $registered = User::where('username', $newUsername)->firstOrFail();
        $this->assertSame($newEmail, $registered->email);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $registered->id,
            'action' => 'Registrasi akun peserta',
            'subject_type' => User::class,
            'subject_id' => $registered->id,
        ]);

        // 2. Login & Logout tercatat di activity_logs
        $this->post('/login', [
            'username' => $registered->username,
            'password' => 'Rahasia123',
        ])->assertRedirect(route('riwayat'));

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $registered->id,
            'action' => 'Login ke sistem',
        ]);

        $this->post('/logout')->assertRedirect(route('home'));
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $registered->id,
            'action' => 'Logout dari sistem',
        ]);

        // 3. Super Admin buat akun admin, ubah pengaturan, dan setujui reset password
        $staffUsername = 'ketua_log_' . Str::lower(Str::random(5));
        $this->actingAs($superAdmin)->post(route('pengelola.pengguna.store'), [
            'name' => 'Ketua Log',
            'phone' => '0817' . random_int(10000000, 99999999),
            'username' => $staffUsername,
            'password' => 'Rahasia123',
            'role' => UserRole::Ketua->value,
        ])->assertRedirect();

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $superAdmin->id,
            'action' => 'Menambah pengguna',
        ]);

        $this->actingAs($superAdmin)->post(route('pengelola.settings'), [
            'event_date' => '2026-12-28',
            'deadline' => '2026-12-20',
            'contacts' => 'Panitia HIMASI',
            'whatsapp_group' => 'https://chat.whatsapp.com/TestGlobalLog',
        ])->assertRedirect();

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $superAdmin->id,
            'action' => 'Memperbarui pengaturan acara',
        ]);

        $resetReq = PasswordResetRequest::create([
            'user_id' => $peserta->id,
            'session_hash' => hash('sha256', 'dummy-session'),
            'status' => 'pending',
        ]);
        $this->actingAs($superAdmin)
            ->post(route('pengelola.password-resets.approve', $resetReq))
            ->assertRedirect();

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $superAdmin->id,
            'action' => 'Menyetujui permohonan reset password',
            'subject_type' => PasswordResetRequest::class,
            'subject_id' => $resetReq->id,
        ]);

        // 4. Non-superadmin dilarang akses halaman Log Aktivitas (403)
        $this->actingAs($admin)->get(route('pengelola.logs'))->assertForbidden();
        $this->actingAs($peserta)->get(route('pengelola.logs'))->assertForbidden();

        // 5. Super Admin dapat melihat & memfilter halaman Log Aktivitas berpaginasi
        $this->actingAs($superAdmin)
            ->get(route('pengelola.logs', ['q' => 'Registrasi akun peserta', 'user_id' => $registered->id]))
            ->assertOk()
            ->assertSee('Log Aktivitas Sistem')
            ->assertSee('Registrasi akun peserta')
            ->assertSee($registered->username)
            ->assertDontSee('Memperbarui pengaturan acara');

        // 6. Active sidebar state terpasang di halaman log aktivitas
        $this->actingAs($superAdmin)
            ->get(route('pengelola.logs'))
            ->assertOk()
            ->assertSee('class="active" href="' . route('pengelola.logs') . '"', false);
    }

    public function test_ketua_recap_is_read_only_with_verified_paid_remaining_quota_and_filters(): void
    {
        $ketua = $this->makeUser(UserRole::Ketua->value);
        $peserta1 = $this->makeUser(UserRole::Peserta->value, 'Siti Ketua Filter');
        $peserta2 = $this->makeUser(UserRole::Peserta->value, 'Budi Lainnya');

        $comp1 = Competition::create([
            'name' => 'UI UX Challenge Tahap 3',
            'slug' => 'ui-ux-t3-' . Str::lower(Str::random(5)),
            'min_members' => 1,
            'max_members' => 3,
            'fee' => 50000,
            'quota' => 10,
            'active' => true,
        ]);
        $comp2 = Competition::create([
            'name' => 'Mobile Legends Tahap 3',
            'slug' => 'ml-t3-' . Str::lower(Str::random(5)),
            'min_members' => 5,
            'max_members' => 5,
            'fee' => 75000,
            'quota' => 16,
            'active' => true,
        ]);

        $reg1 = Registration::create([
            'user_id' => $peserta1->id,
            'competition_id' => $comp1->id,
            'team_name' => 'Tim Desain Unggul',
            'file_status' => FileVerificationStatus::Disetujui->value,
        ]);
        Payment::create([
            'registration_id' => $reg1->id,
            'order_id' => 'HC-KETUA-' . Str::upper(Str::random(6)),
            'amount' => $comp1->fee,
            'status' => PaymentStatus::Lunas->value,
            'paid_at' => now(),
        ]);

        $reg2 = Registration::create([
            'user_id' => $peserta2->id,
            'competition_id' => $comp2->id,
            'team_name' => 'Tim Esport',
            'file_status' => FileVerificationStatus::Menunggu->value,
        ]);
        Payment::create([
            'registration_id' => $reg2->id,
            'order_id' => 'HC-KETUA-' . Str::upper(Str::random(6)),
            'amount' => $comp2->fee,
            'status' => PaymentStatus::Menunggu->value,
            'expires_at' => now()->addHours(12),
        ]);

        // Rekap menampilkan kolom Terverifikasi, Lunas, Sisa Kuota (9 / 10)
        $this->actingAs($ketua)
            ->get(route('dashboard.ketua'))
            ->assertOk()
            ->assertSee('Terverifikasi')
            ->assertSee('Lunas')
            ->assertSee('Sisa Kuota')
            ->assertSee('9 / 10')
            ->assertSee('15 / 16')
            ->assertSee('Siti Ketua Filter')
            ->assertSee('Budi Lainnya');

        // Filter berdasarkan kategori & pencarian nama
        $this->actingAs($ketua)
            ->get(route('dashboard.ketua', ['lomba' => $comp1->id, 'q' => 'Siti']))
            ->assertOk()
            ->assertSee('Siti Ketua Filter')
            ->assertDontSee('Budi Lainnya');

        // Filter cepat Peserta Sah (Disetujui & Lunas) serta filter status berkas/bayar
        $this->actingAs($ketua)
            ->get(route('dashboard.ketua', ['sah' => 1]))
            ->assertOk()
            ->assertSee('Siti Ketua Filter')
            ->assertDontSee('Budi Lainnya');

        $this->actingAs($ketua)
            ->get(route('dashboard.ketua', ['berkas' => FileVerificationStatus::Menunggu->value, 'bayar' => PaymentStatus::Menunggu->value]))
            ->assertOk()
            ->assertSee('Budi Lainnya')
            ->assertDontSee('Siti Ketua Filter');

        // Ketua tetap read-only: dilarang mengubah lomba atau memverifikasi berkas
        $this->actingAs($ketua)
            ->post(route('pengelola.verifikasi', $reg1), ['file_status' => 'disetujui'])
            ->assertForbidden();

        // Ketua dapat mengekspor laporan pelaksanaan ke Excel (.xls) khusus Peserta Sah
        $xlsResponse = $this->actingAs($ketua)
            ->get(route('dashboard.ketua.export', ['format' => 'xls', 'sah' => 1]));
        $xlsResponse->assertOk();
        $this->assertStringContainsString('application/vnd.ms-excel', (string) $xlsResponse->headers->get('Content-Type'));
        $xlsContent = $xlsResponse->streamedContent();
        $this->assertStringContainsString('Ringkasan &amp; Rekap', $xlsContent);
        $this->assertStringContainsString('Daftar Peserta', $xlsContent);
        $this->assertStringContainsString('Hanya Peserta Sah', $xlsContent);
        $this->assertStringContainsString('Siti Ketua Filter', $xlsContent);
        $this->assertStringNotContainsString('Budi Lainnya', $xlsContent);

        // Ketua dapat membuka tampilan laporan PDF siap cetak khusus Peserta Sah
        $this->actingAs($ketua)
            ->get(route('dashboard.ketua.export', ['format' => 'pdf', 'sah' => 1]))
            ->assertOk()
            ->assertSee('Laporan Pelaksanaan HIMASI-Cup')
            ->assertSee('Hanya Peserta Sah')
            ->assertSee('Siti Ketua Filter')
            ->assertDontSee('Budi Lainnya');

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $ketua->id,
            'action' => 'Mengekspor laporan pelaksanaan',
        ]);

        // Role lain (Peserta, Admin, Bendahara) dilarang mengakses ekspor Ketua Pelaksana
        $this->actingAs($peserta1)->get(route('dashboard.ketua.export'))->assertForbidden();
        $this->actingAs($this->makeUser(UserRole::Admin->value))->get(route('dashboard.ketua.export'))->assertForbidden();
        $this->actingAs($this->makeUser(UserRole::Bendahara->value))->get(route('dashboard.ketua.export'))->assertForbidden();
    }

    public function test_private_file_access_authorization_for_all_roles(): void
    {
        Storage::fake('local');
        Setting::setValue('registration_open', null);
        Setting::setValue('deadline', now('Asia/Jakarta')->addDays(10)->toDateString());

        $owner = $this->makeUser(UserRole::Peserta->value);
        $otherPeserta = $this->makeUser(UserRole::Peserta->value);
        $admin = $this->makeUser(UserRole::Admin->value);
        $ketua = $this->makeUser(UserRole::Ketua->value);
        $bendahara = $this->makeUser(UserRole::Bendahara->value);

        $comp = Competition::firstOrFail();
        $reg = Registration::create([
            'user_id' => $owner->id,
            'competition_id' => $comp->id,
            'file_status' => 'menunggu',
        ]);
        $ktmPath = 'ktm/auth-check-' . Str::random(6) . '.pdf';
        Storage::disk('local')->put($ktmPath, '%PDF-1.4 test');
        $member = Member::create([
            'registration_id' => $reg->id,
            'name' => 'Pemilik KTM',
            'ktm_path' => $ktmPath,
        ]);

        $url = route('peserta.berkas', ['registration' => $reg->id, 'type' => $member->id]);

        $this->actingAs($owner)->get($url)->assertOk();
        $this->actingAs($admin)->get($url)->assertOk();
        $this->actingAs($ketua)->get($url)->assertOk();
        $this->actingAs($otherPeserta)->get($url)->assertForbidden();
        $this->actingAs($bendahara)->get($url)->assertForbidden();
    }

    public function test_custom_error_pages_render_with_consistent_layout(): void
    {
        $peserta = $this->makeUser(UserRole::Peserta->value);

        $this->actingAs($peserta)
            ->get(route('dashboard.superadmin'))
            ->assertForbidden()
            ->assertSee('ERROR 403')
            ->assertSee('Akses tidak diizinkan');

        $this->get('/halaman-yang-tidak-ada-' . Str::random(8))
            ->assertNotFound()
            ->assertSee('ERROR 404')
            ->assertSee('Halaman tidak ditemukan');
    }

    public function test_midtrans_webhook_fraud_challenge_and_replay_idempotency(): void
    {
        $secret = 'Mid-stage3-secret-key';
        config([
            'himasi.midtrans_server_key' => $secret,
            'himasi.midtrans_signature_secret_key' => $secret,
        ]);

        $peserta = $this->makeUser(UserRole::Peserta->value);
        $comp = Competition::firstOrFail();
        $reg = Registration::create([
            'user_id' => $peserta->id,
            'competition_id' => $comp->id,
            'file_status' => 'menunggu',
        ]);
        $payment = Payment::create([
            'registration_id' => $reg->id,
            'order_id' => 'HC-STG3-' . Str::upper(Str::random(8)),
            'amount' => $comp->fee,
            'status' => PaymentStatus::Menunggu->value,
            'expires_at' => now()->addHours(24),
        ]);

        $gross = number_format($payment->amount, 2, '.', '');
        $sign = fn (string $code) => hash('sha512', $payment->order_id . $code . $gross . $secret);

        // 1. capture + fraud_status=challenge -> gagal
        $this->postJson(route('midtrans.webhook'), [
            'order_id' => $payment->order_id,
            'status_code' => '200',
            'gross_amount' => $gross,
            'signature_key' => $sign('200'),
            'transaction_status' => 'capture',
            'fraud_status' => 'challenge',
        ])->assertOk();

        $this->assertSame(PaymentStatus::Gagal->value, $payment->fresh()->status);

        // 2. settlement -> lunas + catat paid_at & activity_logs
        $this->postJson(route('midtrans.webhook'), [
            'order_id' => $payment->order_id,
            'status_code' => '200',
            'gross_amount' => $gross,
            'signature_key' => $sign('200'),
            'transaction_status' => 'settlement',
            'payment_type' => 'qris',
        ])->assertOk();

        $paid = $payment->fresh();
        $this->assertSame(PaymentStatus::Lunas->value, $paid->status);
        $this->assertNotNull($paid->paid_at);

        $paidAt = $paid->paid_at->toDateTimeString();

        // 3. Replay expire tidak boleh menurunkan status lunas atau mengubah paid_at
        $this->postJson(route('midtrans.webhook'), [
            'order_id' => $payment->order_id,
            'status_code' => '202',
            'gross_amount' => $gross,
            'signature_key' => $sign('202'),
            'transaction_status' => 'expire',
        ])->assertOk();

        $afterReplay = $payment->fresh();
        $this->assertSame(PaymentStatus::Lunas->value, $afterReplay->status);
        $this->assertSame($paidAt, $afterReplay->paid_at->toDateTimeString());

        $this->assertDatabaseHas('activity_logs', [
            'action' => 'Webhook pembayaran Midtrans',
            'subject_type' => Payment::class,
            'subject_id' => $payment->id,
        ]);
    }

    private function makeUser(string $role, ?string $name = null): User
    {
        $user = new User();
        $user->fill([
            'name' => $name ?? ('User ' . $role . ' ' . Str::random(4)),
            'phone' => '62815' . random_int(10000000, 99999999),
            'username' => 'u3_' . Str::lower(Str::random(8)),
            'password' => 'Password123',
        ]);
        $user->role = $role;
        $user->is_active = true;
        $user->save();

        return $user;
    }
}
