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
        $deadlineRules = ['nullable', 'date'];
        if ($this->filled('registration_open')) {
            $deadlineRules[] = 'after_or_equal:registration_open';
        }

        return [
            'registration_open' => ['nullable', 'date'],
            'event_date' => ['nullable', 'date'],
            'deadline' => $deadlineRules,
            'contacts' => ['nullable', 'max:2000'],
            'whatsapp_group' => ['nullable', 'url', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'deadline.after_or_equal' => 'Batas pendaftaran harus sama atau setelah tanggal buka pendaftaran.',
            'whatsapp_group.url' => 'Masukkan tautan grup WhatsApp yang valid (diawali https:// atau http://).',
        ];
    }
}
