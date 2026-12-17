@extends('layouts.app')
@section('title', 'Contact Person')
@section('isi')
<div class="content">
  <div class="page-head">
    <div>
      <p>Bantuan panitia</p>
      <h1>Contact Person</h1>
    </div>
  </div>

  <div class="detail-grid">
    <div class="panel">
      <h2>Hubungi panitia</h2>
      <div class="rules">{{ $contacts ?: "Belum ada kontak yang dipublikasikan.\nSilakan tunggu pengumuman panitia." }}</div>
    </div>
    <aside class="panel">
      <h2>Pertanyaan umum</h2>
      <p>Gunakan kontak panitia untuk kendala pendaftaran, pembayaran, atau unggah berkas.</p>
    </aside>
  </div>
</div>
@endsection
