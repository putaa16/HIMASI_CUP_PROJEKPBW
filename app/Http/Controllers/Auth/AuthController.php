<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\User;
use App\Services\ActivityLogService;
use App\Support\ValidationMessages;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Controller autentikasi dasar pengguna (registrasi akun peserta, login, dan logout).
 */
class AuthController extends Controller
{
    public const MESSAGES = ValidationMessages::AUTH;

    public function __construct(private readonly ActivityLogService $activityLogs) {}

    public function register(RegisterRequest $request): RedirectResponse
    {
        $user = User::create($request->validated());

        $this->activityLogs->record(
            'Registrasi akun peserta',
            $user,
            $user->username.' ('.$user->phone.')',
            $user->id,
            $request
        );

        return redirect()->route('login')->with('ok', 'Akun berhasil dibuat. Silakan login.');
    }

    public function login(LoginRequest $request): RedirectResponse
    {
        if (! Auth::attempt($request->validated())) {
            return back()
                ->withErrors(['username' => 'Username atau password salah.'])
                ->onlyInput('username');
        }

        $user = $request->user();
        if ($user->is_active === false) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return back()
                ->withErrors(['username' => 'Akun Anda sedang dinonaktifkan oleh panitia.'])
                ->onlyInput('username');
        }

        $request->session()->regenerate();

        $this->activityLogs->record(
            'Login ke sistem',
            $user,
            $user->username.' ('.$user->role.')',
            $user->id,
            $request
        );

        return redirect()->route($user->dashboardRoute())
            ->with('ok', 'Login berhasil. Selamat datang kembali, '.$user->name.'!');
    }

    public function logout(Request $request): RedirectResponse
    {
        $user = $request->user();
        if ($user) {
            $this->activityLogs->record(
                'Logout dari sistem',
                $user,
                $user->username.' ('.$user->role.')',
                $user->id,
                $request
            );
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')
            ->with('ok', 'Anda telah berhasil keluar dari sistem.');
    }
}
