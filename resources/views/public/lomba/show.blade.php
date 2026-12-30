@extends('layouts.app')
@section('title', $lomba->name)
@section('isi')
@php($effectiveEnd = $lomba->registration_end?->format('d M Y') ?: ($globalDeadline ? \Illuminate\Support\Carbon::parse($globalDeadline)->format('d M Y') : null))
<div class="content">
  <div class="page-head">
    <div>
      <p>Kategori lomba</p>
      <h1>{{ $lomba->name }}</h1>
    </div>
    <a class="btn-outline" href="{{ route('lomba.index') }}">Semua lomba</a>
  </div>

  <x-alert />

  <div class="detail-grid">
    <section class="panel">
      <h2>Tentang lomba</h2>
      @if($lomba->description)
        <p style="margin:0 0 18px;color:var(--ink)">{{ $lomba->description }}</p>
      @endif
      <div class="rules">{{ $lomba->rules ?: 'Ketentuan lomba akan diinformasikan oleh panitia.' }}</div>

      <h2 style="margin-top:26px">Persyaratan</h2>
      <ul>
        <li>KTM setiap peserta dalam format JPG, PNG, atau PDF (maks. 2 MB)</li>
        @if($lomba->needs_artwork)
          <li>Karya desain dalam format JPG, PNG, atau PDF (maks. 10 MB)</li>
        @endif
      </ul>
    </section>

    <aside class="panel summary-card">
      <p style="margin:0;color:var(--muted);font-size:13px;font-weight:700;text-transform:uppercase;letter-spacing:.06em">Biaya pendaftaran</p>
      <strong class="price-display">Rp{{ number_format($lomba->fee, 0, ',', '.') }}</strong>
      <p style="margin:0;color:var(--muted);font-size:14px">{{ $lomba->max_members > 1 ? 'dibayar sekali per tim' : 'dibayar sekali per peserta' }}</p>

      <div class="info-list">
        <div class="info-list-row">
          <span>Jumlah peserta</span>
          <strong>
            {{ $lomba->min_members == $lomba->max_members ? $lomba->min_members.' orang' : $lomba->min_members.'–'.$lomba->max_members.' orang' }}
          </strong>
        </div>

        @if($lomba->quota)
          <div class="info-list-row">
            <span>Kuota maksimal</span>
            <strong>{{ $lomba->quota }} {{ $lomba->max_members > 1 ? 'tim' : 'peserta' }}</strong>
          </div>
        @endif

        @if($lomba->registration_start || $effectiveEnd)
          <div class="info-list-row">
            <span>Jadwal pendaftaran</span>
            <strong>
              @if($lomba->registration_start)
                {{ $lomba->registration_start->format('d M Y') }} – {{ $effectiveEnd ?: 'selesai' }}
              @else
                s.d. {{ $effectiveEnd }}
              @endif
            </strong>
          </div>
        @endif
      </div>

      @if($alasan = $lomba->alasanTutup())
        @if($alasan === 'Kuota sudah penuh.')
          <span class="status status-kuota-penuh">Kuota terpenuhi</span>
        @else
          <p class="error-text" style="margin-bottom:12px">{{ $alasan }}</p>
        @endif
        <button class="btn" disabled style="width:100%">Daftar ditutup</button>
      @else
        <a class="btn" style="width:100%" href="{{ route('lomba.form', $lomba) }}">Daftar Sekarang</a>
      @endif
    </aside>
  </div>
</div>
@endsection
