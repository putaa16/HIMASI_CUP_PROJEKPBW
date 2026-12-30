<?php

namespace Tests\Feature;

use App\Models\{Competition, Payment, Registration, User};
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\{Http, Schema, Storage};
use Illuminate\Support\Str;
use Tests\TestCase;

class StageOneStabilizationTest extends TestCase
{
    use DatabaseTransactions;

    public function test_live_match_feature_and_table_are_removed(): void
    {
        $this->assertFalse(Schema::hasTable('match_results'));
        $this->get('/')->assertOk();
        $this->get('/live-status')->assertNotFound();

        $admin = $this->makeUser('admin');
        $this->actingAs($admin)->get('/pengelola/pertandingan')->assertNotFound();
    }

    public function test_superadmin_can_create_staff_role_with_normalized_phone(): void
    {
        $superAdmin = $this->makeUser('super_admin');
        $username = 'bendahara_' . Str::lower(Str::random(6));
        $rawPhone = '0819' . random_int(10000000, 99999999);

        $this->actingAs($superAdmin)
            ->post(route('pengelola.pengguna.store'), [
                'name' => 'Bendahara Baru',
                'institution' => 'HIMASI',
                'phone' => $rawPhone,
                'username' => $username,
                'password' => 'Rahasia123',
                'role' => 'bendahara',
            ])
            ->assertRedirect();

        $created = User::where('username', $username)->firstOrFail();
        $this->assertSame('bendahara', $created->role);
        $this->assertSame('62' . substr($rawPhone, 1), $created->phone);
        $this->assertTrue($created->is_active);
    }

    public function test_inactive_user_cannot_login_or_access_protected_routes(): void
    {
        $user = $this->makeUser('peserta', false);

        $this->from('/login')->post('/login', [
            'username' => $user->username,
            'password' => 'Password123',
        ])->assertRedirect('/login')
          ->assertSessionHasErrors('username');

        $this->assertGuest();

        $this->actingAs($user)
            ->get(route('riwayat'))
            ->assertRedirect(route('login'));
    }

    public function test_non_peserta_cannot_access_peserta_only_routes(): void
    {
        $admin = $this->makeUser('admin');
        $comp = Competition::firstOrFail();

        $this->actingAs($admin)->get(route('riwayat'))->assertForbidden();
        $this->actingAs($admin)->get(route('lomba.form', $comp))->assertForbidden();
    }

    public function test_retry_payment_creates_new_order_id_and_preserves_failed_history(): void
    {
        config([
            'himasi.midtrans_server_key' => 'SB-Mid-server-test-key',
            'himasi.midtrans_snap_url' => 'https://app.sandbox.midtrans.com/snap/v1/transactions',
        ]);

        Http::fake([
            'https://app.sandbox.midtrans.com/snap/v1/transactions' => Http::response([
                'token' => 'snap-token-retry-123',
                'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v4/redirection/retry-123',
            ], 201),
        ]);

        [$peserta, $registration, $oldPayment] = $this->makeRegistrationWithPayment('gagal');

        $this->actingAs($peserta)
            ->post(route('peserta.bayar', $registration))
            ->assertRedirect('https://app.sandbox.midtrans.com/snap/v4/redirection/retry-123');

        $this->assertSame(2, $registration->payments()->count());
        $newPayment = $registration->payment()->firstOrFail();
        $this->assertNotSame($oldPayment->order_id, $newPayment->order_id);
        $this->assertSame('menunggu', $newPayment->status);
        $this->assertSame('gagal', $oldPayment->fresh()->status);
    }

    public function test_midtrans_webhook_security_mapping_and_idempotency(): void
    {
        $serverKey = 'Mid-server-api-only-key';
        $signatureSecret = 'Mid-server-signature-secret-key';
        config([
            'himasi.midtrans_server_key' => $serverKey,
            'himasi.midtrans_signature_secret_key' => $signatureSecret,
        ]);

        [$peserta, $registration, $payment] = $this->makeRegistrationWithPayment('menunggu');
        $grossAmount = number_format($payment->amount, 2, '.', '');

        // 1. Signature salah (atau pakai serverKey padahal signatureSecret berbeda) -> 403
        $this->postJson(route('midtrans.webhook'), [
            'order_id' => $payment->order_id,
            'status_code' => '200',
            'gross_amount' => $grossAmount,
            'signature_key' => hash('sha512', $payment->order_id . '200' . $grossAmount . $serverKey),
            'transaction_status' => 'settlement',
        ])->assertForbidden();

        // 2. Nominal dimanipulasi -> 400
        $wrongAmount = '1000.00';
        $this->postJson(route('midtrans.webhook'), [
            'order_id' => $payment->order_id,
            'status_code' => '200',
            'gross_amount' => $wrongAmount,
            'signature_key' => hash('sha512', $payment->order_id . '200' . $wrongAmount . $signatureSecret),
            'transaction_status' => 'settlement',
        ])->assertStatus(400);

        // 3. Settlement valid (pakai Signature Secret Key) -> lunas + simpan gateway_payload
        $validSig = hash('sha512', $payment->order_id . '200' . $grossAmount . $signatureSecret);
        $this->postJson(route('midtrans.webhook'), [
            'order_id' => $payment->order_id,
            'status_code' => '200',
            'gross_amount' => $grossAmount,
            'signature_key' => $validSig,
            'transaction_status' => 'settlement',
            'transaction_id' => 'TXN-OK-001',
            'payment_type' => 'qris',
            'fraud_status' => 'accept',
        ])->assertOk();

        $payment->refresh();
        $this->assertSame('lunas', $payment->status);
        $this->assertNotNull($payment->paid_at);
        $this->assertSame('TXN-OK-001', $payment->transaction_id);
        $this->assertIsArray($payment->gateway_payload);
        $originalPaidAt = $payment->paid_at->toIso8601String();

        // Sebelum berkas diverifikasi admin, tombol WA masih terkunci dan link WA tidak bocor
        $waUrl = $registration->competition->whatsappGroupUrl();
        $this->actingAs($peserta)
            ->get(route('peserta.tagihan', $registration))
            ->assertOk()
            ->assertSee('Menunggu Verifikasi Admin')
            ->assertDontSee($waUrl);

        // Setelah berkas disetujui admin, link grup WA muncul di halaman tagihan peserta
        $registration->update(['file_status' => 'disetujui']);
        $this->actingAs($peserta)
            ->get(route('peserta.tagihan', $registration))
            ->assertOk()
            ->assertSee('Bergabung ke Grup WhatsApp')
            ->assertSee($waUrl);

        // 4. Replay cancel pada transaksi yang sudah lunas -> tetap lunas (idempoten)
        $this->postJson(route('midtrans.webhook'), [
            'order_id' => $payment->order_id,
            'status_code' => '200',
            'gross_amount' => $grossAmount,
            'signature_key' => $validSig,
            'transaction_status' => 'cancel',
        ])->assertOk();

        $payment->refresh();
        $this->assertSame('lunas', $payment->status);
        $this->assertSame($originalPaidAt, $payment->paid_at->toIso8601String());

        // 5. Expire -> kedaluwarsa, capture deny -> gagal
        [, , $expPayment] = $this->makeRegistrationWithPayment('menunggu');
        $expAmount = number_format($expPayment->amount, 2, '.', '');
        $this->postJson(route('midtrans.webhook'), [
            'order_id' => $expPayment->order_id,
            'status_code' => '200',
            'gross_amount' => $expAmount,
            'signature_key' => hash('sha512', $expPayment->order_id . '200' . $expAmount . $signatureSecret),
            'transaction_status' => 'expire',
        ])->assertOk();
        $this->assertSame('kedaluwarsa', $expPayment->fresh()->status);

        [, , $fraudPayment] = $this->makeRegistrationWithPayment('menunggu');
        $fraudAmount = number_format($fraudPayment->amount, 2, '.', '');
        $this->postJson(route('midtrans.webhook'), [
            'order_id' => $fraudPayment->order_id,
            'status_code' => '200',
            'gross_amount' => $fraudAmount,
            'signature_key' => hash('sha512', $fraudPayment->order_id . '200' . $fraudAmount . $signatureSecret),
            'transaction_status' => 'capture',
            'fraud_status' => 'deny',
        ])->assertOk();
        $this->assertSame('gagal', $fraudPayment->fresh()->status);
    }

    public function test_admin_verification_records_verifier_and_file_download_checks_existence(): void
    {
        $admin = $this->makeUser('admin');
        $otherPeserta = $this->makeUser('peserta');
        [$peserta, $registration] = $this->makeRegistrationWithPayment('lunas');

        // Buat 1 member dengan file fisik dan 1 member dengan file hilang
        $path = 'ktm/test-' . Str::random(8) . '.png';
        Storage::disk('local')->put($path, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII='));
        $memberOk = $registration->members()->create(['name' => 'Anggota Valid', 'ktm_path' => $path]);
        $memberMissing = $registration->members()->create(['name' => 'Anggota Hilang', 'ktm_path' => 'ktm/tidak-ada.png']);

        // Admin & pemilik bisa unduh; peserta lain ditolak 403; file hilang -> 404
        $this->actingAs($admin)->get(route('peserta.berkas', [$registration, $memberOk->id]))->assertOk();
        $this->actingAs($peserta)->get(route('peserta.berkas', [$registration, $memberOk->id]))->assertOk();
        $this->actingAs($otherPeserta)->get(route('peserta.berkas', [$registration, $memberOk->id]))->assertForbidden();
        $this->actingAs($admin)->get(route('peserta.berkas', [$registration, $memberMissing->id]))->assertNotFound();

        Storage::disk('local')->delete($path);

        // Tolak tanpa catatan -> validation error
        $this->actingAs($admin)
            ->post(route('pengelola.verifikasi', $registration), [
                'file_status' => 'ditolak',
                'note' => '',
            ])
            ->assertSessionHasErrors('note');

        // Setujui -> mencatat verified_by & verified_at
        $this->actingAs($admin)
            ->post(route('pengelola.verifikasi', $registration), [
                'file_status' => 'disetujui',
            ])
            ->assertRedirect();

        $registration->refresh();
        $this->assertSame('disetujui', $registration->file_status);
        $this->assertSame($admin->id, $registration->verified_by);
        $this->assertNotNull($registration->verified_at);
    }

    public function test_status_endpoint_syncs_settlement_from_midtrans_sandbox_get_status_api(): void
    {
        config([
            'himasi.midtrans_server_key' => 'SB-Mid-server-sync-key',
            'himasi.midtrans_api_url' => 'https://api.sandbox.midtrans.com/v2',
        ]);

        [$peserta, $registration, $payment] = $this->makeRegistrationWithPayment('menunggu');
        $payment->update(['snap_token' => 'snap-token-abc']);

        Http::fake([
            'https://api.sandbox.midtrans.com/v2/' . urlencode($payment->order_id) . '/status' => Http::response([
                'status_code' => '200',
                'transaction_id' => 'TXN-SYNC-001',
                'order_id' => $payment->order_id,
                'gross_amount' => number_format($payment->amount, 2, '.', ''),
                'payment_type' => 'qris',
                'transaction_status' => 'settlement',
                'fraud_status' => 'accept',
            ], 200),
        ]);

        $this->actingAs($peserta)
            ->getJson(route('peserta.status', $registration))
            ->assertOk()
            ->assertJson(['status' => 'lunas']);

        $payment->refresh();
        $this->assertSame('lunas', $payment->status);
        $this->assertSame('TXN-SYNC-001', $payment->transaction_id);
        $this->assertNotNull($payment->paid_at);
    }

    public function test_snap_popup_json_returns_token_for_modal(): void
    {
        config([
            'himasi.midtrans_server_key' => 'Mid-server-popup-test',
            'himasi.midtrans_client_key' => 'Mid-client-popup-test',
            'himasi.midtrans_snap_url' => 'https://app.sandbox.midtrans.com/snap/v1/transactions',
        ]);

        [$peserta, $registration, $payment] = $this->makeRegistrationWithPayment('menunggu');
        $payment->update([
            'snap_token' => 'existing-snap-token',
            'snap_url' => 'https://app.sandbox.midtrans.com/snap/v4/redirection/existing',
        ]);

        $this->actingAs($peserta)
            ->postJson(route('peserta.bayar', $registration))
            ->assertOk()
            ->assertJson([
                'token' => 'existing-snap-token',
                'order_id' => $payment->order_id,
            ]);

        $this->actingAs($peserta)
            ->post('/tagihan/' . $registration->id . '/ganti-metode')
            ->assertNotFound();
    }

    public function test_status_sync_detects_settlement_even_on_earlier_payment_attempt(): void
    {
        config([
            'himasi.midtrans_server_key' => 'Mid-server-fallback-test',
            'himasi.midtrans_api_url' => 'https://api.sandbox.midtrans.com/v2',
        ]);

        [$peserta, $registration, $earlierPayment] = $this->makeRegistrationWithPayment('gagal');
        $earlierPayment->update(['snap_token' => 'earlier-snap-token']);

        $newerPayment = Payment::create([
            'registration_id' => $registration->id,
            'order_id' => 'HC-NEWER-' . Str::upper(Str::random(8)),
            'amount' => $earlierPayment->amount,
            'status' => 'menunggu',
            'snap_token' => 'newer-snap-token',
            'expires_at' => now()->addHours(24),
        ]);

        Http::fake([
            'https://api.sandbox.midtrans.com/v2/' . urlencode($newerPayment->order_id) . '/status' => Http::response([
                'status_code' => '404',
                'status_message' => "Transaction doesn't exist.",
            ], 200),
            'https://api.sandbox.midtrans.com/v2/' . urlencode($earlierPayment->order_id) . '/status' => Http::response([
                'status_code' => '200',
                'transaction_id' => 'TXN-EARLIER-OK',
                'order_id' => $earlierPayment->order_id,
                'gross_amount' => number_format($earlierPayment->amount, 2, '.', ''),
                'payment_type' => 'qris',
                'transaction_status' => 'settlement',
                'fraud_status' => 'accept',
            ], 200),
        ]);

        $this->actingAs($peserta)
            ->getJson(route('peserta.status', $registration))
            ->assertOk()
            ->assertJson(['status' => 'lunas']);

        $this->assertSame('lunas', $earlierPayment->fresh()->status);
    }

    public function test_sandbox_snap_409_fallback_syncs_lunas_only_in_sandbox(): void
    {
        config([
            'himasi.midtrans_server_key' => 'SB-Mid-server-snap-fallback',
            'himasi.midtrans_is_production' => false,
            'himasi.midtrans_api_url' => 'https://api.sandbox.midtrans.com/v2',
            'himasi.midtrans_snap_url' => 'https://app.sandbox.midtrans.com/snap/v1/transactions',
        ]);

        [$peserta, $registration, $payment] = $this->makeRegistrationWithPayment('menunggu');
        $payment->update(['snap_token' => 'snap-tok-409-ok']);

        Http::fake([
            'https://api.sandbox.midtrans.com/v2/' . urlencode($payment->order_id) . '/status' => Http::response([
                'status_code' => '404',
                'status_message' => "Transaction doesn't exist.",
            ], 200),
            'https://app.sandbox.midtrans.com/snap/v1/transactions/snap-tok-409-ok' => Http::response([
                'error_messages' => ['transaction has been succeed'],
                'locale' => 'en',
            ], 409),
        ]);

        // Di Sandbox -> harus terdeteksi lunas
        $this->actingAs($peserta)
            ->getJson(route('peserta.status', $registration))
            ->assertOk()
            ->assertJson(['status' => 'lunas']);

        $this->assertSame('lunas', $payment->fresh()->status);

        // Di Production -> fallback 409 tidak boleh aktif
        config(['himasi.midtrans_is_production' => true]);
        [$pesertaProd, $regProd, $payProd] = $this->makeRegistrationWithPayment('menunggu');
        $payProd->update(['snap_token' => 'snap-tok-409-prod']);

        Http::fake([
            'https://api.sandbox.midtrans.com/v2/' . urlencode($payProd->order_id) . '/status' => Http::response([
                'status_code' => '404',
                'status_message' => "Transaction doesn't exist.",
            ], 200),
            'https://app.sandbox.midtrans.com/snap/v1/transactions/snap-tok-409-prod' => Http::response([
                'error_messages' => ['transaction has been succeed'],
            ], 409),
        ]);

        $this->actingAs($pesertaProd)
            ->getJson(route('peserta.status', $regProd))
            ->assertOk()
            ->assertJson(['status' => 'menunggu']);
    }

    private function makeUser(string $role = 'peserta', bool $active = true): User
    {
        $user = User::create([
            'name' => 'Test ' . ucfirst($role),
            'phone' => '628' . random_int(10000000000, 99999999999),
            'username' => 'tst_' . Str::lower(Str::random(10)),
            'password' => 'Password123',
        ]);
        $user->role = $role;
        $user->is_active = $active;
        $user->save();
        return $user;
    }

    private function makeRegistrationWithPayment(string $status): array
    {
        $peserta = $this->makeUser('peserta');
        $comp = Competition::firstOrFail();

        $registration = Registration::create([
            'user_id' => $peserta->id,
            'competition_id' => $comp->id,
            'team_name' => $comp->max_members > 1 ? 'Tim Test' : null,
            'file_status' => 'menunggu',
        ]);

        $payment = Payment::create([
            'registration_id' => $registration->id,
            'order_id' => 'HC-TEST-' . Str::upper(Str::random(10)),
            'amount' => $comp->fee,
            'status' => $status,
            'paid_at' => $status === 'lunas' ? now() : null,
            'expires_at' => $status === 'menunggu' ? now()->addHours(24) : now()->subHour(),
        ]);

        return [$peserta, $registration, $payment];
    }
}
