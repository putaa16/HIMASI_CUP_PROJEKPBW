@extends('layouts.app')
@section('title', 'Dashboard Pengawasan')
@section('admin', '1')
@section('isi')
@php
  $openDateFormatted = filled($settings['registration_open'] ?? null)
    ? \Illuminate\Support\Carbon::parse($settings['registration_open'])->translatedFormat('d M Y')
    : null;
  $eventDateFormatted = filled($settings['event_date'] ?? null)
    ? \Illuminate\Support\Carbon::parse($settings['event_date'])->translatedFormat('d M Y')
    : 'Belum diatur';
  $deadlineFormatted = filled($settings['deadline'] ?? null)
    ? \Illuminate\Support\Carbon::parse($settings['deadline'])->translatedFormat('d M Y')
    : 'Belum diatur';
  $registrationPeriodLabel = $openDateFormatted
    ? $openDateFormatted.' – '.$deadlineFormatted
    : ($deadlineFormatted !== 'Belum diatur' ? 's.d. '.$deadlineFormatted : 'Belum diatur');
  $hasWaGroup = filled($settings['whatsapp_group'] ?? null);
  $peopleCount = count($contact['people'] ?? []);
  $faqCount = count($contact['faqs'] ?? []);
@endphp

<div class="admin-page-head">
  <div>
    <h1>Dashboard Pengawasan</h1>
    <p class="admin-page-sub">Kontrol penuh akun pengguna, pengaturan periode acara, persetujuan reset kata sandi, dan audit log sistem.</p>
  </div>
  <div class="admin-page-actions">
    <a class="btn-outline" href="{{ route('pengelola.pengguna') }}">Kelola Pengguna</a>
    <a class="btn" href="{{ route('pengelola.kontak') }}">Kelola Pengaturan</a>
  </div>
</div>

<x-alert />

@if(($queueHealth['stale_jobs'] ?? 0) > 0 || ($queueHealth['failed_jobs'] ?? 0) > 0)
  <div class="notice error" role="alert" style="margin-bottom:20px">
    <strong>Perhatian Antrean OTP &amp; Notifikasi:</strong>
    @if(($queueHealth['stale_jobs'] ?? 0) > 0)
      Terdapat <strong>{{ $queueHealth['stale_jobs'] }}</strong> tugas tertunda lebih dari 2 menit.
    @endif
    @if(($queueHealth['failed_jobs'] ?? 0) > 0)
      Terdapat <strong>{{ $queueHealth['failed_jobs'] }}</strong> tugas gagal di <code>failed_jobs</code>.
    @endif
    Pastikan worker antrean (<code>php artisan queue:work</code>) sedang berjalan agar OTP WhatsApp terkirim tepat waktu.
  </div>
@endif

<div class="cards cards-4" style="margin-bottom:24px">
  <x-stat-card title="Pengguna" :value="$counts['pengguna']" tone="brand" icon="users" hint="Seluruh akun terdaftar" />
  <x-stat-card title="Peserta" :value="$counts['peserta']" tone="success" icon="check" hint="Akun peran peserta" />
  <x-stat-card title="Pendaftaran" :value="$counts['pendaftar']" tone="brand" icon="trophy" hint="Total partisipasi lomba" />
  <x-stat-card title="Reset menunggu" :value="$counts['permohonan_reset']" :tone="$counts['permohonan_reset'] > 0 ? 'warning' : 'brand'" icon="lock" hint="Permohonan persetujuan manual" />
</div>

<div class="detail-grid">
  <div class="dashboard-left-stack">
    <div class="panel">
      <div class="panel-head-row" style="margin-bottom:10px">
        <h2>Permohonan reset password</h2>
        @if($counts['permohonan_reset'] > 0)
          <x-status-badge status="menunggu" />
        @endif
      </div>
      <p style="margin:0 0 16px;color:var(--muted)">{{ $counts['permohonan_reset'] }} permohonan menunggu pemeriksaan.</p>
      <a class="btn" href="{{ route('pengelola.password-resets') }}">Periksa permohonan</a>
    </div>

    <div class="panel">
      <div class="panel-head-row" style="margin-bottom:14px">
        <div>
          <h2 style="margin:0">Ringkasan pengaturan acara</h2>
          <p class="field-hint" style="margin-top:4px">Jadwal, grup WhatsApp, kontak panitia, dan FAQ dikelola terpadu di menu Kelola Pengaturan.</p>
        </div>
      </div>

      <dl class="settings-summary-list">
        <div class="settings-summary-item">
          <dt>Tanggal acara</dt>
          <dd>{{ $eventDateFormatted }}</dd>
        </div>
        <div class="settings-summary-item">
          <dt>Periode pendaftaran</dt>
          <dd>{{ $registrationPeriodLabel }}</dd>
        </div>
        <div class="settings-summary-item">
          <dt>Grup WhatsApp global</dt>
          <dd>
            @if($hasWaGroup)
              <a href="{{ $settings['whatsapp_group'] }}" target="_blank" rel="noopener" class="settings-summary-link">Terhubung ↗</a>
            @else
              <span style="color:var(--muted)">Belum diisi</span>
            @endif
          </dd>
        </div>
        <div class="settings-summary-item">
          <dt>Halaman Kontak &amp; FAQ</dt>
          <dd>{{ $peopleCount }} narahubung • {{ $faqCount }} FAQ</dd>
        </div>
      </dl>

      <div class="settings-summary-actions">
        <a class="btn" href="{{ route('pengelola.kontak') }}">Kelola Pengaturan</a>
        <a class="btn-outline" href="{{ route('kontak') }}" target="_blank" rel="noopener">Lihat Halaman Kontak ↗</a>
      </div>
    </div>
  </div>

  <div class="panel">
    <div class="panel-head-row" style="margin-bottom:16px">
      <h2>Aktivitas terbaru</h2>
      <a class="btn-outline" style="min-height:36px;padding:6px 12px" href="{{ route('pengelola.logs') }}">Lihat semua log</a>
    </div>

    @if($logs->isNotEmpty())
      <ul class="activity-timeline">
        @foreach($logs as $log)
          <li class="activity-timeline-item">
            <strong class="activity-timeline-title">{{ $log->action }}</strong>
            @if($log->description)
              <span class="activity-timeline-desc">{{ $log->description }}</span>
            @endif
            <span class="activity-timeline-meta">{{ $log->user?->name ?? 'Sistem' }} • {{ $log->created_at?->format('d/m/Y H:i') }}</span>
          </li>
        @endforeach
      </ul>
    @else
      <p class="table-empty" style="margin:0">Belum ada aktivitas.</p>
    @endif
  </div>
</div>
@endsection
