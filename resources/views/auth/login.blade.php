@extends('layouts.app')
@section('title', 'Login')
@section('isi')
<div class="content auth-page">
  <section class="panel auth-panel">
    <p class="auth-eyebrow">Selamat datang kembali</p>
    <h1>Masuk ke akun</h1>

    <x-alert />

    <form method="post">
      @csrf
      <x-form-field
        name="username"
        label="Username"
        type="text"
        autocomplete="username"
        minlength="4"
        maxlength="30"
        data-required-msg="Masukkan username akun Anda."
        placeholder="Masukkan username akun Anda"
      />
      <x-form-field
        name="password"
        label="Kata sandi"
        type="password"
        autocomplete="current-password"
        data-required-msg="Masukkan kata sandi akun Anda."
        placeholder="Masukkan kata sandi"
      />
      <button class="btn" type="submit">Masuk</button>
    </form>

    <p><a href="{{ route('password.forgot') }}">Lupa password?</a></p>
    <p>Belum punya akun? <a href="{{ route('register') }}">Daftar</a></p>
  </section>
</div>
@endsection
