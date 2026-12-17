@extends('layouts.app')
@section('title', 'Ganti Password')
@section('isi')
<div class="content auth-page">
  <section class="panel auth-panel">
    <p class="auth-eyebrow">Keamanan akun</p>
    <h1>Ganti password</h1>

    <x-alert />
    <div id="otp-feedback" class="notice" style="display:none"></div>

    @if($otpEnabled)
      <div class="otp-box">
        <p style="margin:0 0 10px;color:var(--muted)">
          Verifikasi OTP WhatsApp aktif. Kode OTP 6 digit akan dikirim ke nomor terdaftar
          <strong>{{ $maskedPhone ?? 'belum diisi' }}</strong> (berlaku 5 menit).
        </p>
        <form
          id="otp-send-form"
          data-async="1"
          data-otp-ajax="1"
          data-cooldown="{{ (int) $cooldown }}"
          method="post"
          action="{{ route('password.change.otp') }}"
        >
          @csrf
          <button id="btn-send-otp" class="btn-outline" type="submit" style="width:100%;margin-top:0" @disabled($cooldown > 0)>
            {{ $cooldown > 0 ? "Kirim ulang OTP ({$cooldown}d)" : 'Kirim Kode OTP ke WhatsApp' }}
          </button>
        </form>
      </div>
    @else
      <p style="color:var(--muted);margin-top:0">
        Masukkan password saat ini dan password baru yang kuat (minimal 8 karakter kombinasi huruf dan angka).
      </p>
    @endif

    <form
      method="post"
      action="{{ route('password.change.update') }}"
      data-confirm="Apakah Anda yakin ingin menyimpan kata sandi baru untuk akun ini?"
      data-confirm-title="Konfirmasi Ganti Kata Sandi"
      data-confirm-label="Ya, Simpan Kata Sandi"
    >
      @csrf
      <x-form-field name="current_password" label="Kata sandi saat ini" type="password" autocomplete="current-password" data-required-msg="Masukkan kata sandi saat ini." />

      @if($otpEnabled)
        <label for="otp">Kode OTP WhatsApp (6 digit)</label>
        <input
          id="otp"
          name="otp"
          type="text"
          inputmode="numeric"
          pattern="[0-9]{6}"
          maxlength="6"
          autocomplete="one-time-code"
          data-validity-msg="Kode OTP harus terdiri dari 6 digit angka."
          placeholder="Masukkan 6 digit kode OTP"
          required
        >
        @error('otp')<p class="salah">{{ $message }}</p>@enderror
      @endif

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

      <button class="btn" type="submit">Simpan password baru</button>
    </form>
  </section>
</div>
@endsection
