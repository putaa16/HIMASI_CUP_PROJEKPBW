<?php

namespace App\Http\Requests\Admin;

use App\Enums\FileVerificationStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validasi aksi verifikasi berkas pendaftaran (disetujui/ditolak) oleh Admin.
 */
class VerifyRegistrationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'file_status' => [
                'required',
                Rule::in([
                    FileVerificationStatus::Disetujui->value,
                    FileVerificationStatus::Ditolak->value,
                ]),
            ],
            'note' => ['nullable', 'required_if:file_status,ditolak', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'note.required_if' => 'Catatan penolakan wajib diisi saat menolak berkas.',
        ];
    }
}
