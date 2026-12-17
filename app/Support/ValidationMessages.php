<?php

namespace App\Support;

/**
 * Kumpulan pesan validasi Bahasa Indonesia yang dipakai bersama oleh berbagai FormRequest.
 */
class ValidationMessages
{
    public const AUTH = [
        'required' => 'Kolom ini wajib diisi.',
        'max' => 'Terlalu panjang.',
        'username.unique' => 'Username sudah dipakai.',
        'username.regex' => 'Pakai 4-30 huruf, angka, atau garis bawah.',
        'phone.required' => 'Isi nomor WhatsApp yang valid, contoh 081234567890.',
        'phone.unique' => 'Nomor ini sudah terdaftar.',
        'password.min' => 'Password minimal 8 karakter.',
        'password.confirmed' => 'Konfirmasi password tidak sama.',
        'password.letters' => 'Password harus berisi huruf.',
        'password.numbers' => 'Password harus berisi angka.',
    ];
}
