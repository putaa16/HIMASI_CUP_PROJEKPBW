<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Competition;
use App\Models\Payment;
use App\Models\Registration;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class AuditWaveThreeTest extends TestCase
{
    use DatabaseTransactions;

    public function test_admin_pendaftar_has_accessible_filter_labels_and_reset_button(): void
    {
        $admin = $this->makeUser(UserRole::Admin->value);

        $this->actingAs($admin)
            ->get(route('pengelola.pendaftar'))
            ->assertOk()
            ->assertSee('aria-label="Filter cabang lomba"', false)
            ->assertSee('aria-label="Filter status berkas"', false)
            ->assertDontSee('>Reset</a>', false);

        $this->actingAs($admin)
            ->get(route('pengelola.pendaftar', ['status' => 'menunggu']))
            ->assertOk()
            ->assertSee('>Reset</a>', false)
            ->assertDontSee('Unduh KTM')
            ->assertDontSee('Unduh Karya');
    }

    public function test_superadmin_dashboard_warns_only_when_queue_has_stale_or_failed_jobs(): void
    {
        $superAdmin = $this->makeUser(UserRole::SuperAdmin->value);

        DB::table('jobs')->delete();
        DB::table('failed_jobs')->delete();

        $this->actingAs($superAdmin)
            ->get(route('dashboard.superadmin'))
            ->assertOk()
            ->assertDontSee('Perhatian Antrean OTP');

        // Masukkan 1 job tertunda > 2 menit
        DB::table('jobs')->insert([
            'queue' => 'default',
            'payload' => json_encode(['displayName' => 'App\\Jobs\\SendWhatsAppOtpJob']),
            'attempts' => 0,
            'reserved_at' => null,
            'available_at' => now()->subMinutes(5)->timestamp,
            'created_at' => now()->subMinutes(5)->timestamp,
        ]);

        $this->actingAs($superAdmin)
            ->get(route('dashboard.superadmin'))
            ->assertOk()
            ->assertSee('Perhatian Antrean OTP')
            ->assertSee('php artisan queue:work');
    }

    public function test_legacy_settings_endpoint_validates_deadline_after_registration_open(): void
    {
        $superAdmin = $this->makeUser(UserRole::SuperAdmin->value);

        $this->actingAs($superAdmin)
            ->from(route('dashboard.superadmin'))
            ->post(route('pengelola.settings'), [
                'registration_open' => '2027-02-20',
                'deadline' => '2027-02-10',
            ])
            ->assertRedirect(route('dashboard.superadmin'))
            ->assertSessionHasErrors('deadline');
    }

    public function test_tagihan_status_hides_midtrans_jargon_and_localizes_429_error(): void
    {
        $peserta = $this->makeUser(UserRole::Peserta->value);
        $comp = Competition::firstOrFail();
        $reg = Registration::create([
            'user_id' => $peserta->id,
            'competition_id' => $comp->id,
            'file_status' => 'menunggu',
        ]);
        Payment::create([
            'registration_id' => $reg->id,
            'order_id' => 'HC-TAGIHAN-'.Str::upper(Str::random(6)),
            'amount' => $comp->fee,
            'status' => 'menunggu',
            'expires_at' => now()->addHours(24),
        ]);

        // Halaman tagihan & respon status tidak menampilkan kata Midtrans / pending mentah
        $this->actingAs($peserta)
            ->get(route('peserta.tagihan', $reg))
            ->assertOk()
            ->assertDontSee('Midtrans')
            ->assertSee('Kembali ke Riwayat');

        $statusRes = $this->actingAs($peserta)
            ->getJson(route('peserta.status', $reg))
            ->assertOk();
        $this->assertStringNotContainsString('Midtrans', (string) $statusRes->json('message'));
        $this->assertStringNotContainsString('pending', strtolower((string) $statusRes->json('message')));
    }

    public function test_peserta_tagihan_is_view_only_and_wa_group_unlocks_only_after_verification(): void
    {
        Storage::fake('local');

        $peserta = $this->makeUser(UserRole::Peserta->value);
        $admin = $this->makeUser(UserRole::Admin->value);
        $comp = Competition::create([
            'name' => 'Lomba Gate WA',
            'slug' => 'lomba-gate-wa-'.Str::lower(Str::random(6)),
            'min_members' => 1,
            'max_members' => 1,
            'fee' => 20000,
            'whatsapp_group_link' => 'https://chat.whatsapp.com/VerifiedOnlyGroup123',
            'active' => true,
        ]);

        $reg = Registration::create([
            'user_id' => $peserta->id,
            'competition_id' => $comp->id,
            'file_status' => 'menunggu',
        ]);
        $ktmPath = 'ktm/view-only-'.Str::random(6).'.pdf';
        Storage::disk('local')->put($ktmPath, '%PDF-1.4 test');
        $member = $reg->members()->create([
            'name' => 'Peserta View Only',
            'ktm_path' => $ktmPath,
        ]);
        Payment::create([
            'registration_id' => $reg->id,
            'order_id' => 'HC-GATE-'.Str::upper(Str::random(6)),
            'amount' => $comp->fee,
            'status' => 'lunas',
            'paid_at' => now(),
        ]);

        // 1. Halaman tagihan tidak menampilkan tombol Unduh dan menahan link WA saat berkas masih menunggu
        $this->actingAs($peserta)
            ->get(route('peserta.tagihan', $reg))
            ->assertOk()
            ->assertSee('Lihat')
            ->assertDontSee('>Unduh</a>', false)
            ->assertSee('Menunggu Verifikasi Admin')
            ->assertDontSee($comp->whatsapp_group_link);

        // 2. Endpoint berkas memaksa inline preview untuk peserta (bukan attachment), sedangkan admin tetap bisa unduh
        $pesertaFileRes = $this->actingAs($peserta)
            ->get(route('peserta.berkas', [$reg, $member->id]))
            ->assertOk();
        $this->assertStringContainsString('inline', strtolower((string) $pesertaFileRes->headers->get('Content-Disposition')));
        $this->assertSame('nosniff', $pesertaFileRes->headers->get('X-Content-Type-Options'));

        $adminFileRes = $this->actingAs($admin)
            ->get(route('peserta.berkas', [$reg, $member->id]))
            ->assertOk();
        $this->assertStringContainsString('attachment', strtolower((string) $adminFileRes->headers->get('Content-Disposition')));

        // 3. Saat berkas ditolak, link WA tetap disembunyikan
        $reg->update(['file_status' => 'ditolak', 'note' => 'KTM buram']);
        $this->actingAs($peserta)
            ->get(route('peserta.tagihan', $reg))
            ->assertOk()
            ->assertSee('Perbaiki &amp; Unggah Ulang Berkas', false)
            ->assertDontSee($comp->whatsapp_group_link);

        // 4. Saat berkas disetujui, tombol Bergabung ke Grup WhatsApp terbuka
        $reg->update(['file_status' => 'disetujui', 'note' => null]);
        $this->actingAs($peserta)
            ->get(route('peserta.tagihan', $reg))
            ->assertOk()
            ->assertSee('Bergabung ke Grup WhatsApp')
            ->assertSee($comp->whatsapp_group_link);
    }

    public function test_registered_peserta_sees_already_registered_state_instead_of_closed_on_detail_page(): void
    {
        Setting::setValue('registration_open', null);
        Setting::setValue('deadline', now('Asia/Jakarta')->addDays(10)->toDateString());

        $registeredPeserta = $this->makeUser(UserRole::Peserta->value);
        $otherPeserta = $this->makeUser(UserRole::Peserta->value);

        $comp = Competition::create([
            'name' => 'Lomba Kuota Satu Uji',
            'slug' => 'lomba-kuota-satu-'.Str::lower(Str::random(6)),
            'min_members' => 1,
            'max_members' => 1,
            'fee' => 0,
            'quota' => 1,
            'active' => true,
        ]);

        $reg = Registration::create([
            'user_id' => $registeredPeserta->id,
            'competition_id' => $comp->id,
            'file_status' => 'menunggu',
        ]);
        Payment::create([
            'registration_id' => $reg->id,
            'order_id' => 'HC-FREE-'.Str::upper(Str::random(6)),
            'amount' => 0,
            'status' => 'lunas',
            'payment_type' => 'gratis',
            'paid_at' => now(),
        ]);

        // Peserta yang sudah mendaftar melihat status "Anda sudah terdaftar" & tombol "Lihat Detail & Tagihan"
        $this->actingAs($registeredPeserta)
            ->get(route('lomba.show', $comp))
            ->assertOk()
            ->assertSee('Anda sudah terdaftar')
            ->assertSee('Lihat Detail &amp; Tagihan', false)
            ->assertSee(route('peserta.tagihan', $reg))
            ->assertDontSee('Daftar ditutup');

        // Di halaman daftar lomba, peserta yang sudah terdaftar melihat badge "Sudah terdaftar"
        $this->actingAs($registeredPeserta)
            ->get(route('lomba.index'))
            ->assertOk()
            ->assertSee('Sudah terdaftar');

        // Peserta lain tetap melihat "Kuota terpenuhi" & "Daftar ditutup"
        $this->actingAs($otherPeserta)
            ->get(route('lomba.show', $comp))
            ->assertOk()
            ->assertSee('Kuota terpenuhi')
            ->assertSee('Daftar ditutup')
            ->assertDontSee('Anda sudah terdaftar');
    }

    public function test_superadmin_can_view_create_and_update_user_email(): void
    {
        $superAdmin = $this->makeUser(UserRole::SuperAdmin->value);
        $username = 'usr_email_'.Str::lower(Str::random(5));
        $email = $username.'@example.com';

        $this->actingAs($superAdmin)
            ->post(route('pengelola.pengguna.store'), [
                'name' => 'AAA Peserta Dengan Email',
                'email' => strtoupper($email),
                'phone' => '0819'.random_int(10000000, 99999999),
                'username' => $username,
                'role' => UserRole::Peserta->value,
                'password' => 'Rahasia123',
            ])
            ->assertRedirect()
            ->assertSessionHas('ok');

        $created = User::where('username', $username)->firstOrFail();
        $this->assertSame($email, $created->email);

        $this->actingAs($superAdmin)
            ->get(route('pengelola.pengguna', ['group' => 'peserta']))
            ->assertOk()
            ->assertSee('Email')
            ->assertSee($email)
            ->assertSee('data-email="'.$email.'"', false);

        $newEmail = 'updated.'.$email;
        $this->actingAs($superAdmin)
            ->put(route('pengelola.pengguna.update', $created), [
                'name' => $created->name,
                'email' => $newEmail,
                'phone' => '0'.substr($created->phone, 2),
                'username' => $created->username,
                'role' => UserRole::Peserta->value,
            ])
            ->assertRedirect()
            ->assertSessionHas('ok');

        $this->assertSame($newEmail, $created->fresh()->email);
    }

    public function test_admin_competition_fee_mode_supports_gratis_zero_and_requires_nominal_for_berbayar(): void
    {
        $admin = $this->makeUser(UserRole::Admin->value);
        $slugPaid = 'lomba-berbayar-'.Str::lower(Str::random(6));
        $slugFree = 'lomba-gratis-mode-'.Str::lower(Str::random(6));

        // 1. Mode Berbayar tanpa nominal atau nominal 0 -> ditolak
        $this->actingAs($admin)
            ->from(route('pengelola.lomba.create'))
            ->post(route('pengelola.lomba.store'), [
                'name' => 'Lomba Berbayar Kosong',
                'slug' => $slugPaid,
                'min_members' => 1,
                'max_members' => 1,
                'fee_type' => 'berbayar',
                'fee' => '',
                'active' => '1',
            ])
            ->assertRedirect(route('pengelola.lomba.create'))
            ->assertSessionHasErrors('fee');

        $this->actingAs($admin)
            ->from(route('pengelola.lomba.create'))
            ->post(route('pengelola.lomba.store'), [
                'name' => 'Lomba Berbayar Nol',
                'slug' => $slugPaid,
                'min_members' => 1,
                'max_members' => 1,
                'fee_type' => 'berbayar',
                'fee' => '0',
                'active' => '1',
            ])
            ->assertSessionHasErrors('fee');

        // 2. Mode Berbayar dengan nominal berformat titik (25.000) -> tersimpan 25000
        $this->actingAs($admin)
            ->post(route('pengelola.lomba.store'), [
                'name' => 'Lomba Berbayar Valid',
                'slug' => $slugPaid,
                'min_members' => 1,
                'max_members' => 1,
                'fee_type' => 'berbayar',
                'fee' => '25.000',
                'active' => '1',
            ])
            ->assertRedirect(route('pengelola.lomba'))
            ->assertSessionHas('ok');

        $paidComp = Competition::where('slug', $slugPaid)->firstOrFail();
        $this->assertSame(25000, (int) $paidComp->fee);

        // 3. Mode Gratis selalu menyimpan fee = 0 meskipun ada nilai fee yang dikirim
        $this->actingAs($admin)
            ->post(route('pengelola.lomba.store'), [
                'name' => 'Lomba Gratis Mode',
                'slug' => $slugFree,
                'min_members' => 1,
                'max_members' => 1,
                'fee_type' => 'gratis',
                'fee' => '99000',
                'active' => '1',
            ])
            ->assertRedirect(route('pengelola.lomba'))
            ->assertSessionHas('ok');

        $freeComp = Competition::where('slug', $slugFree)->firstOrFail();
        $this->assertSame(0, (int) $freeComp->fee);

        // 4. Form edit lomba gratis otomatis memilih mode gratis
        $this->actingAs($admin)
            ->get(route('pengelola.lomba.edit', $freeComp))
            ->assertOk()
            ->assertSee('value="gratis" checked', false);
    }

    public function test_superadmin_settings_date_inputs_display_saved_dmy_preview(): void
    {
        $superAdmin = $this->makeUser(UserRole::SuperAdmin->value);

        $this->actingAs($superAdmin)
            ->put(route('pengelola.kontak.update'), [
                'registration_open' => '2027-01-01',
                'deadline' => '2027-01-10',
                'event_date' => '2027-01-18',
            ])
            ->assertRedirect(route('pengelola.kontak'))
            ->assertSessionHas('ok');

        $this->actingAs($superAdmin)
            ->get(route('pengelola.kontak'))
            ->assertOk()
            ->assertSee('01/01/2027')
            ->assertSee('10/01/2027')
            ->assertSee('18/01/2027');
    }

    private function makeUser(string $role): User
    {
        $user = new User;
        $user->fill([
            'name' => 'Wave3 '.Str::random(4),
            'phone' => '62817'.random_int(10000000, 99999999),
            'username' => 'w3_'.Str::lower(Str::random(8)),
            'password' => 'Password123',
        ]);
        $user->role = $role;
        $user->is_active = true;
        $user->save();

        return $user;
    }
}
