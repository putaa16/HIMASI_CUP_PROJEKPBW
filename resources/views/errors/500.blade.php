@extends('layouts.app')
@section('title', '500 — Gangguan Server')
@section('isi')
<div class="error-page">
  <section class="error-card">
    <span class="error-code">ERROR 500</span>
    <h1>Terjadi gangguan pada server</h1>
    <p>Maaf, sistem sedang mengalami kendala teknis saat memproses permintaan Anda. Silakan muat ulang atau coba beberapa saat lagi.</p>
    <div class="error-actions">
      <a class="btn" href="{{ url('/') }}">Kembali ke Beranda</a>
    </div>
  </section>
</div>
@endsection
