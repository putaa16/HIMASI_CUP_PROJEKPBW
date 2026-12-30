<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Competition;
use App\Models\Registration;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Tests\TestCase;

class AuditWaveTwoTest extends TestCase
{
    use DatabaseTransactions;

    public function test_name_min_length_and_indonesian_validation_messages(): void
    {
        $this->from(route('register'))
            ->post(route('register'), [
                'name' => 'A',
                'email' => 'pendek.'.Str::lower(Str::random(6)).'@example.com',
                'phone' => '0812'.random_int(10000000, 99999999),
                'username' => 'usr_'.Str::lower(Str::random(6)),
                'password' => 'Rahasia123',
                'password_confirmation' => 'Rahasia123',
            ])
            ->assertRedirect(route('register'))
            ->assertSessionHasErrors([
                'name' => 'Nama lengkap harus terdiri dari minimal 2 karakter.',
            ]);

        // Approval reset password menampilkan pesan Bahasa Indonesia jika username kosong
        $this->from(route('password.forgot'))
            ->post(route('password.forgot'), ['username' => ''])
            ->assertRedirect(route('password.forgot'))
            ->assertSessionHasErrors([
                'username' => 'Masukkan username akun Anda.',
            ]);
    }

    public function test_payment_and_status_routes_have_throttle_middleware(): void
    {
        $bayarRoute = Route::getRoutes()->getByName('peserta.bayar');
        $statusRoute = Route::getRoutes()->getByName('peserta.status');

        $this->assertNotNull($bayarRoute);
        $this->assertNotNull($statusRoute);
        $this->assertContains('throttle:15,1', $bayarRoute->gatherMiddleware());
        $this->assertContains('throttle:30,1', $statusRoute->gatherMiddleware());
    }

    public function test_search_escapes_sql_like_wildcards(): void
    {
        $ketua = $this->makeUser(UserRole::Ketua->value, 'Ketua Wildcard');
        $pesertaNormal = $this->makeUser(UserRole::Peserta->value, 'Andi Biasa');
        $pesertaUnderscore = $this->makeUser(UserRole::Peserta->value, 'Andi_Khusus');
        $comp = Competition::firstOrFail();

        Registration::create([
            'user_id' => $pesertaNormal->id,
            'competition_id' => $comp->id,
            'file_status' => 'menunggu',
        ]);
        Registration::create([
            'user_id' => $pesertaUnderscore->id,
            'competition_id' => $comp->id,
            'file_status' => 'menunggu',
        ]);

        // Pencarian literal "_" hanya boleh mencocokkan nama yang mengandung underscore
        $this->actingAs($ketua)
            ->get(route('dashboard.ketua', ['q' => 'Andi_Khusus']))
            ->assertOk()
            ->assertSee('Andi_Khusus')
            ->assertDontSee('Andi Biasa');

        $this->actingAs($ketua)
            ->get(route('dashboard.ketua', ['q' => '%']))
            ->assertOk()
            ->assertDontSee('Andi Biasa');
    }

    public function test_client_validation_attributes_are_rendered_on_forms(): void
    {
        $this->get(route('register'))
            ->assertOk()
            ->assertSee('pattern="(\+?62|0)8[0-9\s\-]{7,14}"', false);

        Setting::setValue('registration_open', null);
        Setting::setValue('deadline', now('Asia/Jakarta')->addDays(10)->toDateString());
        $peserta = $this->makeUser(UserRole::Peserta->value, 'Peserta Attr');
        $comp = Competition::where('active', true)->firstOrFail();

        $this->actingAs($peserta)
            ->get(route('lomba.form', $comp))
            ->assertOk()
            ->assertSee('data-max-kb="2048"', false)
            ->assertSee('maxlength="100"', false);
    }

    private function makeUser(string $role, string $name): User
    {
        $user = new User;
        $user->fill([
            'name' => $name,
            'phone' => '62818'.random_int(10000000, 99999999),
            'username' => 'w2_'.Str::lower(Str::random(8)),
            'password' => 'Password123',
        ]);
        $user->role = $role;
        $user->is_active = true;
        $user->save();

        return $user;
    }
}
