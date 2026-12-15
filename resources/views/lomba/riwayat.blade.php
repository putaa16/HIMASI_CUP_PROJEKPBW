@extends('layouts.app')
@section('title','Riwayat')
@section('kelas','lebar')
@section('isi')
<div class="content">
  <div class="page-head">
    <div><p>Aktivitas peserta</p><h1>Riwayat pendaftaran</h1></div>
    <span class="status status-lunas">Akun peserta</span>
  </div>
  @forelse($daftar as $d)
    @php($payStatus = $d->paidPayment?->status ?? $d->payment?->status ?? 'menunggu')
    <article class="competition-row" style="background:#0d1420;padding:18px;border-radius:10px;margin-bottom:10px;border:1px solid var(--line)">
      <div class="competition-icon">{{ strtoupper(substr($d->competition->name,0,2)) }}</div>
      <div>
        <h2>{{ $d->competition->name }}{{ $d->team_name ? ': '.$d->team_name : '' }}</h2>
        <p>{{ $d->registration_code ? $d->registration_code.' • ' : '' }}{{ $d->members->pluck('name')->join(', ') }}</p>
        @if($d->file_status === 'ditolak' && $d->note)
          <p class="error-text">Catatan berkas: {{ $d->note }}</p>
        @endif
      </div>
      <div class="fee">
        <x-status-badge :status="$d->file_status" prefix="Berkas" />
        <x-status-badge :status="$payStatus" prefix="Bayar" style="margin-top:6px" />
        <strong style="margin-top:6px">Rp{{ number_format($d->competition->fee,0,',','.') }}</strong>
      </div>
      @if($d->file_status === 'ditolak')
        <a class="btn" href="{{ route('peserta.tagihan',$d) }}#unggah-ulang">Perbaiki berkas</a>
      @else
        <a class="btn-outline" href="{{ route('peserta.tagihan',$d) }}">Detail &amp; tagihan</a>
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
