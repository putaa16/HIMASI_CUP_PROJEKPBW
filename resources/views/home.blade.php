@extends('layouts.app')
@section('title','Beranda')
@section('isi')
@php($tgl = \App\Models\Competition::setting('event_date'))
@php($deadline = \App\Models\Competition::setting('deadline'))
<section class="home-intro" aria-labelledby="home-title">
  <div class="home-intro-inner">
    <div>
      <p class="event-meta">HIMASI-Cup{{ $tgl ? ' • '.\Illuminate\Support\Carbon::parse($tgl)->format('Y') : '' }}</p>
      <h1 id="home-title">Pilih lomba.<br>Daftar sekarang.</h1>
      <p class="home-intro-copy">Portal resmi pendaftaran perlombaan HIMASI-Cup. Pilih kategori lomba, lengkapi berkas peserta, dan selesaikan pembayaran secara daring.</p>
      <div class="home-intro-actions">
        <a class="btn" href="{{ route('lomba.index') }}">Pilih lomba</a>
        <a class="btn-outline" href="{{ route('kontak') }}">Hubungi panitia</a>
      </div>
    </div>
    <div class="event-date">
      <span>Tanggal acara</span>
      <strong>{{ $tgl ? \Illuminate\Support\Carbon::parse($tgl)->format('d/m/Y') : 'Belum diumumkan' }}</strong>
      @if($deadline)
        <span style="margin-top:12px">Batas pendaftaran</span>
        <strong>{{ \Illuminate\Support\Carbon::parse($deadline)->format('d/m/Y') }}</strong>
      @endif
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
