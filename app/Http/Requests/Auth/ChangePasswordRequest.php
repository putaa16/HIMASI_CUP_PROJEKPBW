<?php

namespace App\Http\Requests\Auth;

use App\Services\WhatsAppOtpService;
use App\Support\ValidationMessages;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

/**
 * Validasi form ganti password untuk pengguna yang sudah login.
 */
class ChangePasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $otpEnabled = app(WhatsAppOtpService::class)->isConfigured();

        $rules = [
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', 'different:current_password', Password::min(8)->letters()->numbers()],
        ];

        if ($otpEnabled) {
            $rules['otp'] = ['required', 'digits:6'];
        }

        return $rules;
    }

    public function messages(): array
    {
        return array_merge(ValidationMessages::AUTH, [
            'current_password.current_password' => 'Kata sandi saat ini tidak sesuai.',
            'password.different' => 'Kata sandi baru harus berbeda dari kata sandi saat ini.',
            'otp.required' => 'Kode OTP wajib diisi.',
            'otp.digits' => 'Kode OTP harus terdiri dari 6 digit angka.',
        ]);
    }
}
