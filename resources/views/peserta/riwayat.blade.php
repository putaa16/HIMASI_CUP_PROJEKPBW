@extends('layouts.app')
@section('title', 'Riwayat')
@section('isi')
<div class="content">
  <div class="page-head">
    <div>
      <p>Aktivitas peserta</p>
      <h1>Riwayat pendaftaran</h1>
    </div>
    <span class="status status-lunas">Akun peserta</span>
  </div>

  @forelse($daftar as $item)
    @php
      $payStatus = $item->latestPaymentStatus();
    @endphp
    <article class="competition-row history-card">
      <div class="competition-icon">{{ strtoupper(substr($item->competition->name, 0, 2)) }}</div>
      <div>
        <h2>{{ $item->competition->name }}{{ $item->team_name ? ': '.$item->team_name : '' }}</h2>
        <p>{{ $item->registration_code ? $item->registration_code.' • ' : '' }}{{ $item->members->pluck('name')->join(', ') }}</p>
        @if($item->isFileRejected() && $item->note)
          <p class="error-text">Catatan berkas: {{ $item->note }}</p>
        @endif
      </div>
      <div class="fee">
        <x-status-badge :status="$item->file_status" prefix="Berkas" />
        <x-status-badge :status="$payStatus" prefix="Bayar" style="margin-top:4px" />
        <strong style="margin-top:6px">Rp{{ number_format($item->competition->fee, 0, ',', '.') }}</strong>
      </div>
      @if($item->isFileRejected())
        <a class="btn" href="{{ route('peserta.tagihan', $item) }}#unggah-ulang">Perbaiki berkas</a>
      @else
        <a class="btn-outline" href="{{ route('peserta.tagihan', $item) }}">Detail &amp; tagihan</a>
      @endif
    </article>
  @empty
    <div class="panel">
      <h2>Belum ada pendaftaran</h2>
      <p>Pilih lomba dan kirim formulir untuk membuat pendaftaran pertama.</p>
      <a class="btn" href="{{ route('lomba.index') }}">Pilih lomba</a>
    </div>
  @endforelse
</div>
@endsection
