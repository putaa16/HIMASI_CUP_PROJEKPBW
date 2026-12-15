<?php

namespace App\Http\Controllers\Auth;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\ActivityLogService;
use App\Support\Phone;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;

class AuthController extends Controller
{
    public const MESSAGES = [
        'required' => 'Kolom ini wajib diisi.',
        'max' => 'Terlalu panjang.',
        'username.unique' => 'Username sudah dipakai.',
        'username.regex' => 'Pakai 4-30 huruf, angka, atau garis bawah.',
        'phone.required' => 'Isi nomor WhatsApp yang valid, contoh 081234567890.',
        'phone.unique' => 'Nomor ini sudah terdaftar.',
        'password.min' => 'Password minimal 8 karakter.',
        'password.confirmed' => 'Konfirmasi password tidak sama.',
        'password.letters' => 'Password harus berisi huruf.',
        'password.numbers' => 'Password harus berisi angka.',
    ];

    public function __construct(private readonly ActivityLogService $activityLogs) {}

    public function register(Request $r)
    {
        $r->merge(['phone' => Phone::normalize($r->input('phone'))]);
        $data = $r->validate([
            'name' => 'required|string|max:100',
            'phone' => 'required|unique:users',
            'username' => ['required', 'regex:/^[A-Za-z0-9_]{4,30}$/', 'unique:users'],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ], self::MESSAGES);

        $user = User::create($data);

        $this->activityLogs->record(
            'Registrasi akun peserta',
            $user,
            $user->username . ' (' . $user->phone . ')',
            $user->id,
            $r
        );

        return redirect()->route('login')->with('ok', 'Akun berhasil dibuat. Silakan login.');
    }

    public function login(Request $r)
    {
        $data = $r->validate([
            'username' => 'required|string',
            'password' => 'required|string',
        ], self::MESSAGES);

        if (!Auth::attempt($data)) {
            return back()->withErrors(['username' => 'Username atau password salah.'])->onlyInput('username');
        }

        $user = $r->user();
        if ($user->is_active === false) {
            Auth::logout();
            $r->session()->invalidate();
            $r->session()->regenerateToken();

            return back()->withErrors(['username' => 'Akun Anda sedang dinonaktifkan oleh panitia.'])->onlyInput('username');
        }

        $r->session()->regenerate();

        $this->activityLogs->record(
            'Login ke sistem',
            $user,
            $user->username . ' (' . $user->role . ')',
            $user->id,
            $r
        );

        $role = UserRole::tryFrom((string) $user->role) ?? UserRole::Peserta;

        return redirect()->route($role->dashboardRoute());
    }

    public function logout(Request $r)
    {
        $user = $r->user();
        if ($user) {
            $this->activityLogs->record(
                'Logout dari sistem',
                $user,
                $user->username . ' (' . $user->role . ')',
                $user->id,
                $r
            );
        }

        Auth::logout();
        $r->session()->invalidate();
        $r->session()->regenerateToken();

        return redirect()->route('home');
    }
}
