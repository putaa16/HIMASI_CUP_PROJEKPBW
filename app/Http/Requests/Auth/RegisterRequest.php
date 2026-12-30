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
        $this->merge([
            'phone' => Phone::normalize($this->input('phone')),
        ]);
    }

    public function rules(): array
    {
        return [
<<<<<<< HEAD
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
=======
            'name' => ['required', 'string', 'min:2', 'max:100'],
>>>>>>> b7ba624b8cdac6465fc7e4d27d4563017bab5e82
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
