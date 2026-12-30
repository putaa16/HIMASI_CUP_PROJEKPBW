@extends('layouts.app')
@section('title', 'Buat akun')
@section('isi')
<div class="content auth-page">
  <section class="panel auth-panel">
    <p class="auth-eyebrow">Bergabung ke kompetisi</p>
    <h1>Buat akun peserta</h1>

    <form method="post" autocomplete="off" data-prevent-prefill="1">
      @csrf
      <x-form-field
        name="name"
        label="Nama lengkap"
        type="text"
        autocomplete="name"
        minlength="2"
        maxlength="100"
        data-required-msg="Masukkan nama lengkap Anda."
        placeholder="Nama lengkap sesuai identitas"
      />
      <x-form-field
        name="email"
        label="Email"
        type="email"
        autocomplete="email"
        maxlength="255"
        data-required-msg="Alamat email wajib diisi."
        data-validity-msg="Masukkan alamat email dengan format yang valid."
        placeholder="nama@gmail.com"
      />
      <x-form-field
        name="phone"
        label="Nomor WhatsApp"
        type="tel"
        autocomplete="tel"
        pattern="(\+?62|0)[0-9\s\-]{8,15}"
        data-required-msg="Masukkan nomor WhatsApp yang aktif."
        data-validity-msg="Masukkan nomor WhatsApp yang valid (contoh: 081234567890)."
        placeholder="Contoh: 081234567890"
      />
      <x-form-field
        name="username"
        label="Username"
        type="text"
        autocomplete="username"
        minlength="4"
        maxlength="30"
        pattern="[A-Za-z0-9_]{4,30}"
        data-required-msg="Username wajib diisi."
        data-validity-msg="Username harus terdiri dari 4–30 karakter berupa huruf, angka, atau garis bawah (_)."
        placeholder="4–30 huruf, angka, atau garis bawah"
        :data-had-old="old('username') !== null ? '1' : '0'"
      />
      <x-form-field
        name="password"
        label="Kata sandi"
        type="password"
        autocomplete="new-password"
        minlength="8"
        pattern="(?=.*[A-Za-z])(?=.*\d).{8,}"
        data-required-msg="Kata sandi wajib diisi."
        data-validity-msg="Kata sandi minimal 8 karakter dan wajib mengandung kombinasi huruf serta angka."
        placeholder="Minimal 8 karakter kombinasi huruf & angka"
      />
      <x-password-strength target="password" confirm-target="password_confirmation" />
      <x-form-field
        name="password_confirmation"
        label="Konfirmasi kata sandi"
        type="password"
        autocomplete="new-password"
        data-match="password"
        data-required-msg="Ulangi kata sandi untuk konfirmasi."
        placeholder="Ketik ulang kata sandi"
      />
      <button class="btn" type="submit">Daftar</button>
    </form>

    <p>Sudah punya akun? <a href="{{ route('login') }}">Login</a></p>
  </section>
</div>
@endsection
