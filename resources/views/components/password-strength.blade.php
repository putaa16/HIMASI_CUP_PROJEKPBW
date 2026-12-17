@props([
    'target' => 'password',
    'confirmTarget' => null,
])
<div
  class="pwd-strength"
  data-password-strength="1"
  data-target="{{ $target }}"
  @if($confirmTarget) data-confirm-target="{{ $confirmTarget }}" @endif
  aria-live="polite"
>
  <div class="pwd-strength-head">
    <span>Kekuatan kata sandi</span>
    <strong class="pwd-strength-label">Belum diisi</strong>
  </div>
  <div class="pwd-strength-track" aria-hidden="true">
    <span class="pwd-strength-bar"></span>
  </div>
  <ul class="pwd-checklist">
    <li data-rule="length"><span class="pwd-dot" aria-hidden="true"></span> Minimal 8 karakter</li>
    <li data-rule="letter"><span class="pwd-dot" aria-hidden="true"></span> Mengandung huruf (A–Z / a–z)</li>
    <li data-rule="number"><span class="pwd-dot" aria-hidden="true"></span> Mengandung angka (0–9)</li>
    @if($confirmTarget)
      <li data-rule="match"><span class="pwd-dot" aria-hidden="true"></span> Konfirmasi kata sandi cocok</li>
    @endif
  </ul>
</div>
