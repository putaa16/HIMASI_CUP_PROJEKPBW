<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'event_date' => 'nullable|date',
            'deadline' => 'nullable|date',
            'contacts' => 'nullable|max:2000',
            'whatsapp_group' => 'nullable|url',
        ];
    }
}
