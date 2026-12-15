@extends('layouts.app')
@section('title',$lomba->name)
@section('isi')
@php($globalDeadline = \App\Models\Competition::setting('deadline'))
@php($effectiveEnd = $lomba->registration_end?->format('d M Y') ?: ($globalDeadline ? \Illuminate\Support\Carbon::parse($globalDeadline)->format('d M Y') : null))
<div class="content">
  <div class="page-head"><div><p>Kategori lomba</p><h1>{{ $lomba->name }}</h1></div></div>
  @if(session('ok'))<div class="notice">{{ session('ok') }}</div>@endif
  <div class="detail-grid">
    <section class="panel">
      <h2>Tentang lomba</h2>
      @if($lomba->description)
        <p style="margin:0 0 18px;color:var(--ink)">{{ $lomba->description }}</p>
      @endif
      <div class="rules">{{ $lomba->rules ?: 'Ketentuan lomba akan diinformasikan oleh panitia.' }}</div>
      <h2 style="margin-top:22px">Persyaratan</h2>
      <ul>
        <li>KTM setiap peserta dalam format JPG, PNG, atau PDF (maks. 2 MB)</li>
        @if($lomba->needs_artwork)<li>Karya desain dalam format JPG, PNG, atau PDF (maks. 10 MB)</li>@endif
      </ul>
    </section>
    <aside class="panel">
      <p>Biaya pendaftaran</p>
      <strong style="font:800 42px 'Barlow Condensed'">Rp{{ number_format($lomba->fee,0,',','.') }}</strong>
      <p>{{ $lomba->max_members > 1 ? 'dibayar sekali per tim' : 'dibayar sekali per peserta' }}</p>
      <p>Jumlah peserta: {{ $lomba->min_members == $lomba->max_members ? $lomba->min_members.' orang' : $lomba->min_members.'–'.$lomba->max_members.' orang' }}</p>
      @if($lomba->quota)
        <p>Kuota maksimal: {{ $lomba->quota }} {{ $lomba->max_members > 1 ? 'tim' : 'peserta' }}</p>
      @endif
      @if($lomba->registration_start || $effectiveEnd)
        <p style="color:var(--muted)">
          Jadwal pendaftaran:
          @if($lomba->registration_start)
            {{ $lomba->registration_start->format('d M Y') }} – {{ $effectiveEnd ?: 'selesai' }}
          @else
            s.d. {{ $effectiveEnd }}
          @endif
        </p>
      @endif
      @if($alasan = $lomba->alasanTutup())
        <p class="error-text">{{ $alasan }}</p>
        <button class="btn" disabled style="width:100%">Daftar ditutup</button>
      @else
        <a class="btn" style="width:100%" href="{{ route('lomba.form',$lomba) }}">Daftar Sekarang</a>
      @endif
    </aside>
  </div>
</div>
@endsection
