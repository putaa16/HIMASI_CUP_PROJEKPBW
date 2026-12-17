<?php

namespace App\Http\Requests\Admin;

use App\Models\Competition;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Validasi tambah dan ubah data cabang perlombaan oleh Admin.
 */
class SaveCompetitionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        /** @var Competition|null $lomba */
        $lomba = $this->route('lomba');

        $endRules = ['nullable', 'date'];
        if ($this->filled('registration_start')) {
            $endRules[] = 'after_or_equal:registration_start';
        }

        return [
            'name' => ['required', 'max:100'],
            'slug' => ['required', 'max:100', 'regex:/^[a-z0-9-]+$/', 'unique:competitions,slug,'.($lomba?->id ?? 'NULL')],
            'description' => ['nullable', 'max:2000'],
            'rules' => ['nullable', 'max:5000'],
            'min_members' => ['required', 'integer', 'min:1', 'max:12'],
            'max_members' => ['required', 'integer', 'min:1', 'max:12', 'gte:min_members'],
            'fee' => ['required', 'integer', 'min:0'],
            'quota' => ['nullable', 'integer', 'min:1'],
            'whatsapp_group_link' => ['nullable', 'url', 'max:255'],
            'registration_start' => ['nullable', 'date'],
            'registration_end' => $endRules,
            'needs_artwork' => ['nullable'],
            'active' => ['nullable'],
        ];
    }

    public function messages(): array
    {
        return [
            'slug.regex' => 'Slug hanya boleh berisi huruf kecil, angka, dan tanda hubung (-).',
            'max_members.gte' => 'Maksimum peserta tidak boleh kurang dari minimum peserta.',
            'registration_end.after_or_equal' => 'Tanggal tutup pendaftaran harus sama atau setelah tanggal buka.',
            'whatsapp_group_link.url' => 'Tautan grup WhatsApp harus berupa URL yang valid.',
        ];
    }
}
