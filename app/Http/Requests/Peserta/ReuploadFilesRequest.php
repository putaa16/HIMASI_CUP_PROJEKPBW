<?php

namespace App\Http\Requests\Peserta;

use App\Models\Registration;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Validasi unggah ulang berkas KTM/karya saat pendaftaran ditolak panitia.
 */
class ReuploadFilesRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Registration $registration */
        $registration = $this->route('registration');

        return $this->user() !== null && $registration->user_id === $this->user()->id;
    }

    public function rules(): array
    {
        /** @var Registration $registration */
        $registration = $this->route('registration');
        $registration->loadMissing(['competition', 'members']);

        $rules = [];
        foreach ($registration->members as $member) {
            $rules["ktm.{$member->id}"] = 'nullable|file|mimes:jpg,jpeg,png,pdf|max:2048';
        }

        if ($registration->competition->needs_artwork) {
            $rules['karya'] = 'nullable|file|mimes:jpg,jpeg,png,pdf|max:10240';
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'mimes' => 'Format berkas harus JPG, PNG, atau PDF.',
            'max' => 'Ukuran berkas melebihi batas maksimal (KTM maks. 2 MB, karya maks. 10 MB).',
            'uploaded' => 'Berkas gagal diunggah, periksa ukuran berkas Anda.',
        ];
    }
}
