<?php

namespace App\Http\Requests\Auth;

use App\Support\Phone;
use App\Support\ValidationMessages;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

/**
 * Validasi pendaftaran akun peserta baru.
 */
class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $rawEmail = $this->input('email');

        $this->merge([
            'email' => is_string($rawEmail) ? mb_strtolower(trim($rawEmail)) : $rawEmail,
            'phone' => Phone::normalize($this->input('phone')),
        ]);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['required', 'unique:users'],
            'username' => ['required', 'regex:/^[A-Za-z0-9_]{4,30}$/', 'unique:users'],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ];
    }

    public function messages(): array
    {
        return ValidationMessages::AUTH;
    }
}
