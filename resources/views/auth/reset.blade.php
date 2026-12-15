@extends('layouts.app')
@section('title','Password baru')
@section('isi')
<div class="content auth-page">
  <section class="panel auth-panel">
    <p class="auth-eyebrow">Amankan kembali akun</p>
    <h1>Password baru</h1>
    @if(session('ok'))<div class="notice success" role="status">{{ session('ok') }}</div>@endif
    @if($errors->any())<div class="notice error" role="alert">{{ $errors->first() }}</div>@endif

    @if($otpEnabled)
      <form method="post" action="{{ route('password.reset') }}">
        @csrf
        <label for="identifier">Username atau Nomor WhatsApp</label>
        <input id="identifier" name="identifier" type="text" value="{{ old('identifier', session('otp_identifier')) }}" required>
        @error('identifier')<p class="salah">{{ $message }}</p>@enderror

        <label for="otp">Kode OTP WhatsApp (6 digit)</label>
        <input id="otp" name="otp" type="text" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code" placeholder="Masukkan 6 digit kode OTP" required>
        @error('otp')<p class="salah">{{ $message }}</p>@enderror

        @include('auth.field',['n'=>'password','l'=>'Password baru','t'=>'password'])
        @include('auth.field',['n'=>'password_confirmation','l'=>'Ulangi password','t'=>'password'])
        <p style="color:var(--muted)">Kode OTP berlaku 5 menit (maks. 5 percobaan). Semua sesi aktif Anda akan keluar otomatis setelah password diganti.</p>
        <button class="btn" type="submit">Simpan password baru</button>
      </form>
      <p style="margin-top:16px">
        <a href="{{ route('password.forgot') }}">Kirim ulang kode OTP</a>
      </p>
    @else
      <form method="post" action="{{ route('password.reset') }}">
        @csrf
        @if($fonnteConfigured)<input type="hidden" name="mode" value="approval">@endif
        @include('auth.field',['n'=>'username','l'=>'Username yang disetujui','t'=>'text'])
        @include('auth.field',['n'=>'password','l'=>'Password baru','t'=>'password'])
        @include('auth.field',['n'=>'password_confirmation','l'=>'Ulangi password','t'=>'password'])
        <p style="color:var(--muted)">Superadmin harus menyetujui permohonan lebih dulu. Persetujuan berlaku 6 jam dan terikat pada browser tempat permohonan dibuat.</p>
        <button class="btn" type="submit">Simpan password baru</button>
      </form>
      <p><a href="{{ route('password.forgot', $fonnteConfigured ? ['mode' => 'approval'] : []) }}">Ajukan permohonan</a></p>
    @endif
  </section>
</div>
@endsection
