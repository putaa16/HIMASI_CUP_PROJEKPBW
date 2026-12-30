<?php

namespace App\Http\Requests\SuperAdmin;

use App\Enums\UserRole;
use App\Models\User;
use App\Support\Phone;
use App\Support\ValidationMessages;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * Validasi tambah dan ubah data akun pengguna oleh Super Admin.
 */
class SaveUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $rawEmail = $this->input('email');
        $normalizedEmail = is_string($rawEmail) ? mb_strtolower(trim($rawEmail)) : $rawEmail;

        $this->merge([
            'email' => $normalizedEmail === '' ? null : $normalizedEmail,
            'phone' => Phone::normalize($this->input('phone')),
        ]);
    }

    public function rules(): array
    {
        /** @var User|null $user */
        $user = $this->route('user');

        return [
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'email' => ['nullable', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user?->id)],
            'phone' => ['required', 'string', 'max:16', 'unique:users,phone,'.($user?->id ?? 'NULL')],
            'username' => ['required', 'regex:/^[A-Za-z0-9_]{4,30}$/', 'unique:users,username,'.($user?->id ?? 'NULL')],
            'role' => ['required', Rule::in(UserRole::values())],
            'password' => [$user ? 'nullable' : 'required', Password::min(8)->letters()->numbers()],
        ];
    }

    public function messages(): array
    {
        return ValidationMessages::AUTH;
    }
}
