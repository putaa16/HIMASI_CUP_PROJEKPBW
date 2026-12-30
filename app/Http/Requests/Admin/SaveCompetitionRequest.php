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

    protected function prepareForValidation(): void
    {
        $feeType = $this->input('fee_type');
        $rawFee = $this->input('fee');

        if ($feeType === 'gratis') {
            $this->merge(['fee' => 0]);

            return;
        }

        if (is_string($rawFee)) {
            $digits = preg_replace('/\D+/', '', $rawFee);
            $this->merge(['fee' => $digits === '' ? null : (int) $digits]);
        }
    }

    public function rules(): array
    {
        /** @var Competition|null $lomba */
        $lomba = $this->route('lomba');
        $isPaid = $this->input('fee_type') === 'berbayar';

        return [
            'name' => ['required', 'max:100'],
            'slug' => ['required', 'max:100', 'regex:/^[a-z0-9-]+$/', 'unique:competitions,slug,'.($lomba?->id ?? 'NULL')],
            'description' => ['nullable', 'max:2000'],
            'rules' => ['nullable', 'max:5000'],
            'min_members' => ['required', 'integer', 'min:1', 'max:12'],
            'max_members' => ['required', 'integer', 'min:1', 'max:12', 'gte:min_members'],
            'fee_type' => ['nullable', 'in:gratis,berbayar'],
            'fee' => $isPaid ? ['required', 'integer', 'min:1'] : ['required', 'integer', 'min:0'],
            'quota' => ['nullable', 'integer', 'min:1'],
            'whatsapp_group_link' => ['nullable', 'url', 'max:255'],
            'needs_artwork' => ['nullable'],
            'active' => ['nullable'],
        ];
    }

    public function messages(): array
    {
        return [
            'slug.regex' => 'Slug hanya boleh berisi huruf kecil, angka, dan tanda hubung (-).',
            'max_members.gte' => 'Maksimum peserta tidak boleh kurang dari minimum peserta.',
            'fee.required' => 'Nominal biaya pendaftaran wajib diisi untuk lomba berbayar.',
            'fee.integer' => 'Nominal biaya pendaftaran harus berupa angka yang valid.',
            'fee.min' => 'Nominal biaya pendaftaran untuk lomba berbayar minimal Rp1.',
            'whatsapp_group_link.url' => 'Tautan grup WhatsApp harus berupa URL yang valid.',
        ];
    }
}
