@extends('layouts.app')
@section('title', '403 — Akses Ditolak')
@section('isi')
@php
  $dashboardRoute = auth()->check()
    ? (\App\Enums\UserRole::tryFrom((string) auth()->user()->role)?->dashboardRoute() ?? 'home')
    : 'home';
@endphp
<div class="error-page">
  <section class="error-card">
    <span class="error-code">ERROR 403</span>
    <h1>Akses tidak diizinkan</h1>
    <p>{{ $exception->getMessage() ?: 'Anda tidak memiliki hak akses untuk membuka halaman atau berkas yang diminta.' }}</p>
    <div class="error-actions">
      <a class="btn" href="{{ route($dashboardRoute) }}">{{ auth()->check() ? 'Kembali ke Dashboard' : 'Kembali ke Beranda' }}</a>
      <a class="btn-outline" href="{{ route('home') }}">Beranda</a>
    </div>
  </section>
</div>
@endsection
