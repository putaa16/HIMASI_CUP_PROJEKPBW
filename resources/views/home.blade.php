@extends('layouts.app')
@section('title','Beranda')
@section('isi')
@php($tgl = \App\Models\Competition::setting('event_date'))
@php($deadline = \App\Models\Competition::setting('deadline'))
<section class="home-intro" aria-labelledby="home-title">
  <div class="home-intro-inner">
    <div>
      <p class="event-meta">
        <span class="event-meta-dot" aria-hidden="true"></span>
        HIMASI-Cup{{ $tgl ? ' • '.\Illuminate\Support\Carbon::parse($tgl)->format('Y') : '' }}
      </p>
      <h1 id="home-title">Pilih lomba<span class="text-accent">.</span><br><span class="text-brand">Daftar sekarang.</span></h1>
      <p class="home-intro-copy">Portal resmi pendaftaran perlombaan HIMASI-Cup. Pilih kategori lomba, lengkapi berkas peserta, dan selesaikan pembayaran secara daring.</p>
      <div class="home-intro-actions">
        <a class="btn" href="{{ route('lomba.index') }}">Pilih lomba</a>
        <a class="btn-outline" href="{{ route('kontak') }}">Hubungi panitia</a>
      </div>
    </div>

    <div class="event-date">
      <div class="event-card-brand">
        <img class="event-card-logo" src="{{ asset('images/logo-himasi.jpg') }}" alt="Logo HIMASI">
        <div>
          <div class="event-card-brand-title">HIMASI-Cup Official Portal</div>
          <div class="event-card-brand-sub">Himpunan Mahasiswa Sistem Informasi</div>
        </div>
      </div>
      <div class="event-date-grid">
        <div class="event-date-item">
          <span>Tanggal acara</span>
          <strong>{{ $tgl ? \Illuminate\Support\Carbon::parse($tgl)->format('d/m/Y') : 'Belum diumumkan' }}</strong>
        </div>
        @if($deadline)
          <div class="event-date-item is-accent">
            <span>Batas pendaftaran</span>
            <strong>{{ \Illuminate\Support\Carbon::parse($deadline)->format('d/m/Y') }}</strong>
          </div>
        @endif
      </div>
    </div>
  </div>

  <div class="flow-strip" aria-label="Alur pendaftaran">
    <div class="flow-step">
      <span class="flow-num">01</span>
      <div><strong>Buat Akun</strong><small>Daftar sebagai peserta</small></div>
    </div>
    <div class="flow-step">
      <span class="flow-num">02</span>
      <div><strong>Pilih &amp; Unggah</strong><small>Isi data tim &amp; berkas KTM</small></div>
    </div>
    <div class="flow-step">
      <span class="flow-num">03</span>
      <div><strong>Bayar Daring</strong><small>Selesaikan tagihan online</small></div>
    </div>
    <div class="flow-step">
      <span class="flow-num">04</span>
      <div><strong>Verifikasi</strong><small>Pantau status di riwayat</small></div>
    </div>
  </div>
</section>

<section class="content" aria-labelledby="competition-heading">
  <div class="page-head">
    <div><p>Kategori yang dapat diikuti</p><h2 id="competition-heading">Perlombaan</h2></div>
    <a class="btn-outline" href="{{ route('lomba.index') }}">Semua lomba</a>
  </div>
  @include('lomba.daftar-lomba')
</section>
@endsection
