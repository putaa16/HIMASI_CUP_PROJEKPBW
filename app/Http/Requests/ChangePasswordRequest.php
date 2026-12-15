<?php

namespace App\Http\Requests;

use App\Http\Controllers\Auth\AuthController;
use App\Services\WhatsAppOtpService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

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
        return array_merge(AuthController::MESSAGES, [
            'current_password.current_password' => 'Password saat ini tidak sesuai.',
            'password.different' => 'Password baru harus berbeda dari password saat ini.',
            'otp.required' => 'Kode OTP wajib diisi.',
            'otp.digits' => 'Kode OTP harus terdiri dari 6 digit angka.',
        ]);
    }
}
