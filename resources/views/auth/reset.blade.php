@extends('layouts.app')
@section('title', 'Password baru')
@section('isi')
<div class="content auth-page">
  <section class="panel auth-panel">
    <p class="auth-eyebrow">Amankan kembali akun</p>
    <h1>Password baru</h1>

    <x-alert />

    @if($otpEnabled)
      <form method="post" action="{{ route('password.reset') }}">
        @csrf
        <x-form-field
          name="identifier"
          label="Username atau Nomor WhatsApp"
          :value="session('otp_identifier')"
        />

        <label for="otp">Kode OTP WhatsApp (6 digit)</label>
        <input
          id="otp"
          name="otp"
          type="text"
          inputmode="numeric"
          pattern="[0-9]{6}"
          maxlength="6"
          autocomplete="one-time-code"
          placeholder="Masukkan 6 digit kode OTP"
          required
        >
        @error('otp')<p class="salah">{{ $message }}</p>@enderror

        <x-form-field
          name="password"
          label="Kata sandi baru"
          type="password"
          autocomplete="new-password"
          minlength="8"
          pattern="(?=.*[A-Za-z])(?=.*\d).{8,}"
          data-required-msg="Kata sandi baru wajib diisi."
          data-validity-msg="Kata sandi minimal 8 karakter dan wajib mengandung kombinasi huruf serta angka."
          placeholder="Minimal 8 karakter kombinasi huruf & angka"
        />
        <x-password-strength target="password" confirm-target="password_confirmation" />
        <x-form-field
          name="password_confirmation"
          label="Konfirmasi kata sandi baru"
          type="password"
          autocomplete="new-password"
          data-match="password"
          data-required-msg="Ulangi kata sandi baru untuk konfirmasi."
          placeholder="Ketik ulang kata sandi baru"
        />

        <p style="color:var(--muted)">Kode OTP berlaku 5 menit (maks. 5 percobaan). Semua sesi aktif Anda akan keluar otomatis setelah password diganti.</p>
        <button class="btn" type="submit">Simpan password baru</button>
      </form>

      <p style="margin-top:16px">
        <a href="{{ route('password.forgot') }}">Kirim ulang kode OTP</a>
      </p>
    @else
      <form method="post" action="{{ route('password.reset') }}">
        @csrf
        @if($fonnteConfigured)
          <input type="hidden" name="mode" value="approval">
        @endif
        <x-form-field name="username" label="Username yang disetujui" type="text" autocomplete="username" minlength="4" maxlength="30" />
        <x-form-field
          name="password"
          label="Kata sandi baru"
          type="password"
          autocomplete="new-password"
          minlength="8"
          pattern="(?=.*[A-Za-z])(?=.*\d).{8,}"
          data-required-msg="Kata sandi baru wajib diisi."
          data-validity-msg="Kata sandi minimal 8 karakter dan wajib mengandung kombinasi huruf serta angka."
          placeholder="Minimal 8 karakter kombinasi huruf & angka"
        />
        <x-password-strength target="password" confirm-target="password_confirmation" />
        <x-form-field
          name="password_confirmation"
          label="Konfirmasi kata sandi baru"
          type="password"
          autocomplete="new-password"
          data-match="password"
          data-required-msg="Ulangi kata sandi baru untuk konfirmasi."
          placeholder="Ketik ulang kata sandi baru"
        />

        <p style="color:var(--muted)">Superadmin harus menyetujui permohonan lebih dulu. Persetujuan berlaku 6 jam dan terikat pada browser tempat permohonan dibuat.</p>
        <button class="btn" type="submit">Simpan password baru</button>
      </form>

      <p>
        <a href="{{ route('password.forgot', $fonnteConfigured ? ['mode' => 'approval'] : []) }}">Ajukan permohonan</a>
      </p>
    @endif
  </section>
</div>
@endsection
