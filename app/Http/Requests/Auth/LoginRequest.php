<?php

namespace App\Http\Requests\Auth;

use App\Support\ValidationMessages;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Validasi form login pengguna.
 */
class LoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'username' => ['required', 'string'],
            'password' => ['required', 'string'],
        ];
    }

    public function messages(): array
    {
        return ValidationMessages::AUTH;
    }
}
