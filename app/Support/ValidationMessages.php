<?php

namespace App\Support;

/**
 * Kumpulan pesan validasi Bahasa Indonesia yang dipakai bersama oleh berbagai FormRequest.
 */
class ValidationMessages
{
    public const AUTH = [
        'required' => 'Kolom ini wajib diisi.',
        'max' => 'Jumlah karakter melebihi batas maksimal yang diperbolehkan.',
<<<<<<< HEAD
        'email.required' => 'Alamat email wajib diisi.',
        'email.email' => 'Masukkan alamat email dengan format yang valid.',
        'email.unique' => 'Alamat email ini sudah terdaftar pada akun lain.',
=======
        'name.min' => 'Nama lengkap harus terdiri dari minimal 2 karakter.',
>>>>>>> b7ba624b8cdac6465fc7e4d27d4563017bab5e82
        'username.unique' => 'Username ini sudah digunakan. Silakan pilih username lain.',
        'username.regex' => 'Username harus terdiri dari 4–30 karakter berupa huruf, angka, atau garis bawah (_).',
        'phone.required' => 'Masukkan nomor WhatsApp yang valid (contoh: 081234567890).',
        'phone.unique' => 'Nomor WhatsApp ini sudah terdaftar pada akun lain.',
        'password.required' => 'Kata sandi wajib diisi.',
        'password.min' => 'Kata sandi harus terdiri dari minimal 8 karakter.',
        'password.confirmed' => 'Konfirmasi kata sandi tidak cocok. Pastikan kedua kolom kata sandi diisi sama.',
        'password.letters' => 'Kata sandi harus mengandung minimal satu huruf (A–Z atau a–z).',
        'password.numbers' => 'Kata sandi harus mengandung minimal satu angka (0–9).',
    ];
}
