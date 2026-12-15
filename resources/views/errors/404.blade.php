@extends('layouts.app')
@section('title', '404 — Halaman Tidak Ditemukan')
@section('isi')
@php
  $dashboardRoute = auth()->check()
    ? (\App\Enums\UserRole::tryFrom((string) auth()->user()->role)?->dashboardRoute() ?? 'home')
    : 'home';
@endphp
<div class="error-page">
  <section class="error-card">
    <span class="error-code">ERROR 404</span>
    <h1>Halaman tidak ditemukan</h1>
    <p>{{ $exception->getMessage() ?: 'Tautan atau berkas yang Anda tuju tidak tersedia atau sudah dipindahkan.' }}</p>
    <div class="error-actions">
      <a class="btn" href="{{ route('home') }}">Kembali ke Beranda</a>
      @auth
        <a class="btn-outline" href="{{ route($dashboardRoute) }}">Dashboard Saya</a>
      @endauth
    </div>
  </section>
</div>
@endsection
