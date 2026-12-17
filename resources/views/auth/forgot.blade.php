@extends('layouts.app')
@section('title', 'Lupa password')
@section('isi')
<div class="content auth-page">
  <section class="panel auth-panel">
    <p class="auth-eyebrow">Pemulihan akun</p>
    <h1>Lupa password</h1>

    <x-alert />

    @if($otpEnabled)
      <form method="post" action="{{ route('password.forgot') }}">
        @csrf
        <x-form-field
          name="identifier"
          label="Username atau Nomor WhatsApp"
          :value="old('username')"
          placeholder="Contoh: peserta1 atau 081234567890"
        />
        <p style="color:var(--muted)">Kode OTP 6 digit akan dikirim ke nomor WhatsApp akun Anda dan berlaku 5 menit.</p>
        <button id="btn-forgot-otp" class="btn" type="submit" @disabled($cooldown > 0)>
          {{ $cooldown > 0 ? "Tunggu ({$cooldown}d)" : 'Kirim Kode OTP' }}
        </button>
        <x-otp-countdown :seconds="$cooldown" target="btn-forgot-otp" idle-text="Kirim Kode OTP" template="Tunggu ({s}d)" />
      </form>

      <p style="margin-top:16px;color:var(--muted)">
        Sudah punya kode OTP? <a href="{{ route('password.reset') }}">Masukkan OTP &amp; password baru</a>
      </p>
      <p style="color:var(--muted);font-size:14px">
        Tidak bisa menerima WhatsApp? <a href="{{ route('password.forgot', ['mode' => 'approval']) }}">Ajukan persetujuan Super Admin</a>
      </p>
    @else
      <form method="post" action="{{ route('password.forgot') }}">
        @csrf
        @if($fonnteConfigured)
          <input type="hidden" name="mode" value="approval">
        @endif
        <x-form-field name="username" label="Username" type="text" />
        <p style="color:var(--muted)">Permohonan akan ditinjau superadmin. Masukkan username akun dan gunakan browser yang sama saat mengganti password.</p>
        <button class="btn" type="submit">Ajukan permohonan</button>
      </form>

      @if($fonnteConfigured)
        <p style="margin-top:16px">
          <a href="{{ route('password.forgot') }}">Kembali ke pemulihan via OTP WhatsApp</a>
        </p>
      @endif
    @endif
  </section>
</div>
@endsection
