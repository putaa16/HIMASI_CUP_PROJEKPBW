@extends('layouts.app')
@section('title', 'Buat akun')
@section('isi')
<div class="content auth-page">
  <section class="panel auth-panel">
    <p class="auth-eyebrow">Bergabung ke kompetisi</p>
    <h1>Buat akun peserta</h1>

    <form method="post">
      @csrf
      <x-form-field name="name" label="Nama lengkap" type="text" />
      <x-form-field name="phone" label="Nomor WhatsApp" type="tel" />
      <x-form-field name="username" label="Username" type="text" />
      <x-form-field name="password" label="Password" type="password" />
      <x-form-field name="password_confirmation" label="Ulangi password" type="password" />
      <button class="btn" type="submit">Daftar</button>
    </form>

    <p>Sudah punya akun? <a href="{{ route('login') }}">Login</a></p>
  </section>
</div>
@endsection
