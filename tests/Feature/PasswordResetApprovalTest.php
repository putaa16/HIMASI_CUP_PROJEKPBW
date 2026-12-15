<?php

namespace Tests\Feature;

use App\Models\PasswordResetRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class PasswordResetApprovalTest extends TestCase
{
    use DatabaseTransactions;

    public function test_superadmin_approval_grants_a_six_hour_reset_window(): void
    {
        $admin = $this->makeUser('super_admin');
        $user = $this->makeUser();
        $request = PasswordResetRequest::create([
            'user_id' => $user->id,
            'session_hash' => str_repeat('a', 64),
        ]);

        $this->actingAs($admin)
            ->post(route('pengelola.password-resets.approve', $request))
            ->assertRedirect();

        $request->refresh();
        $this->assertSame('approved', $request->status);
        $this->assertSame($admin->id, $request->reviewed_by);
        $this->assertTrue($request->expires_at->isFuture());
        $this->assertTrue($request->expires_at->lessThanOrEqualTo(now()->addHours(6)));
        $this->assertTrue($request->expires_at->greaterThan(now()->addHours(5)));
    }

    public function test_known_and_unknown_usernames_receive_the_same_request_confirmation(): void
    {
        $user = $this->makeUser();
        $confirmation = 'Jika username terdaftar, permohonan akan ditinjau superadmin. Gunakan browser yang sama setelah disetujui.';

        $this->post('/lupa-password', ['username' => $user->username])
            ->assertRedirect(route('password.reset'))
            ->assertSessionHas('ok', $confirmation);

        $request = PasswordResetRequest::where('user_id', $user->id)->firstOrFail();
        $this->assertSame('pending', $request->status);
        $this->assertSame(64, strlen($request->session_hash));

        $this->post('/lupa-password', ['username' => 'username_yang_tidak_ada'])
            ->assertRedirect(route('password.reset'))
            ->assertSessionHas('ok', $confirmation);
        $this->assertSame(1, PasswordResetRequest::where('user_id', $user->id)->count());
    }

    public function test_approval_from_another_browser_session_cannot_reset_password(): void
    {
        $user = $this->makeUser();
        $oldPassword = $user->password;
        PasswordResetRequest::create([
            'user_id' => $user->id,
            'session_hash' => str_repeat('b', 64),
            'status' => 'approved',
            'expires_at' => now()->addHours(6),
        ]);

        $this->from('/reset-password')->post('/reset-password', [
            'username' => $user->username,
            'password' => 'NewPassword123',
            'password_confirmation' => 'NewPassword123',
        ])->assertRedirect('/reset-password')
          ->assertSessionHasErrors('username');

        $this->assertSame($oldPassword, $user->fresh()->password);
    }

    private function makeUser(string $role = 'peserta'): User
    {
        $user = User::create([
            'name' => 'Reset Test',
            'phone' => '628'.random_int(10000000000, 99999999999),
            'username' => 'reset_'.Str::lower(Str::random(12)),
            'password' => Hash::make('OldPassword123'),
        ]);
        $user->forceFill(['role' => $role])->save();
        return $user;
    }
}
