@extends('layouts.app')
@section('title','Ganti Password')
@section('isi')
@php
  $maskedPhone = auth()->user()->phone
    ? substr(auth()->user()->phone, 0, 5) . str_repeat('*', max(0, strlen(auth()->user()->phone) - 8)) . substr(auth()->user()->phone, -3)
    : null;
@endphp
<div class="content auth-page">
  <section class="panel auth-panel">
    <p>Keamanan akun</p>
    <h1>Ganti password</h1>
    <x-alert />
    <div id="otp-feedback" class="notice" style="display:none"></div>

    @if($otpEnabled)
      <div style="margin-bottom:18px;padding:14px;border:1px solid var(--line);border-radius:var(--radius-sm);background:#0c1016">
        <p style="margin:0 0 10px;color:var(--muted)">
          Verifikasi OTP WhatsApp aktif. Kode OTP 6 digit akan dikirim ke nomor terdaftar
          <strong>{{ $maskedPhone ?? 'belum diisi' }}</strong> (berlaku 5 menit).
        </p>
        <form id="otp-send-form" data-async="1" method="post" action="{{ route('password.change.otp') }}">
          @csrf
          <button id="btn-send-otp" class="btn-outline" type="submit" style="width:100%;margin-top:0" @disabled($cooldown > 0)>
            {{ $cooldown > 0 ? "Kirim ulang OTP ({$cooldown}d)" : 'Kirim Kode OTP ke WhatsApp' }}
          </button>
          <x-otp-countdown :seconds="$cooldown" target="btn-send-otp" idle-text="Kirim Kode OTP ke WhatsApp" template="Kirim ulang OTP ({s}d)" />
        </form>
      </div>
    @else
      <p style="color:var(--muted);margin-top:0">
        Masukkan password saat ini dan password baru yang kuat (minimal 8 karakter kombinasi huruf dan angka).
      </p>
    @endif

    <form method="post" action="{{ route('password.change.update') }}">
      @csrf
      <label for="current_password">Password saat ini</label>
      <input id="current_password" name="current_password" type="password" autocomplete="current-password" required>
      @error('current_password')<p class="salah">{{ $message }}</p>@enderror

      @if($otpEnabled)
        <label for="otp">Kode OTP WhatsApp (6 digit)</label>
        <input id="otp" name="otp" type="text" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code" placeholder="Masukkan 6 digit kode OTP" required>
        @error('otp')<p class="salah">{{ $message }}</p>@enderror
      @endif

      <label for="password">Password baru</label>
      <input id="password" name="password" type="password" autocomplete="new-password" placeholder="Min. 8 karakter huruf & angka" required>
      @error('password')<p class="salah">{{ $message }}</p>@enderror

      <label for="password_confirmation">Ulangi password baru</label>
      <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required>

      <button class="btn" type="submit">Simpan password baru</button>
    </form>
  </section>
</div>
@endsection

@section('scripts')
@if($otpEnabled)
<script>
(() => {
  const form = document.getElementById('otp-send-form');
  const btn = document.getElementById('btn-send-otp');
  const feedback = document.getElementById('otp-feedback');
  const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
  let remaining = {{ (int) $cooldown }};
  let timer = null;

  const renderBtn = () => {
    if (!btn) return;
    if (remaining > 0) {
      btn.disabled = true;
      btn.textContent = `Kirim ulang OTP (${remaining}d)`;
    } else {
      btn.disabled = false;
      btn.textContent = 'Kirim Kode OTP ke WhatsApp';
    }
  };

  const startCountdown = (sec) => {
    remaining = Math.max(0, parseInt(sec, 10) || 0);
    renderBtn();
    if (timer) clearInterval(timer);
    if (remaining <= 0) return;
    timer = setInterval(() => {
      remaining--;
      renderBtn();
      if (remaining <= 0) clearInterval(timer);
    }, 1000);
  };

  const showFeedback = (message, type = '') => {
    if (!feedback) return;
    feedback.textContent = message;
    feedback.className = 'notice' + (type ? ' ' + type : '');
    feedback.style.display = 'block';
  };

  if (remaining > 0) startCountdown(remaining);

  if (form && btn) {
    form.addEventListener('submit', async (event) => {
      event.preventDefault();
      if (remaining > 0) return;
      btn.disabled = true;
      btn.textContent = 'Mengirim OTP...';
      try {
        const res = await fetch(form.action, {
          method: 'POST',
          headers: {
            Accept: 'application/json',
            'X-CSRF-TOKEN': csrf,
          },
        });
        const data = await res.json();
        if (res.ok && data.ok) {
          showFeedback(data.message || 'Kode OTP dikirim ke WhatsApp Anda.', 'success');
          startCountdown(data.retry_after || 60);
        } else {
          showFeedback(data.message || 'Gagal mengirim kode OTP.', 'error');
          if (data.retry_after) {
            startCountdown(data.retry_after);
          } else {
            btn.disabled = false;
            btn.textContent = 'Kirim Kode OTP ke WhatsApp';
          }
        }
      } catch (e) {
        showFeedback('Tidak dapat terhubung ke server. Silakan coba lagi.', 'error');
        btn.disabled = false;
        btn.textContent = 'Kirim Kode OTP ke WhatsApp';
      }
    });
  }
})();
</script>
@endif
@endsection
