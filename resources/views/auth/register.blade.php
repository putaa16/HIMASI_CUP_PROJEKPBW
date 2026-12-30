@extends('layouts.app')
@section('title', 'Buat akun')
@section('isi')
@php
  $otpEnabled = (bool) ($otpEnabled ?? false);
  $verifiedPhone = $verifiedPhone ?? null;
  $cooldown = (int) ($cooldown ?? 0);
  $normalizedOldPhone = \App\Support\Phone::normalize((string) old('phone', ''));
  $isInitiallyVerified = $otpEnabled && filled($verifiedPhone) && $normalizedOldPhone === $verifiedPhone;
  $showOtpBoxInitially = $otpEnabled && ($isInitiallyVerified || filled($normalizedOldPhone) || $errors->has('otp'));
@endphp
<div class="content auth-page">
  <section class="panel auth-panel">
    <p class="auth-eyebrow">Bergabung ke kompetisi</p>
    <h1>Buat akun peserta</h1>

    <x-alert />

    <form
      method="post"
      action="{{ route('register') }}"
      autocomplete="off"
      data-prevent-prefill="1"
      @if($otpEnabled)
        data-register-otp="1"
        data-send-url="{{ route('register.otp.send') }}"
        data-verify-url="{{ route('register.otp.verify') }}"
        data-verified-phone="{{ $verifiedPhone ?? '' }}"
        data-cooldown="{{ $cooldown }}"
      @endif
    >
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
        pattern="(\+?62|0)8[0-9\s\-]{7,14}"
        data-required-msg="Masukkan nomor WhatsApp yang aktif."
        data-validity-msg="Masukkan nomor WhatsApp yang valid (contoh: 081234567890)."
        placeholder="Contoh: 081234567890"
      />

      @if($otpEnabled)
        <div id="register-otp-box" class="otp-box register-otp-box" @if(! $showOtpBoxInitially) hidden @endif>
          <div id="register-otp-verified-badge" class="register-otp-verified" role="status" aria-live="polite" @if(! $isInitiallyVerified) hidden @endif>
            <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/>
              <polyline points="22 4 12 14.01 9 11.01"/>
            </svg>
            <span>Nomor WhatsApp terverifikasi. Anda dapat melanjutkan pendaftaran.</span>
          </div>

          <div id="register-otp-request-area" @if($isInitiallyVerified) hidden @endif>
            <p class="register-otp-desc">
              Verifikasi nomor WhatsApp dengan kode OTP 6 digit untuk memastikan pendaftaran bukan dilakukan oleh bot.
            </p>
            <button
              id="btn-register-send-otp"
              class="btn-outline register-otp-btn"
              type="button"
              aria-expanded="false"
              aria-controls="register-otp-verify-group"
              @disabled($cooldown > 0)
            >
              {{ $cooldown > 0 ? "Kirim ulang OTP ({$cooldown}d)" : 'Kirim Kode OTP ke WhatsApp' }}
            </button>
          </div>

          <div id="register-otp-verify-group" class="register-otp-verify-group" hidden>
            <label for="register-otp-code">Kode OTP WhatsApp (6 digit)</label>
            <p id="register-otp-hint" class="field-hint register-otp-hint">
              Masukkan 6 digit kode OTP yang dikirim ke WhatsApp Anda (berlaku 5 menit, maks. 5 percobaan).
            </p>
            <div class="register-otp-input-row">
              <input
                id="register-otp-code"
                type="text"
                inputmode="numeric"
                autocomplete="one-time-code"
                autocorrect="off"
                autocapitalize="none"
                spellcheck="false"
                pattern="[0-9]{6}"
                maxlength="6"
                enterkeyhint="done"
                aria-describedby="register-otp-hint"
                placeholder="000000"
              >
              <button id="btn-register-verify-otp" class="btn register-otp-verify-btn" type="button">
                Verifikasi OTP
              </button>
            </div>
          </div>

          <p id="register-otp-status" class="register-otp-status" role="status" aria-live="polite" hidden></p>
        </div>
        @error('otp')
          <p class="salah" role="alert">{{ $message }}</p>
        @enderror
      @endif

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
      <button
        id="btn-register-submit"
        class="btn"
        type="submit"
        @if($otpEnabled && ! $isInitiallyVerified) disabled aria-describedby="register-otp-gate-note" @endif
      >Daftar</button>
      @if($otpEnabled)
        <p id="register-otp-gate-note" class="register-otp-gate-note" @if($isInitiallyVerified) hidden @endif>
          Verifikasi OTP WhatsApp terlebih dahulu untuk mengaktifkan tombol Daftar.
        </p>
      @endif
    </form>

    <p>Sudah punya akun? <a href="{{ route('login') }}">Login</a></p>
  </section>
</div>
@endsection
