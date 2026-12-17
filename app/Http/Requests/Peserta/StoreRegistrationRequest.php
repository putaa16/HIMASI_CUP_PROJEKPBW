<?php

namespace App\Http\Requests\Peserta;

use App\Models\Competition;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Validasi formulir pendaftaran cabang lomba oleh Peserta.
 */
class StoreRegistrationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        /** @var Competition $lomba */
        $lomba = $this->route('lomba');

        $rules = [
            'team_name' => $lomba->max_members > 1 ? 'required|string|max:60' : 'nullable',
        ];

        for ($i = 0; $i < $lomba->max_members; $i++) {
            $isRequired = $i < $lomba->min_members;
            $rules["nama.{$i}"] = ($isRequired ? 'required' : "nullable|required_with:ktm.{$i}").'|string|max:100';
            $rules["ktm.{$i}"] = ($isRequired ? 'required' : "nullable|required_with:nama.{$i}").'|file|mimes:jpg,jpeg,png,pdf|max:2048';
        }

        if ($lomba->needs_artwork) {
            $rules['karya'] = 'required|file|mimes:jpg,jpeg,png,pdf|max:10240';
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'required' => 'Wajib diisi.',
            'required_with' => 'Lengkapi nama dan KTM anggota ini.',
            'mimes' => 'Gunakan JPG, PNG, atau PDF.',
            'max' => 'Melebihi batas ukuran atau panjang.',
            'uploaded' => 'Berkas gagal diunggah, cek ukurannya.',
        ];
    }
}
