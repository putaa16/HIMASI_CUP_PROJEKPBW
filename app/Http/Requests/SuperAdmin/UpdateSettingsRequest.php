<?php

namespace App\Http\Requests\SuperAdmin;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validasi pembaruan pengaturan global acara oleh Super Admin.
 */
class UpdateSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'event_date' => ['nullable', 'date'],
            'deadline' => ['nullable', 'date'],
            'contacts' => ['nullable', 'max:2000'],
            'whatsapp_group' => ['nullable', 'url'],
        ];
    }
}
