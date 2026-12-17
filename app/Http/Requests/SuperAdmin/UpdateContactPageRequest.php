<?php

namespace App\Http\Requests\SuperAdmin;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validasi pengelolaan konten halaman publik Contact Person & FAQ oleh Super Admin.
 */
class UpdateContactPageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'intro' => ['nullable', 'string', 'max:400'],
            'location' => ['nullable', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:150'],
            'people' => ['nullable', 'array', 'max:20'],
            'people.*.role' => ['nullable', 'string', 'max:100'],
            'people.*.name' => ['nullable', 'string', 'max:100'],
            'people.*.phone' => ['nullable', 'string', 'max:30'],
            'faqs' => ['nullable', 'array', 'max:20'],
            'faqs.*.question' => ['nullable', 'string', 'max:200'],
            'faqs.*.answer' => ['nullable', 'string', 'max:1000'],
            'cta_title' => ['nullable', 'string', 'max:120'],
            'cta_description' => ['nullable', 'string', 'max:300'],
        ];
    }

    public function messages(): array
    {
        return [
            'email.email' => 'Format alamat email resmi panitia tidak valid.',
            'max' => 'Jumlah karakter melebihi batas maksimal yang diperbolehkan.',
        ];
    }
}
