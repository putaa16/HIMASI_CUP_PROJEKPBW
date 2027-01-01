<?php

namespace Tests\Feature;

use App\Enums\PaymentStatus;
use App\Enums\UserRole;
use App\Models\Competition;
use App\Models\Member;
use App\Models\Registration;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class AuditWaveOneTest extends TestCase
{
    use DatabaseTransactions;

    public function test_file_preview_sets_nosniff_and_sandbox_csp_headers(): void
    {
        Storage::fake('local');

        $peserta = $this->makeUser(UserRole::Peserta->value);
        $comp = Competition::firstOrFail();
        $reg = Registration::create([
            'user_id' => $peserta->id,
            'competition_id' => $comp->id,
            'file_status' => 'menunggu',
        ]);

        $path = 'ktm/wave1-'.Str::random(6).'.pdf';
        Storage::disk('local')->put($path, '%PDF-1.4 test content');
        $member = Member::create([
            'registration_id' => $reg->id,
            'name' => 'Peserta Preview Aman',
            'ktm_path' => $path,
        ]);

        $response = $this->actingAs($peserta)
            ->get(route('peserta.berkas', ['registration' => $reg->id, 'type' => $member->id, 'preview' => 1]));

        $response->assertOk();
        $this->assertSame('nosniff', $response->headers->get('X-Content-Type-Options'));
        $this->assertStringContainsString('sandbox', (string) $response->headers->get('Content-Security-Policy'));
    }

    public function test_superadmin_password_or_role_change_invalidates_target_user_sessions(): void
    {
        $superAdmin = $this->makeUser(UserRole::SuperAdmin->value);
        $target = $this->makeUser(UserRole::Admin->value);
        $oldToken = $target->remember_token;

        DB::table('sessions')->insert([
            'id' => 'sess_wave1_'.Str::random(20),
            'user_id' => $target->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'PHPUnit',
            'payload' => base64_encode('test'),
            'last_activity' => now()->timestamp,
        ]);

        $this->actingAs($superAdmin)
            ->put(route('pengelola.pengguna.update', $target), [
                'name' => $target->name,
                'phone' => '0'.substr($target->phone, 2),
                'username' => $target->username,
                'role' => UserRole::Ketua->value,
                'password' => 'BaruAman999',
            ])
            ->assertRedirect()
            ->assertSessionHas('ok');

        $this->assertDatabaseMissing('sessions', ['user_id' => $target->id]);
        $this->assertNotSame($oldToken, $target->fresh()->remember_token);
    }

    public function test_business_rejections_use_error_flash_instead_of_ok_or_raw_422(): void
    {
        $superAdmin = $this->makeUser(UserRole::SuperAdmin->value);
        $peserta = $this->makeUser(UserRole::Peserta->value);

        // 1. Lomba ditutup -> redirect dengan flash 'error' (bukan 'ok')
        $closedComp = Competition::create([
            'name' => 'Lomba Tutup Uji',
            'slug' => 'lomba-tutup-'.Str::lower(Str::random(6)),
            'min_members' => 1,
            'max_members' => 1,
            'fee' => 25000,
            'active' => false,
        ]);

        $this->actingAs($peserta)
            ->get(route('lomba.form', $closedComp))
            ->assertRedirect(route('lomba.show', $closedComp))
            ->assertSessionHas('error')
            ->assertSessionMissing('ok');

        // 2. Hapus lomba yang sudah ada pendaftar -> tombol tampil "Arsipkan", aksi mengarsipkan (SoftDelete), riwayat tetap utuh
        $reg = Registration::create([
            'user_id' => $peserta->id,
            'competition_id' => $closedComp->id,
            'file_status' => 'menunggu',
        ]);

        // Lomba tanpa pendaftar menampilkan tombol "Hapus", lomba dengan pendaftar menampilkan tombol "Arsipkan"
        $emptyComp = Competition::create([
            'name' => 'Lomba Kosong Hapus',
            'slug' => 'lomba-kosong-'.Str::lower(Str::random(6)),
            'min_members' => 1,
            'max_members' => 1,
            'fee' => 25000,
            'active' => false,
        ]);

        $this->actingAs($superAdmin)
            ->get(route('pengelola.lomba'))
            ->assertOk()
            ->assertSee('Arsipkan')
            ->assertSee('Konfirmasi Arsipkan Lomba')
            ->assertSee('Konfirmasi Hapus Lomba')
            ->assertSee('>Hapus</button>', false);

        $this->actingAs($superAdmin)
            ->from(route('pengelola.lomba'))
            ->delete(route('pengelola.lomba.hapus', $closedComp))
            ->assertRedirect(route('pengelola.lomba'))
            ->assertSessionHas('ok');

        $this->assertSoftDeleted('competitions', ['id' => $closedComp->id]);
        $this->assertSame($closedComp->name, $reg->fresh()->competition->name);

        // Tidak muncul di daftar aktif, muncul di tab Arsip, dan bisa dipulihkan
        $this->actingAs($superAdmin)
            ->get(route('pengelola.lomba', ['view' => 'archived']))
            ->assertOk()
            ->assertSee($closedComp->name)
            ->assertSee('Pulihkan');

        $this->actingAs($superAdmin)
            ->post(route('pengelola.lomba.pulihkan', $closedComp->id))
            ->assertRedirect(route('pengelola.lomba'))
            ->assertSessionHas('ok');

        $this->assertNotSoftDeleted('competitions', ['id' => $closedComp->id]);

        // Lomba tanpa pendaftar dihapus permanen
        $this->actingAs($superAdmin)
            ->from(route('pengelola.lomba'))
            ->delete(route('pengelola.lomba.hapus', $emptyComp))
            ->assertRedirect(route('pengelola.lomba'))
            ->assertSessionHas('ok');

        $this->assertDatabaseMissing('competitions', ['id' => $emptyComp->id]);

        // 3. Menonaktifkan / menghapus akun Super Admin -> redirect back dengan flash 'error'
        $this->actingAs($superAdmin)
            ->from(route('pengelola.pengguna'))
            ->post(route('pengelola.pengguna.toggle', $superAdmin))
            ->assertRedirect(route('pengelola.pengguna'))
            ->assertSessionHas('error');

        $this->actingAs($superAdmin)
            ->from(route('pengelola.pengguna'))
            ->delete(route('pengelola.pengguna.hapus', $superAdmin))
            ->assertRedirect(route('pengelola.pengguna'))
            ->assertSessionHas('error');
    }

    public function test_free_competition_marks_payment_paid_immediately_without_midtrans(): void
    {
        Storage::fake('local');
        Setting::setValue('registration_open', null);
        Setting::setValue('deadline', now('Asia/Jakarta')->addDays(10)->toDateString());

        $peserta = $this->makeUser(UserRole::Peserta->value);
        $freeComp = Competition::create([
            'name' => 'Lomba Gratis Uji',
            'slug' => 'lomba-gratis-'.Str::lower(Str::random(6)),
            'min_members' => 1,
            'max_members' => 1,
            'fee' => 0,
            'quota' => 50,
            'active' => true,
        ]);

        $this->actingAs($peserta)
            ->post('/lomba/'.$freeComp->slug.'/daftar', [
                'nama' => ['Peserta Gratis'],
                'ktm' => [UploadedFile::fake()->create('ktm.pdf', 100, 'application/pdf')],
            ])
            ->assertRedirect()
            ->assertSessionHas('ok');

        $reg = Registration::where('user_id', $peserta->id)
            ->where('competition_id', $freeComp->id)
            ->firstOrFail();

        $payment = $reg->paidPayment()->first();
        $this->assertNotNull($payment);
        $this->assertSame(PaymentStatus::Lunas->value, $payment->status);
        $this->assertSame('gratis', $payment->payment_type);
        $this->assertSame(0, (int) $payment->amount);
        $this->assertNotNull($payment->paid_at);
    }

    private function makeUser(string $role): User
    {
        $user = new User;
        $user->fill([
            'name' => 'Wave1 '.Str::random(4),
            'phone' => '62819'.random_int(10000000, 99999999),
            'username' => 'w1_'.Str::lower(Str::random(8)),
            'password' => 'Password123',
        ]);
        $user->role = $role;
        $user->is_active = true;
        $user->remember_token = Str::random(60);
        $user->save();

        return $user;
    }
}
