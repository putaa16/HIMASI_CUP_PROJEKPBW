@extends('layouts.app')
@section('title', $lomba->name)
@section('isi')
@php
  $effectiveStart = filled($globalOpen ?? null) ? \Illuminate\Support\Carbon::parse($globalOpen)->format('d/m/Y') : null;
  $effectiveEnd = filled($globalDeadline ?? null) ? \Illuminate\Support\Carbon::parse($globalDeadline)->format('d/m/Y') : null;
  $memberRange = $lomba->min_members == $lomba->max_members
    ? $lomba->min_members.' orang'
    : $lomba->min_members.'–'.$lomba->max_members.' orang';
  $isFree = (int) $lomba->fee <= 0;
@endphp
<div class="content">
  <div class="page-head">
    <div>
      <p>Kategori lomba</p>
      <h1>{{ $lomba->name }}</h1>
      <div class="competition-meta" style="margin-top:10px">
        <span class="meta-chip">{{ $lomba->max_members > 1 ? 'Kategori Tim ('.$memberRange.')' : 'Perseorangan (1 orang)' }}</span>
        @if($lomba->quota)
          <span class="meta-chip">Kuota {{ $lomba->quota }} {{ $lomba->max_members > 1 ? 'Tim' : 'Peserta' }}</span>
        @else
          <span class="meta-chip">Kuota Tanpa Batas</span>
        @endif
        @if($lomba->needs_artwork)
          <span class="meta-chip">Wajib Unggah Karya</span>
        @endif
      </div>
    </div>
    <a class="btn-outline" href="{{ route('lomba.index') }}">← Semua Lomba</a>
  </div>

  <x-alert />

  <div class="detail-grid">
    <section class="panel detail-content-panel">
      @if($lomba->description)
        <div class="detail-section">
          <h2>Tentang Lomba</h2>
          <p class="detail-desc">{{ $lomba->description }}</p>
        </div>
      @endif

      <div class="detail-section">
        <h2>Ketentuan &amp; Aturan Lomba</h2>
        <div class="rules-box">{{ $lomba->rules ?: 'Ketentuan lomba akan diinformasikan oleh panitia.' }}</div>
      </div>

      <div class="detail-section">
        <h2>Persyaratan Berkas</h2>
        <ul class="req-list">
          <li>
            <span class="req-check" aria-hidden="true">
              <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
            </span>
            <span><strong>KTM setiap peserta</strong> dalam format JPG, PNG, atau PDF (maks. 2 MB)</span>
          </li>
          @if($lomba->needs_artwork)
            <li>
              <span class="req-check" aria-hidden="true">
                <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
              </span>
              <span><strong>Karya desain</strong> dalam format JPG, PNG, atau PDF (maks. 10 MB)</span>
            </li>
          @endif
        </ul>
      </div>
    </section>

    <aside class="panel summary-card">
      <p class="summary-eyebrow">Biaya Pendaftaran</p>
      <strong class="price-display">{{ $isFree ? 'Gratis' : 'Rp'.number_format($lomba->fee, 0, ',', '.') }}</strong>
      <p class="summary-sub">{{ $isFree ? 'Bebas biaya pendaftaran' : ($lomba->max_members > 1 ? 'Dibayar sekali per tim' : 'Dibayar sekali per peserta') }}</p>

      <div class="info-list">
        <div class="info-list-row">
          <span>Jumlah Peserta</span>
          <strong>{{ $memberRange }}</strong>
        </div>

        @if($lomba->quota)
          <div class="info-list-row">
            <span>Kuota Maksimal</span>
            <strong>{{ $lomba->quota }} {{ $lomba->max_members > 1 ? 'Tim' : 'Peserta' }}</strong>
          </div>
        @endif

        @if($effectiveStart || $effectiveEnd)
          <div class="info-list-row">
            <span>Jadwal Pendaftaran</span>
            <strong class="info-date-value">
              @if($effectiveStart && $effectiveEnd)
                {{ $effectiveStart }} – {{ $effectiveEnd }}
              @elseif($effectiveStart)
                Mulai {{ $effectiveStart }}
              @else
                s.d. {{ $effectiveEnd }}
              @endif
            </strong>
          </div>
        @endif
      </div>

      @if(! empty($existingRegistration))
        <div style="margin-bottom:12px">
          <span class="status status-disetujui">Anda sudah terdaftar</span>
          @if($existingRegistration->registration_code)
            <p class="summary-sub" style="margin-top:8px">
              Kode pendaftaran: <strong>{{ $existingRegistration->registration_code }}</strong>
            </p>
          @endif
        </div>
        <a class="btn" style="width:100%" href="{{ route('peserta.tagihan', $existingRegistration) }}">Lihat Detail &amp; Tagihan</a>
      @elseif($alasan = $lomba->alasanTutup())
        @if(strcasecmp($alasan, 'Kuota sudah penuh.') === 0)
          <div style="margin-bottom:12px"><span class="status status-kuota-penuh">Kuota terpenuhi</span></div>
        @else
          <p class="error-text" style="margin:0 0 12px">{{ $alasan }}</p>
        @endif
        <button class="btn" disabled style="width:100%">Daftar ditutup</button>
      @else
        <a class="btn" style="width:100%" href="{{ route('lomba.form', $lomba) }}">Daftar Sekarang</a>
      @endif
    </aside>
  </div>
</div>
@endsection
