<?php

namespace App\Http\Requests\SuperAdmin;

use App\Support\Phone;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Validasi pengelolaan pengaturan sistem acara dan konten halaman Contact Person & FAQ oleh Super Admin.
 */
class UpdateContactPageRequest extends FormRequest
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
            'deadline' => $deadlineRules,
            'event_date' => ['nullable', 'date'],
            'whatsapp_group' => ['nullable', 'url', 'max:255'],
            'intro' => ['nullable', 'string', 'max:400'],
            'location' => ['nullable', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:150'],
            'people' => ['nullable', 'array', 'max:20'],
            'people.*.role' => ['required_with:people.*.name,people.*.phone', 'nullable', 'string', 'min:2', 'max:100'],
            'people.*.name' => ['required_with:people.*.role,people.*.phone', 'nullable', 'string', 'min:2', 'max:100'],
            'people.*.phone' => [
                'required_with:people.*.role,people.*.name',
                'nullable',
                'string',
                'max:30',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    $raw = trim((string) $value);
                    if ($raw !== '' && Phone::normalize($raw) === null) {
                        $fail('Nomor WhatsApp narahubung tidak valid (contoh: 0812-9000-1001).');
                    }
                },
            ],
            'faqs' => ['nullable', 'array', 'max:20'],
            'faqs.*.question' => ['required_with:faqs.*.answer', 'nullable', 'string', 'min:5', 'max:200'],
            'faqs.*.answer' => ['required_with:faqs.*.question', 'nullable', 'string', 'min:5', 'max:1000'],
            'cta_title' => ['nullable', 'string', 'max:120'],
            'cta_description' => ['nullable', 'string', 'max:300'],
        ];
    }

    public function messages(): array
    {
        return [
            'registration_open.date' => 'Format tanggal buka pendaftaran tidak valid.',
            'deadline.date' => 'Format tanggal batas pendaftaran tidak valid.',
            'deadline.after_or_equal' => 'Batas pendaftaran harus sama atau setelah tanggal buka pendaftaran.',
            'event_date.date' => 'Format tanggal acara tidak valid.',
            'whatsapp_group.url' => 'Masukkan tautan grup WhatsApp yang valid (diawali https:// atau http://).',
            'email.email' => 'Format alamat email resmi panitia tidak valid.',
            'people.max' => 'Jumlah narahubung maksimal 20 orang.',
            'people.*.role.required_with' => 'Divisi / bidang narahubung wajib diisi.',
            'people.*.role.min' => 'Divisi / bidang narahubung minimal 2 karakter.',
            'people.*.name.required_with' => 'Nama narahubung wajib diisi.',
            'people.*.name.min' => 'Nama narahubung minimal 2 karakter.',
            'people.*.phone.required_with' => 'Nomor WhatsApp narahubung wajib diisi.',
            'faqs.max' => 'Jumlah pertanyaan FAQ maksimal 20 item.',
            'faqs.*.question.required_with' => 'Pertanyaan FAQ wajib diisi.',
            'faqs.*.question.min' => 'Pertanyaan FAQ minimal 5 karakter.',
            'faqs.*.answer.required_with' => 'Jawaban FAQ wajib diisi.',
            'faqs.*.answer.min' => 'Jawaban FAQ minimal 5 karakter.',
            'max' => 'Jumlah karakter melebihi batas maksimal yang diperbolehkan.',
        ];
    }
}
