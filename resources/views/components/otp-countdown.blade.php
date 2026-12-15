@props([
    'seconds' => 0,
    'target' => 'btn-otp',
    'idleText' => 'Kirim Kode OTP',
    'template' => 'Tunggu ({s}d)',
])
<span
  data-otp-countdown="1"
  data-seconds="{{ max(0, (int) $seconds) }}"
  data-target="{{ $target }}"
  data-idle-text="{{ $idleText }}"
  data-template="{{ $template }}"
  hidden
></span>
